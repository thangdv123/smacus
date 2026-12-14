<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\SiteTheme;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Chọn mẫu giao diện cho website public (Mẫu 1, Mẫu 2…). Lưu settings 'site_theme'; lưu xong cache trang tự xóa.
 */
class Themes extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Giao diện';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $navigationLabel = 'Mẫu giao diện';

    protected static ?int $navigationSort = 0;

    protected static ?string $title = 'Mẫu giao diện';

    protected static ?string $slug = 'mau-giao-dien';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['theme' => SiteTheme::current()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Mẫu đang dùng')
                    ->description('Bố cục và nội dung giữ nguyên; đổi mẫu là website đổi ngay.')
                    ->schema([
                        Radio::make('theme')
                            ->hiddenLabel()
                            ->required()
                            ->in(array_keys(SiteTheme::THEMES))
                            ->options(collect(SiteTheme::THEMES)->map(fn (array $t) => $t[0])->all())
                            ->descriptions(collect(SiteTheme::THEMES)->map(fn (array $t) => $t[1])->all()),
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
                            ->label('Lưu')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                        Action::make('view')
                            ->label('Xem website')
                            ->color('gray')
                            ->url('/vi', shouldOpenInNewTab: true),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        $theme = $this->form->getState()['theme'];
        if (! isset(SiteTheme::THEMES[$theme])) {
            return;
        }
        Setting::set(SiteTheme::SETTING, $theme);

        Notification::make()->success()->title('Đã đổi sang '.SiteTheme::THEMES[$theme][0])->send();
    }
}
