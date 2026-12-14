<?php

namespace App\Filament\Resources\Redirects\Schemas;

use App\Models\Redirect;
use Closure;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Section::make('Chuyển hướng')
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('old_url')
                            ->label('Đường dẫn cũ')
                            ->placeholder('/vi/san-pham/ten-cu')
                            ->helperText('Dán cả URL đầy đủ cũng được: hệ thống tự bỏ tên miền, ?query và dấu "/" cuối.')
                            ->required()
                            ->maxLength(500)
                            ->rule(static fn (?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                $old = Redirect::normalizeOldUrl($value);
                                $admin = '/'.trim((string) config('app.admin_path'), '/');

                                if ($old === '/') {
                                    $fail('Không đặt redirect cho trang chủ "/".');
                                } elseif ($old === $admin || str_starts_with($old, $admin.'/')) {
                                    $fail('Không đặt redirect cho trang quản trị.');
                                } elseif (Redirect::query()->where('old_url', $old)->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->exists()) {
                                    $fail("Đường dẫn {$old} đã có redirect khác.");
                                }
                            }),
                        TextInput::make('new_url')
                            ->label('Chuyển tới')
                            ->placeholder('/vi/san-pham/ten-moi  hoặc  https://...')
                            ->helperText('Trang trong site bắt đầu bằng "/"; trang ngoài bắt đầu bằng https://. Nếu đích đang bị chuyển tiếp tiếp, hệ thống tự trỏ thẳng tới đích cuối (không tạo chuỗi).')
                            ->required()
                            ->maxLength(1000)
                            ->rule(static fn (Get $get, ?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                                $value = trim((string) $value);

                                if (! str_starts_with($value, '/') && ! Redirect::isExternalUrl($value)) {
                                    $fail('Đích phải bắt đầu bằng "/" (trang trong site) hoặc http(s)://');

                                    return;
                                }

                                $old = Redirect::normalizeOldUrl($get('old_url'));
                                if ($old === null || Redirect::isExternalUrl($value)) {
                                    return;
                                }

                                $new = Redirect::normalizeNewUrl($value);
                                if (Redirect::normalizeOldUrl($new) === $old) {
                                    $fail('Đích trùng với đường dẫn cũ.');
                                } elseif (Redirect::finalTarget($new, $old, $record?->getKey()) === $old) {
                                    $fail('Đích này đang chuyển hướng ngược về đường dẫn cũ (vòng lặp).');
                                }
                            }),
                        Radio::make('status_code')
                            ->label('Loại')
                            ->options(Redirect::STATUS_CODES)
                            ->descriptions([
                                301 => 'Đổi hẳn địa chỉ (đổi slug, gộp trang). Google chuyển thứ hạng sang trang mới.',
                                302 => 'Chuyển tạm (trang đang sửa, khuyến mãi ngắn hạn).',
                            ])
                            ->default(301)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Đang bật')
                            ->default(true),
                    ]),
                Section::make('Thống kê')
                    ->columnSpan(1)
                    ->visibleOn('edit')
                    ->schema([
                        TextEntry::make('hits')
                            ->label('Lượt chuyển hướng'),
                        TextEntry::make('last_hit_at')
                            ->label('Lần gần nhất')
                            ->dateTime('d/m/Y H:i')
                            ->placeholder('Chưa có'),
                        TextEntry::make('is_auto')
                            ->label('Nguồn')
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Tự động (đổi slug)' : 'Tạo tay'),
                        TextEntry::make('creator.name')
                            ->label('Người tạo')
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label('Ngày tạo')
                            ->dateTime('d/m/Y H:i'),
                    ]),
            ]);
    }
}
