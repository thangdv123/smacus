<?php

namespace App\Filament\Resources\Leads\Schemas;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use App\Models\Faq;
use App\Models\Lead;
use App\Models\LeadAttachment;
use App\Models\Product;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Module 12 — Trang xem/sửa lead: thông tin khách, yêu cầu, xử lý (trạng thái, người phụ trách, ghi chú),
 * file đính kèm và nguồn (chỉ xem).
 */
class LeadForm
{
    public const INCOTERMS = ['EXW', 'FCA', 'FOB', 'CFR', 'CIF', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(['default' => 1, 'lg' => 3])
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            self::customerSection(),
                            self::requestSection(),
                        ])->columnSpan(['lg' => 2]),

                        Group::make([
                            self::handlingSection(),
                            self::attachmentsSection(),
                            self::sourceSection(),
                        ])->columnSpan(['lg' => 1]),
                    ]),
            ]);
    }

    /** @return array<string, string> */
    public static function localeOptions(): array
    {
        $all = ['vi' => 'Tiếng Việt', 'en' => 'English'];
        $locale = auth()->user()?->leadLocale();

        return $locale === null ? $all : array_intersect_key($all, [$locale => true]);
    }

    private static function customerSection(): Section
    {
        return Section::make('Thông tin khách')
            ->icon('heroicon-o-user')
            ->columns(2)
            ->schema([
                TextInput::make('name')
                    ->label('Họ tên')
                    ->required()
                    ->maxLength(255),
                TextInput::make('company')
                    ->label('Công ty')
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Số điện thoại')
                    ->tel()
                    ->maxLength(50)
                    ->requiredWithout('email')
                    ->validationMessages(['required_without' => 'Cần ít nhất số điện thoại hoặc email.']),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255)
                    ->requiredWithout('phone')
                    ->validationMessages(['required_without' => 'Cần ít nhất số điện thoại hoặc email.']),
                TextInput::make('company_website')
                    ->label('Website công ty')
                    ->maxLength(255),
                TextInput::make('country')
                    ->label('Quốc gia')
                    ->maxLength(100),
                TextInput::make('province_state')
                    ->label('Tỉnh / Bang')
                    ->maxLength(100),
            ]);
    }

    private static function requestSection(): Section
    {
        return Section::make('Yêu cầu')
            ->icon('heroicon-o-clipboard-document-list')
            ->columns(2)
            ->schema([
                Select::make('type')
                    ->label('Loại')
                    ->options(LeadType::class)
                    ->default(LeadType::Quote)
                    ->native(false)
                    ->required(),
                Select::make('locale')
                    ->label('Ngôn ngữ')
                    // Sale chỉ chọn được ngôn ngữ của mình.
                    ->options(fn (): array => self::localeOptions())
                    ->default(fn (): string => auth()->user()?->leadLocale() ?? 'vi')
                    ->live()
                    ->native(false)
                    ->required(),
                Select::make('product_id')
                    ->label('Sản phẩm')
                    ->placeholder('Không gắn sản phẩm')
                    ->options(fn (): array => Product::query()->withTrashed()->with('translations')->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (Product $product): array => [$product->getKey() => Faq::nameOf($product)])
                        ->all())
                    ->searchable()
                    ->columnSpanFull(),
                TextInput::make('product_interest')
                    ->label('Sản phẩm quan tâm (khách ghi)')
                    ->maxLength(255),
                TextInput::make('quantity')
                    ->label('Số lượng')
                    ->maxLength(100),
                TextInput::make('destination_port')
                    ->label('Cảng đến')
                    ->maxLength(150),
                Select::make('incoterm')
                    ->label('Incoterm')
                    ->options(array_combine(self::INCOTERMS, self::INCOTERMS))
                    ->placeholder('—'),
                Textarea::make('message')
                    ->label('Nội dung khách gửi')
                    ->rows(5)
                    ->columnSpanFull(),
            ]);
    }

    private static function handlingSection(): Section
    {
        return Section::make('Xử lý')
            ->icon('heroicon-o-briefcase')
            ->schema([
                Select::make('status')
                    ->label('Trạng thái')
                    ->options(LeadStatus::class)
                    ->default(LeadStatus::New)
                    ->native(false)
                    ->required(),
                Select::make('assigned_to')
                    ->label('Người phụ trách')
                    ->placeholder('Chưa phân công')
                    // Chỉ người xử lý được lead ngôn ngữ này (admin + sale đúng ngôn ngữ).
                    ->options(fn (\Filament\Schemas\Components\Utilities\Get $get): array => User::query()
                        ->active()
                        ->canHandleLocale($get('locale'))
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable(),
                TextEntry::make('quoted_at_display')
                    ->label('Đã gửi báo giá lúc')
                    ->state(fn (?Lead $record): ?string => $record?->quoted_at?->format('d/m/Y H:i'))
                    ->placeholder('Chưa gửi')
                    ->hiddenOn('create'),
                Textarea::make('notes')
                    ->label('Ghi chú nội bộ')
                    ->helperText('Chỉ nhân viên thấy, khách không thấy.')
                    ->rows(5),
            ]);
    }

    private static function attachmentsSection(): Section
    {
        return Section::make('File đính kèm')
            ->icon('heroicon-o-paper-clip')
            ->hiddenOn('create')
            ->visible(fn (?Lead $record): bool => (bool) $record?->attachments()->exists())
            ->schema([
                TextEntry::make('attachments_list')
                    ->hiddenLabel()
                    ->state(fn (?Lead $record): HtmlString => new HtmlString(
                        $record?->attachments->map(fn (LeadAttachment $file): string => sprintf(
                            '<div><a href="%s" class="text-primary-600 underline">%s</a> <span class="text-gray-500">(%s)</span></div>',
                            e($file->downloadUrl()),
                            e($file->original_name),
                            e($file->humanSize()),
                        ))->join('') ?? ''
                    )),
            ]);
    }

    private static function sourceSection(): Section
    {
        $entry = fn (string $name, string $label): TextEntry => TextEntry::make("source_{$name}")
            ->label($label)
            ->state(fn (?Lead $record): mixed => $record?->{$name})
            ->placeholder('—')
            ->copyable()
            ->extraAttributes(['class' => 'break-all']);

        return Section::make('Nguồn (chỉ xem)')
            ->icon('heroicon-o-globe-alt')
            ->collapsible()
            ->hiddenOn('create')
            ->schema([
                TextEntry::make('created_at_display')
                    ->label('Thời gian gửi')
                    ->state(fn (?Lead $record): ?string => $record?->created_at?->format('d/m/Y H:i')),
                $entry('source_url', 'Trang gửi form'),
                $entry('referrer', 'Đến từ (referrer)'),
                $entry('utm_source', 'UTM source'),
                $entry('utm_medium', 'UTM medium'),
                $entry('utm_campaign', 'UTM campaign'),
                $entry('gclid', 'gclid (Google Ads)'),
                $entry('ip', 'IP'),
                $entry('user_agent', 'Trình duyệt'),
                TextEntry::make('consent_display')
                    ->label('Đồng ý chính sách bảo mật')
                    ->state(fn (?Lead $record): string => $record?->consent ? 'Có' : 'Không'),
            ]);
    }
}
