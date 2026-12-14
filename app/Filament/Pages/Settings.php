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
 * Module 1 — Cài đặt chung (trang form, không phải bảng CRUD).
 */
class Settings extends Page
{
    /** Các key có giá trị riêng cho từng ngôn ngữ. */
    private const TRANSLATABLE_KEYS = ['company_name', 'address', 'working_hours', 'footer_about', 'slogan_title', 'slogan_subtitle'];
    // Banner (hero_*, quote_*): trang Giao diện → Banner (App\Filament\Pages\Banners).

    /** Các key dùng chung hai ngôn ngữ. */
    private const SHARED_KEYS = ['hotline', 'zalo', 'whatsapp', 'email', 'tax_code', 'ga4_measurement_id', 'logo_id', 'logo_dark_id', 'facebook_url'];

    private const LOCALES = ['vi' => 'Tiếng Việt', 'en' => 'English'];

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Cài đặt';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Cài đặt chung';

    protected static ?string $slug = 'cai-dat';

    /** Module 13: chỉ admin. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $state = [];

        foreach (self::SHARED_KEYS as $key) {
            $state[$key] = Setting::get($key);
        }

        foreach (self::TRANSLATABLE_KEYS as $key) {
            foreach (array_keys(self::LOCALES) as $locale) {
                $state[$key][$locale] = Setting::get($key, $locale);
            }
        }

        $this->form->fill($state);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin công ty')
                    ->schema([
                        Tabs::make('Ngôn ngữ')
                            ->tabs(collect(self::LOCALES)->map(
                                fn (string $label, string $locale): Tab => Tab::make($label)
                                    ->schema([
                                        TextInput::make("company_name.{$locale}")
                                            ->label('Tên công ty')
                                            ->required($locale === 'vi')
                                            ->validationMessages(['required' => 'Vui lòng nhập tên công ty (tiếng Việt).'])
                                            ->maxLength(255),
                                        Textarea::make("address.{$locale}")
                                            ->label('Địa chỉ')
                                            ->rows(2)
                                            ->maxLength(500),
                                        TextInput::make("working_hours.{$locale}")
                                            ->label('Giờ làm việc')
                                            ->placeholder($locale === 'vi' ? 'Ví dụ: 8:00 – 17:00 (Thứ 2 – Thứ 7)' : 'e.g. 8:00 AM – 5:00 PM (Mon – Sat, GMT+7)')
                                            ->helperText('Hiện trên thanh trên cùng của website.')
                                            ->maxLength(100),
                                    ]),
                            )->values()->all()),
                    ]),

                Section::make('Liên hệ')
                    ->columns(2)
                    ->schema([
                        TextInput::make('hotline')
                            ->label('Hotline')
                            ->tel()
                            ->validationMessages(['regex' => 'Số điện thoại không hợp lệ.'])
                            ->maxLength(30),
                        TextInput::make('zalo')
                            ->label('Zalo (số điện thoại)')
                            ->tel()
                            ->validationMessages(['regex' => 'Số điện thoại không hợp lệ.'])
                            ->maxLength(30),
                        TextInput::make('whatsapp')
                            ->label('WhatsApp')
                            ->helperText('Định dạng quốc tế, chỉ gồm dấu + và chữ số, ví dụ +84901234567.')
                            ->regex('/^\+[1-9]\d{6,14}$/')
                            ->validationMessages(['regex' => 'Nhập theo định dạng quốc tế, ví dụ +84901234567.']),
                        TextInput::make('facebook_url')
                            ->label('Trang Facebook')
                            ->url()
                            ->placeholder('https://facebook.com/...')
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->validationMessages(['email' => 'Email không hợp lệ.'])
                            ->maxLength(255),
                        TextInput::make('tax_code')
                            ->label('Mã số thuế')
                            ->helperText('Hiện ở trang Liên hệ và chân trang.')
                            ->regex('/^[0-9]{10}(-[0-9]{3})?$/')
                            ->validationMessages(['regex' => 'Mã số thuế gồm 10 chữ số (chi nhánh: 10 số-3 số).']),
                    ]),

                Section::make('Giao diện website')
                    ->description('Logo. Ảnh banner và slide: menu Giao diện → Banner / Slide banner.')
                    ->schema([
                        MediaPicker::make('logo_id')
                            ->label('Logo (bản màu, dùng trên nền sáng)')
                            ->helperText('Ảnh nền trong suốt (PNG/WebP). Dùng cho chia sẻ mạng xã hội, Google.'),
                        MediaPicker::make('logo_dark_id')
                            ->label('Logo nền tối (chữ trắng)')
                            ->helperText('Hiện trên header và footer (nền xanh đậm). Trống thì dùng logo bản màu.'),
                    ]),

                Section::make('Trang chủ: slogan, giới thiệu chân trang')
                    ->description('Mục nào để trống thì khu đó tự ẩn (hoặc dùng câu mặc định).')
                    ->collapsible()
                    ->schema([
                        Tabs::make('Trang chủ')
                            ->tabs(collect(self::LOCALES)->map(
                                fn (string $label, string $locale): Tab => Tab::make($label)
                                    ->schema([
                                        TextInput::make("slogan_title.{$locale}")
                                            ->label('Slogan — dòng 1')
                                            ->helperText('Viết phần muốn tô màu trong dấu * *. Ví dụ: Hãy cho chúng tôi biết *nhu cầu của bạn*')
                                            ->maxLength(150),
                                        TextInput::make("slogan_subtitle.{$locale}")
                                            ->label('Slogan — dòng 2 (chữ viết tay)')
                                            ->maxLength(150),
                                        Textarea::make("footer_about.{$locale}")
                                            ->label('Giới thiệu ngắn ở chân trang')
                                            ->rows(3)
                                            ->maxLength(500),
                                    ]),
                            )->values()->all()),
                    ]),

                Section::make('Theo dõi')
                    ->schema([
                        TextInput::make('ga4_measurement_id')
                            ->label('Mã GA4 (Measurement ID)')
                            ->placeholder('G-XXXXXXXXXX')
                            ->regex('/^G-[A-Z0-9]{4,20}$/')
                            ->validationMessages(['regex' => 'Mã GA4 có dạng G-XXXXXXXXXX (chữ in hoa và số).']),
                    ]),
            ])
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
                            ->label('Lưu cài đặt')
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
            foreach (self::SHARED_KEYS as $key) {
                Setting::set($key, $data[$key] ?? null);
            }

            foreach (self::TRANSLATABLE_KEYS as $key) {
                foreach (array_keys(self::LOCALES) as $locale) {
                    Setting::set($key, $data[$key][$locale] ?? null, $locale);
                }
            }
        });

        Notification::make()
            ->success()
            ->title('Đã lưu cài đặt')
            ->send();
    }
}
