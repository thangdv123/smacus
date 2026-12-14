# Khoi phuc du an Smacus tren may moi (Windows + XAMPP).
# Chay trong PowerShell tai thu muc du an:  powershell -ExecutionPolicy Bypass -File scripts\khoi-phuc.ps1
# An toan: KHONG ghi de database neu database da co bang.

$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
Set-Location $root

function Step($text) { Write-Host "`n==> $text" -ForegroundColor Cyan }
function Fail($text) { Write-Host "LOI: $text" -ForegroundColor Red; exit 1 }
function Check-Exit($what) { if ($LASTEXITCODE -ne 0) { Fail "$what that bai (ma loi $LASTEXITCODE)." } }

# Cac doc trong .env (DB_DATABASE, DB_USERNAME, DB_PASSWORD)
function Read-EnvValue($key, $default) {
    $line = Get-Content .env | Where-Object { $_ -match "^$key=" } | Select-Object -First 1
    if (-not $line) { return $default }
    return ($line -replace "^$key=", '').Trim('"')
}

Step '1/7 Kiem tra cong cu'
foreach ($cmd in 'php', 'composer', 'node', 'npm', 'git') {
    if (-not (Get-Command $cmd -ErrorAction SilentlyContinue)) { Fail "Khong tim thay '$cmd' trong PATH. Cai dat roi mo lai cua so PowerShell." }
}
$phpVersion = (& php -r 'echo PHP_VERSION;')
if ([version]$phpVersion -lt [version]'8.3.0') { Fail "Can PHP 8.3 tro len (dang co $phpVersion)." }
Write-Host "PHP $phpVersion, Node $(& node -v)"
$modules = (& php -m) -join ' '
$missing = @('intl', 'gd', 'zip', 'fileinfo', 'pdo_mysql', 'mbstring', 'openssl') | Where-Object { $modules -notmatch "(?i)\b$_\b" }
if ($missing) { Fail ("Thieu extension PHP: " + ($missing -join ', ') + ". Bat trong C:\xampp\php\php.ini (bo dau ; truoc extension=...), luu file roi chay lai.") }
if (-not (Test-Path .env)) { Fail 'Khong co file .env (goi chuyen may phai co). Neu tao moi: copy .env.example .env; php artisan key:generate' }

Step '2/7 Cai thu vien PHP (composer install)'
& composer install --no-interaction
Check-Exit 'composer install'

Step '3/7 Cai thu vien JS va build giao dien (npm)'
if (Test-Path package-lock.json) { & npm ci } else { & npm install }
Check-Exit 'npm install'
& npm run build
Check-Exit 'npm run build'

Step '4/7 Tao cac thu muc can thiet'
foreach ($dir in 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'storage\app\private', 'bootstrap\cache', 'public\uploads') {
    New-Item -ItemType Directory -Force $dir | Out-Null
}

Step '5/7 Database'
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
if (-not (Test-Path $mysql)) { Fail "Khong thay $mysql. Cai XAMPP vao C:\xampp." }
$db = Read-EnvValue 'DB_DATABASE' 'smacus'
$user = Read-EnvValue 'DB_USERNAME' 'root'
$pass = Read-EnvValue 'DB_PASSWORD' ''
$auth = @("-u$user")
if ($pass) { $auth += "-p$pass" }

& $mysql @auth -N -e 'SELECT 1' | Out-Null
if ($LASTEXITCODE -ne 0) { Fail 'Khong ket noi duoc MySQL. Mo XAMPP Control Panel, bam Start o dong MySQL roi chay lai.' }

$tables = [int](& $mysql @auth -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$db'")
$sql = Join-Path $root 'smacus-database.sql'
if ($tables -gt 0) {
    Write-Host "Database '$db' da co $tables bang -> BO QUA buoc nhap du lieu (khong ghi de)." -ForegroundColor Yellow
    Write-Host 'Muon nhap lai tu file sao luu: tu xoa database do trong phpMyAdmin roi chay lai script.' -ForegroundColor Yellow
} elseif (Test-Path $sql) {
    & $mysql @auth -e "CREATE DATABASE IF NOT EXISTS ``$db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    Check-Exit 'Tao database'
    & $mysql @auth --default-character-set=utf8mb4 $db -e ("source " + ($sql -replace '\\', '/'))
    Check-Exit 'Nhap database'
    Write-Host "Da nhap du lieu tu smacus-database.sql vao '$db'." -ForegroundColor Green
} else {
    & $mysql @auth -e "CREATE DATABASE IF NOT EXISTS ``$db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    Write-Host 'Khong co smacus-database.sql -> tao database trong (se tao bang o buoc sau).' -ForegroundColor Yellow
}

Step '6/7 Cap nhat bang, tai nguyen Filament, xoa cache'
& php artisan migrate --no-interaction
Check-Exit 'migrate'
& php artisan filament:assets
Check-Exit 'filament:assets'
& php artisan optimize:clear
Check-Exit 'optimize:clear'

Step '7/7 Bo nho Claude Code (ghi chu cua tro ly)'
$backup = Join-Path $root '.claude-memory-backup'
if (Test-Path $backup) {
    # Ten thu muc nho cua Claude Code duoc sinh tu duong dan du an.
    $key = ($root -replace '[:\\/]', '-')
    $key = $key.Substring(0, 1).ToLower() + $key.Substring(1)
    $target = Join-Path $env:USERPROFILE ".claude\projects\$key\memory"
    New-Item -ItemType Directory -Force $target | Out-Null
    Get-ChildItem $backup -File | ForEach-Object {
        if (-not (Test-Path (Join-Path $target $_.Name))) { Copy-Item $_.FullName $target }
    }
    Write-Host "Da chep ghi chu vao $target"
} else {
    Write-Host 'Khong co .claude-memory-backup -> bo qua.'
}

Write-Host "`nXONG. Chay thu:  php artisan serve   roi mo http://127.0.0.1:8000/$(Read-EnvValue 'ADMIN_PATH' 'quan-tri')" -ForegroundColor Green
Write-Host 'Dang nhap bang tai khoan cu (database da chuyen sang nguyen ven).' -ForegroundColor Green
