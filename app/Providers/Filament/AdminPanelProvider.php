<?php

namespace App\Providers\Filament;

use App\Livewire\MediaLibrary;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path(config('app.admin_path'))
            ->favicon(asset('favicon-32x32.png'))
            ->login()
            // Chuông thông báo (lead mới…), tự kiểm tra mỗi 30 giây.
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            // Route cần đăng nhập admin: tải file khách gửi kèm lead.
            ->authenticatedRoutes(function (): void {
                \Illuminate\Support\Facades\Route::get('lead-attachments/{attachment}', \App\Http\Controllers\LeadAttachmentDownloadController::class)
                    ->whereNumber('attachment')
                    ->name('lead-attachments.download');
            })
            ->colors([
                'primary' => Color::Amber,
            ])
            ->navigationGroups([
                'Sản phẩm',
                'Nội dung',
                'Giao diện',
                'Khách hàng',
                'Hệ thống',
            ])
            // Trang quản trị không cho Google / bot index (robots.txt không ghi đường dẫn admin để khỏi lộ).
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): string => '<meta name="robots" content="noindex, nofollow">')
            // Popup thư viện media dùng chung cho mọi ô MediaPicker (render 1 lần, ngoài form)
            // CKEditor 5 (build bằng Vite: npm run build).
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Filament::auth()->user()?->isAdmin()
                    ? Blade::render("@vite('resources/js/ckeditor.js')")
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => Filament::auth()->user()?->isAdmin()
                    ? Blade::render(
                        '@livewire($component, [\'picker\' => true], key(\'media-library-picker\'))',
                        ['component' => MediaLibrary::class],
                    )
                    : '',
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // Bảng điều khiển riêng (Module 15): App\Filament\Pages\Dashboard, widget trong app/Filament/Widgets.
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
