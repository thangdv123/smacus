<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Components\MediaPicker;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Banner cố định của website (ảnh + chữ Việt/Anh), tách khỏi Cài đặt cho dễ thay.
 * Lưu vào bảng settings (giữ nguyên key cũ). Slide đầu trang quản lý ở Giao diện → Slide banner.
 */
class Banners extends Page
{
    /**
     * Mỗi banner: ảnh (dùng chung 2 ngôn ngữ) + các trường chữ theo ngôn ngữ.
     *
     * @var array<string, array{title: string, description: string, image: string, image_help: string, texts: array<string, array{0: string, 1: string, 2: int}>}>
     */
    private const BANNERS = [
        'hero' => [
            'title' => 'Banner đầu trang chủ (dự phòng)',
            'description' => 'Chỉ hiện khi CHƯA có slide nào đang bật ở Giao diện → Slide banner.',
            'image' => 'hero_image_id',
            'image_help' => 'Ảnh ngang, nên từ 1920 × 800 px.',
            'texts' => [
                'hero_title' => ['Tiêu đề', 'input', 120],
                'hero_subtitle' => ['Mô tả ngắn dưới tiêu đề', 'textarea', 300],
            ],
        ],
        'quote' => [
            'title' => 'Banner "Nhận báo giá" (cuối trang chủ)',
            'description' => 'Ảnh nền + tiêu đề + nội dung, có nút "Đăng ký nhận báo giá". Để trống chữ thì dùng câu mặc định.',
            'image' => 'quote_image_id',
            'image_help' => 'Ảnh ngang, nên từ 1920 × 800 px. Nửa bên phải được phủ màu xanh để chữ dễ đọc.',
            'texts' => [
                'quote_title' => ['Tiêu đề', 'input', 120],
                'quote_text' => ['Nội dung', 'textarea', 1000],
            ],
        ],
    ];

    private const LOCALES = ['vi' => 'Tiếng Việt', 'en' => 'English'];

    protected static string|UnitEnum|null $navigationGroup = 'Giao diện';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Banner';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Banner';

    protected static ?string $slug = 'banner';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $state = [];

        foreach (self::BANNERS as $banner) {
            $state[$banner['image']] = Setting::get($banner['image']);
            foreach (array_keys($banner['texts']) as $key) {
                foreach (array_keys(self::LOCALES) as $locale) {
                    $state[$key][$locale] = Setting::get($key, $locale);
                }
            }
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components(collect(self::BANNERS)->map(
                fn (array $banner): Section => Section::make($banner['title'])
                    ->description($banner['description'])
                    ->columns(2)
                    ->schema([
                        MediaPicker::make($banner['image'])
                            ->label('Ảnh banner')
                            ->helperText($banner['image_help']),
                        Tabs::make($banner['title'])
                            ->tabs(collect(self::LOCALES)->map(
                                fn (string $label, string $locale): Tab => Tab::make($label)->schema(
                                    collect($banner['texts'])->map(
                                        fn (array $field, string $key) => ($field[1] === 'textarea'
                                            ? Textarea::make("{$key}.{$locale}")->rows(3)
                                            : TextInput::make("{$key}.{$locale}"))
                                            ->label($field[0])
                                            ->maxLength($field[2]),
                                    )->values()->all(),
                                ),
                            )->values()->all()),
                    ]),
            )->values()->all())
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Lưu banner')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data): void {
            foreach (self::BANNERS as $banner) {
                Setting::set($banner['image'], $data[$banner['image']] ?? null);
                foreach (array_keys($banner['texts']) as $key) {
                    foreach (array_keys(self::LOCALES) as $locale) {
                        Setting::set($key, $data[$key][$locale] ?? null, $locale);
                    }
                }
            }
        });

        Notification::make()->success()->title('Đã lưu banner')->send();
    }
}
