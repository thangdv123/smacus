<?php
// Tạo favicon từ hình chim trong logo. Chạy: php scripts/tao-favicon.php public/uploads/2026/12/smacus-logo.webp public
$src = imagecreatefromwebp($argv[1]); $out = rtrim($argv[2], '/');
$w = imagesx($src); $h = imagesy($src);
// Tìm vùng hình chim: các dòng có điểm ảnh đậm, dừng ở khoảng trống trước chữ
$rows = [];
for ($y = 0; $y < $h; $y++) { $n = 0; for ($x = 0; $x < $w; $x++) { $c = imagecolorsforindex($src, imagecolorat($src, $x, $y)); if ($c['alpha'] < 100 && ($c['red'] + $c['green'] + $c['blue']) < 600) $n++; } $rows[$y] = $n; }
$top = 0; while ($rows[$top] == 0) $top++;
$bottom = $top; $gap = 0;
for ($y = $top; $y < $h; $y++) { if ($y > $top + 50 && $rows[$y] > 3 * max(1, $rows[$y - 1])) break; $bottom = $y; }
$left = $w; $right = 0;
for ($y = $top; $y <= $bottom; $y++) for ($x = 0; $x < $w; $x++) { $c = imagecolorsforindex($src, imagecolorat($src, $x, $y)); if ($c['alpha'] < 100 && ($c['red'] + $c['green'] + $c['blue']) < 600) { $left = min($left, $x); $right = max($right, $x); } }
echo "eagle box: x $left-$right, y $top-$bottom\n";
$bw = $right - $left + 1; $bh = $bottom - $top + 1;
$make = function (int $size, bool $bg, float $pad) use ($src, $left, $top, $bw, $bh) {
    $im = imagecreatetruecolor($size, $size); imagealphablending($im, false); imagesavealpha($im, true);
    imagefill($im, 0, 0, $bg ? imagecolorallocatealpha($im, 255, 255, 255, 0) : imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    $inner = $size * (1 - 2 * $pad); $s = min($inner / $bw, $inner / $bh);
    $dw = (int) round($bw * $s); $dh = (int) round($bh * $s);
    imagecopyresampled($im, $src, (int) (($size - $dw) / 2), (int) (($size - $dh) / 2), $left, $top, $dw, $dh, $bw, $bh);
    return $im;
};
$png = function ($im) { ob_start(); imagepng($im, null, 9); return ob_get_clean(); };
imagepng($make(32, false, 0.02), "$out/favicon-32x32.png", 9);
imagepng($make(180, true, 0.1), "$out/apple-touch-icon.png", 9);
// favicon.ico chứa ảnh PNG 16, 32, 48
$imgs = array_map(fn ($s) => [$s, $png($make($s, false, 0.02))], [16, 32, 48]);
$ico = pack('vvv', 0, 1, count($imgs)); $off = 6 + 16 * count($imgs); $data = '';
foreach ($imgs as [$s, $d]) { $ico .= pack('CCCCvvVV', $s, $s, 0, 0, 1, 32, strlen($d), $off); $off += strlen($d); $data .= $d; }
file_put_contents("$out/favicon.ico", $ico.$data);
echo "ok\n";
