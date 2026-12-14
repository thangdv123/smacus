<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Enums\MenuItemType;
use App\Filament\Support\Bilingual;
use App\Models\MenuItem;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

/**
 * Các mục của một menu: cây cha/con (tối đa MenuItem::MAX_DEPTH cấp), song ngữ, sắp xếp bằng nút lên/xuống.
 */
class MenuItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Các mục trong menu';

    protected static ?string $modelLabel = 'mục menu';

    protected static ?string $pluralModelLabel = 'mục menu';

    /** Bộ nhớ tạm thứ tự cây trong 1 request. */
    private ?array $treeCache = null;

    private const FIELDS = ['type', 'linkable_id', 'parent_id', 'open_in_new_tab', 'show_children', 'is_active'];

    public function isReadOnly(): bool
    {
        return false;
    }

    // ------------------------------------------------------------------
    // Form
    // ------------------------------------------------------------------

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->columnSpanFull()->schema([
                Select::make('type')
                    ->label('Loại liên kết')
                    ->options(MenuItemType::class)
                    ->default(MenuItemType::Page->value)
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (Set $set): void {
                        $set('linkable_id', null);
                        $set('show_children', false);
                    }),
                Select::make('linkable_id')
                    ->label(fn (Get $get): string => 'Chọn '.mb_strtolower(self::type($get('type'))?->getLabel() ?? 'mục'))
                    ->options(fn (Get $get): array => self::targetOptions(self::type($get('type'))))
                    ->searchable()
                    ->required(fn (Get $get): bool => (bool) self::type($get('type'))?->needsTarget())
                    ->visible(fn (Get $get): bool => (bool) self::type($get('type'))?->needsTarget())
                    ->live()
                    ->helperText('Mục chưa xuất bản / đang tắt vẫn chọn được, nhưng chỉ hiện trên menu khi đã xuất bản.'),
                Select::make('parent_id')
                    ->label('Mục cha')
                    ->placeholder('— Không có (mục cấp 1) —')
                    ->options(fn (?MenuItem $record): array => $this->parentOptions($record))
                    ->helperText('Chọn mục cha để thành menu con (menu thả xuống). Tối đa '.MenuItem::MAX_DEPTH.' cấp.')
                    ->rule(fn (?MenuItem $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if (blank($value)) {
                            return;
                        }

                        $rows = $this->treeRows();
                        $newDepth = ($rows[(int) $value] ?? 0) + 1;
                        $height = $record ? $this->subtreeHeight($record->getKey()) : 0;

                        if ($newDepth + $height > MenuItem::MAX_DEPTH - 1) {
                            $fail('Vượt quá '.MenuItem::MAX_DEPTH.' cấp menu. Hãy chọn mục cha ở cấp cao hơn.');
                        }
                    }),
                Toggle::make('show_children')
                    ->label('Tự hiện danh mục con làm menu con')
                    ->helperText('Thêm danh mục mới trong admin là menu tự có, không cần sửa menu.')
                    ->visible(fn (Get $get): bool => (bool) self::type($get('type'))?->canShowChildren())
                    ->inline(false),
                Toggle::make('open_in_new_tab')
                    ->label('Mở trong tab mới')
                    ->inline(false),
                Toggle::make('is_active')
                    ->label('Bật')
                    ->default(true)
                    ->inline(false),
            ]),
            Bilingual::tabs(fn (string $locale): array => [
                TextInput::make('label')
                    ->label('Tên hiển thị')
                    ->maxLength(150)
                    ->placeholder(fn (Get $get): ?string => self::autoLabel($get('../../type'), $get('../../linkable_id'), $locale))
                    ->helperText(fn (Get $get): string => self::type($get('../../type')) === MenuItemType::Custom
                        ? 'Bắt buộc với liên kết tự nhập.'
                        : 'Để trống = dùng tên tự động (chữ mờ trong ô).')
                    ->required(fn (Get $get): bool => self::type($get('../../type')) === MenuItemType::Custom
                        && $get('is_visible')
                        && ($locale === 'vi' || filled($get('url')))),
                TextInput::make('url')
                    ->label('Liên kết')
                    ->placeholder($locale === 'vi' ? '/vi/lien-he  hoặc  https://zalo.me/…' : '/en/contact  or  https://…')
                    ->helperText($locale === 'vi'
                        ? 'Trang trong site bắt đầu bằng "/", trang ngoài bằng https://. Có thể dùng tel:… hoặc mailto:…'
                        : 'Để trống = mục này không hiện ở menu English.')
                    ->maxLength(1000)
                    ->visible(fn (Get $get): bool => self::type($get('../../type')) === MenuItemType::Custom)
                    ->required(fn (Get $get): bool => $locale === 'vi' && (bool) $get('is_visible'))
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (filled($value) && ! preg_match('~^(/|https?://|tel:|mailto:|#)~i', trim($value))) {
                            $fail('Liên kết phải bắt đầu bằng "/", http(s)://, tel:, mailto: hoặc #.');
                        }
                    }),
                Toggle::make('is_visible')
                    ->label('Hiện ở menu '.Bilingual::LOCALES[$locale])
                    ->default(true)
                    ->live(),
            ]),
        ]);
    }

    // ------------------------------------------------------------------
    // Bảng
    // ------------------------------------------------------------------

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['translations', 'linkable.translations'])
                ->when($this->treeRows() !== [], fn (Builder $q) => $q->orderByRaw('FIELD(menu_items.id, '.implode(',', array_keys($this->treeRows())).')')))
            ->paginated(false)
            ->emptyStateHeading('Menu chưa có mục nào')
            ->emptyStateDescription('Bấm "Thêm mục" để thêm trang, danh mục, sản phẩm, bài viết hoặc liên kết tự nhập.')
            ->columns([
                TextColumn::make('label')
                    ->label('Mục menu')
                    ->state(fn (MenuItem $record): HtmlString => $this->labelHtml($record))
                    ->description(fn (MenuItem $record): HtmlString => $this->targetHtml($record)),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->color('gray'),
                IconColumn::make('visible_vi')
                    ->label('Hiện VI')
                    ->state(fn (MenuItem $record): bool => $this->hiddenReason($record, 'vi') === null)
                    ->boolean()
                    ->tooltip(fn (MenuItem $record): ?string => $this->hiddenReason($record, 'vi'))
                    ->alignCenter(),
                IconColumn::make('visible_en')
                    ->label('Hiện EN')
                    ->state(fn (MenuItem $record): bool => $this->hiddenReason($record, 'en') === null)
                    ->boolean()
                    ->tooltip(fn (MenuItem $record): ?string => $this->hiddenReason($record, 'en'))
                    ->alignCenter(),
                ToggleColumn::make('is_active')
                    ->label('Bật'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Thêm mục')
                    ->modalWidth('3xl')
                    ->using(function (array $data): Model {
                        $translations = Arr::pull($data, Bilingual::STATE_KEY, []);
                        $item = new MenuItem(Arr::only($data, self::FIELDS));
                        $item->menu_id = $this->getOwnerRecord()->getKey();
                        self::fillTranslations($item, $translations);
                        $item->save();
                        $this->treeCache = null;

                        return $item;
                    }),
            ])
            ->recordActions([
                Action::make('moveUp')
                    ->label('Lên')
                    ->icon(Heroicon::ChevronUp)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (MenuItem $record): bool => $this->siblingIndex($record) === 0)
                    ->action(fn (MenuItem $record) => $this->move($record, -1)),
                Action::make('moveDown')
                    ->label('Xuống')
                    ->icon(Heroicon::ChevronDown)
                    ->iconButton()
                    ->color('gray')
                    ->disabled(fn (MenuItem $record): bool => $this->siblingIndex($record) === $this->siblings($record)->count() - 1)
                    ->action(fn (MenuItem $record) => $this->move($record, 1)),
                EditAction::make()
                    ->modalWidth('3xl')
                    ->fillForm(fn (MenuItem $record): array => [
                        ...Arr::only($record->attributesToArray(), self::FIELDS),
                        'type' => $record->type?->value,
                        Bilingual::STATE_KEY => collect(Bilingual::LOCALES)->mapWithKeys(fn ($label, string $locale): array => [
                            $locale => [
                                'label' => $record->translate($locale, false)?->label,
                                'url' => $record->translate($locale, false)?->url,
                                'is_visible' => $record->translate($locale, false)?->is_visible ?? true,
                            ],
                        ])->all(),
                    ])
                    ->using(function (MenuItem $record, array $data): Model {
                        $translations = Arr::pull($data, Bilingual::STATE_KEY, []);
                        $record->fill(Arr::only($data, self::FIELDS));
                        self::fillTranslations($record, $translations);
                        $record->save();
                        $this->treeCache = null;

                        return $record;
                    }),
                DeleteAction::make()
                    ->modalDescription('Các mục con (nếu có) sẽ chuyển lên cấp của mục này.')
                    ->after(fn () => $this->treeCache = null),
            ]);
    }

    // ------------------------------------------------------------------
    // Hỗ trợ
    // ------------------------------------------------------------------

    private static function type(mixed $state): ?MenuItemType
    {
        return $state instanceof MenuItemType ? $state : MenuItemType::tryFrom((string) $state);
    }

    /** Lưu bản dịch cả 2 ngôn ngữ (luôn có đủ 2 dòng để giữ cài đặt "Hiện ở menu"). */
    private static function fillTranslations(MenuItem $item, array $translations): void
    {
        $isCustom = $item->type === MenuItemType::Custom;

        foreach (array_keys(Bilingual::LOCALES) as $locale) {
            $values = $translations[$locale] ?? [];
            $item->translateOrNew($locale)->fill([
                'label' => filled($values['label'] ?? null) ? trim($values['label']) : null,
                'url' => $isCustom && filled($values['url'] ?? null) ? trim($values['url']) : null,
                'is_visible' => (bool) ($values['is_visible'] ?? true),
            ]);
        }
    }

    /** @return array<int, string> */
    private static function targetOptions(?MenuItemType $type): array
    {
        $name = fn (Model $m): string => $m->translate('vi', false)?->name ?? $m->translate('vi', false)?->title ?? "#{$m->getKey()}";

        return match ($type) {
            MenuItemType::ProductCategory => ProductCategory::treeOptions(),
            MenuItemType::NewsCategory => NewsCategory::treeOptions(),
            MenuItemType::Product => Product::query()->with('translations')->orderBy('code')->get()
                ->mapWithKeys(fn (Product $p): array => [$p->getKey() => "{$p->code} — {$name($p)}"])->all(),
            MenuItemType::Post => Post::query()->with('translations')->latest('published_at')->get()
                ->mapWithKeys(fn (Post $p): array => [$p->getKey() => $name($p)])->all(),
            MenuItemType::Page => Page::query()->with('translations')->orderByRaw('`key` IS NULL')->orderBy('id')->get()
                ->mapWithKeys(fn (Page $p): array => [$p->getKey() => $name($p)])->all(),
            default => [],
        };
    }

    /** Chữ mờ trong ô "Tên hiển thị": tên sẽ dùng nếu để trống. */
    private static function autoLabel(mixed $typeState, mixed $linkableId, string $locale): ?string
    {
        $type = self::type($typeState);

        if (! $type || $type === MenuItemType::Custom) {
            return null;
        }

        if (! $type->needsTarget()) {
            return $type->defaultLabel($locale);
        }

        $target = filled($linkableId) ? $type->linkableClass()::withTrashed()->find($linkableId) : null;
        $translation = $target?->translate($locale, false);

        return $translation
            ? ($translation->name ?? $translation->title)
            : ($target ? '(chưa có bản '.Bilingual::LOCALES[$locale].')' : null);
    }

    /**
     * Thứ tự cây của menu đang sửa: [id => độ sâu]. Nút có cha không tồn tại coi như cấp 1.
     *
     * @return array<int, int>
     */
    private function treeRows(): array
    {
        if ($this->treeCache !== null) {
            return $this->treeCache;
        }

        $items = MenuItem::query()
            ->where('menu_id', $this->getOwnerRecord()->getKey())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'parent_id']);

        $ids = $items->pluck('id')->all();
        $byParent = $items->groupBy(fn (MenuItem $i): string => in_array($i->parent_id, $ids, true) ? (string) $i->parent_id : '');
        $rows = [];

        $walk = function (string $parent, int $depth) use (&$walk, &$rows, $byParent): void {
            foreach ($byParent->get($parent, collect()) as $item) {
                $rows[$item->id] = $depth;
                if ($depth < 20) {
                    $walk((string) $item->id, $depth + 1);
                }
            }
        };
        $walk('', 0);

        return $this->treeCache = $rows;
    }

    /** Số cấp con bên dưới một mục (lá = 0). */
    private function subtreeHeight(int $id): int
    {
        $rows = $this->treeRows();
        $ids = array_keys($rows);
        $start = array_search($id, $ids, true);
        $height = 0;

        for ($i = $start + 1; $i < count($ids) && $rows[$ids[$i]] > $rows[$id]; $i++) {
            $height = max($height, $rows[$ids[$i]] - $rows[$id]);
        }

        return $height;
    }

    /** @return array<int, string> */
    private function parentOptions(?MenuItem $record): array
    {
        $rows = $this->treeRows();
        $exclude = $record ? [$record->getKey(), ...$this->descendantIds($record->getKey())] : [];
        $items = MenuItem::query()->with(['translations', 'linkable.translations'])->findMany(array_keys($rows))->keyBy('id');
        $options = [];

        foreach ($rows as $id => $depth) {
            if ($depth < MenuItem::MAX_DEPTH - 1 && ! in_array($id, $exclude, true)) {
                $options[$id] = str_repeat('— ', $depth).$items[$id]->adminLabel();
            }
        }

        return $options;
    }

    /** @return list<int> */
    private function descendantIds(int $id): array
    {
        $rows = $this->treeRows();
        $ids = array_keys($rows);
        $start = array_search($id, $ids, true);
        $result = [];

        for ($i = $start + 1; $i < count($ids) && $rows[$ids[$i]] > $rows[$id]; $i++) {
            $result[] = $ids[$i];
        }

        return $result;
    }

    private function siblings(MenuItem $record)
    {
        return MenuItem::query()
            ->where('menu_id', $record->menu_id)
            ->where('parent_id', $record->parent_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->pluck('id');
    }

    private function siblingIndex(MenuItem $record): int
    {
        return (int) $this->siblings($record)->search($record->getKey());
    }

    /** Đổi chỗ với mục cùng cấp liền trước (-1) / liền sau (+1). */
    private function move(MenuItem $record, int $direction): void
    {
        $ids = $this->siblings($record)->all();
        $index = array_search($record->getKey(), $ids, true);
        $target = $index + $direction;

        if ($index === false || ! isset($ids[$target])) {
            return;
        }

        [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

        foreach ($ids as $position => $id) {
            MenuItem::query()->whereKey($id)->update(['sort_order' => $position + 1]);
        }

        $this->treeCache = null;
    }

    private function labelHtml(MenuItem $record): HtmlString
    {
        $depth = $this->treeRows()[$record->getKey()] ?? 0;
        $prefix = $depth ? '<span style="color:#9ca3af">'.str_repeat('—&nbsp;', $depth).'</span>' : '';
        $label = e($record->adminLabel());
        $en = $record->translate('en', false)?->label;
        $enHtml = filled($en) ? ' <span style="color:#6b7280;font-weight:400">/ '.e($en).'</span>' : '';

        return new HtmlString($prefix.'<strong>'.$label.'</strong>'.$enHtml);
    }

    private function targetHtml(MenuItem $record): HtmlString
    {
        $depth = $this->treeRows()[$record->getKey()] ?? 0;
        $pad = $depth ? 'padding-left:'.($depth * 1.6).'em;' : '';

        if ($record->isBroken()) {
            return new HtmlString('<span style="'.$pad.'color:#dc2626">⚠ Mục được trỏ tới đã bị xóa — hãy sửa hoặc xóa mục menu này.</span>');
        }

        $text = match (true) {
            $record->type === MenuItemType::Custom => $record->translate('vi', false)?->url ?? '',
            $record->type?->needsTarget() => '→ '.$record->targetName(),
            default => '→ '.($record->resolve('vi')['url'] ?? ''),
        };

        if ($record->show_children) {
            $text .= ' · tự hiện danh mục con';
        }

        return new HtmlString('<span style="'.$pad.'">'.e($text).'</span>');
    }

    /** Lý do mục không hiện ở một ngôn ngữ (null = đang hiện). */
    private function hiddenReason(MenuItem $record, string $locale): ?string
    {
        $language = Bilingual::LOCALES[$locale];

        if ($record->resolve($locale) !== null) {
            $parentId = $record->parent_id;
            while ($parentId && ($parent = MenuItem::query()->with(['translations', 'linkable.translations'])->find($parentId))) {
                if ($parent->resolve($locale) === null) {
                    return 'Mục cha đang bị ẩn ở bản '.$language;
                }
                $parentId = $parent->parent_id;
            }

            return null;
        }

        $translation = $record->translate($locale, false);

        return match (true) {
            ! $record->is_active => 'Mục đang tắt',
            $translation && ! $translation->is_visible => 'Đã tắt "Hiện ở menu '.$language.'"',
            $record->isBroken() => 'Mục được trỏ tới đã bị xóa',
            $record->type === MenuItemType::Custom && blank($translation?->url) => 'Chưa nhập liên kết bản '.$language,
            $record->type === MenuItemType::Custom => 'Chưa nhập tên bản '.$language,
            default => 'Mục được trỏ tới chưa xuất bản bản '.$language.' (hoặc đang tắt)',
        };
    }
}
