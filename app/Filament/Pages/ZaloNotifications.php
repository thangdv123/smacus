<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\ZaloBot;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Báo lead mới qua Zalo Bot: token, danh sách người nhận (chat_id), kiểm tra kết nối, gửi thử.
 */
class ZaloNotifications extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Báo lead qua Zalo';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Báo lead qua Zalo';

    protected static ?string $slug = 'bao-lead-zalo';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isAdmin();
    }

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'enabled' => (bool) Setting::get(ZaloBot::SETTING_ENABLED),
            'token' => null,
            'recipients' => ZaloBot::recipients(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $hasToken = ZaloBot::token() !== null;

        return $schema
            ->components([
                Section::make('Cách cài đặt')
                    ->collapsible()
                    ->collapsed($hasToken)
                    ->schema([
                        \Filament\Schemas\Components\Text::make(new HtmlString(
                            '<ol class="list-decimal space-y-1 ps-5 text-sm">'
                            .'<li>Vào <a href="https://bot.zaloplatforms.com" target="_blank" rel="noopener" class="text-primary-600 underline">bot.zaloplatforms.com</a>, đăng nhập Zalo, tạo bot → sao chép <b>Bot Token</b> (dạng <code>12345:abc-xyz</code>).</li>'
                            .'<li>Dán token vào ô bên dưới → bấm <b>Lưu</b> → bấm <b>Kiểm tra kết nối</b>.</li>'
                            .'<li>Từng người cần nhận thông báo: mở bot trong Zalo, nhắn 1 tin bất kỳ (vd. "hi").</li>'
                            .'<li>Bấm <b>Lấy người vừa nhắn bot</b> (mỗi lần lấy 1 người; nhiều người thì bấm nhiều lần) → chọn phạm vi nhận → <b>Lưu</b>.</li>'
                            .'<li>Bấm <b>Gửi tin thử</b> để kiểm tra.</li>'
                            .'</ol>'
                        )),
                    ]),

                Section::make('Bot')
                    ->schema([
                        Toggle::make('enabled')
                            ->label('Bật báo lead qua Zalo')
                            ->helperText('Có lead mới (mọi form) → gửi tin Zalo cho người nhận bên dưới.'),
                        TextInput::make('token')
                            ->label('Bot Token')
                            ->password()
                            ->revealable()
                            ->autocomplete('off')
                            ->placeholder($hasToken ? 'Đã lưu token — để trống nếu không đổi' : '12345689:abc-xyz')
                            ->helperText('Lưu mã hóa. Không chia sẻ token cho người khác.')
                            ->regex('/^\d+:[A-Za-z0-9_\-]+$/')
                            ->validationMessages(['regex' => 'Token có dạng số:chuỗi, ví dụ 12345689:abc-xyz.'])
                            ->maxLength(255),
                    ]),

                Section::make('Người nhận')
                    ->description('Chỉ nhắn được cho người đã nhắn bot trước. Sale tiếng Việt chọn "Chỉ lead tiếng Việt", sale xuất khẩu chọn "Chỉ lead tiếng Anh".')
                    ->schema([
                        Repeater::make('recipients')
                            ->hiddenLabel()
                            ->columns(4)
                            ->defaultItems(0)
                            ->addActionLabel('Thêm người nhận')
                            ->reorderable(false)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Tên')
                                    ->maxLength(100),
                                TextInput::make('chat_id')
                                    ->label('Chat ID')
                                    ->required()
                                    ->maxLength(100)
                                    ->distinct()
                                    ->validationMessages(['distinct' => 'Chat ID bị trùng.']),
                                Select::make('scope')
                                    ->label('Nhận')
                                    ->options(ZaloBot::SCOPES)
                                    ->default('all')
                                    ->selectablePlaceholder(false)
                                    ->required(),
                                Toggle::make('active')
                                    ->label('Đang nhận')
                                    ->default(true)
                                    ->inline(false),
                            ]),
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
                    ])->key('form-actions'),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('check')
                ->label('Kiểm tra kết nối')
                ->icon(Heroicon::OutlinedSignal)
                ->color('gray')
                ->action(function (): void {
                    $result = ZaloBot::call('getMe', [], $this->typedToken());

                    $result['ok']
                        ? $this->notify('success', 'Kết nối được bot', 'Bot: '.($result['result']['account_name'] ?? $result['result']['id'] ?? '?'))
                        : $this->notify('danger', 'Không kết nối được', $result['description'] ?? null);
                }),

            Action::make('fetch')
                ->label('Lấy người vừa nhắn bot')
                ->icon(Heroicon::OutlinedUserPlus)
                ->color('gray')
                ->action(function (): void {
                    $result = ZaloBot::call('getUpdates', ['timeout' => '5'], $this->typedToken(), 15);

                    if (! $result['ok']) {
                        $this->notify('danger', 'Không lấy được', $result['description'] ?? null);

                        return;
                    }

                    // getUpdates trả 1 sự kiện (object); phòng trường hợp trả mảng.
                    $updates = $result['result'] ?? null;
                    $updates = is_array($updates) && array_is_list($updates) ? $updates : array_filter([$updates]);
                    $added = [];

                    foreach ($updates as $update) {
                        $chatId = data_get($update, 'message.chat.id');
                        $name = data_get($update, 'message.from.display_name');

                        if (! $chatId) {
                            continue;
                        }

                        $exists = collect($this->data['recipients'] ?? [])->contains(fn ($r) => (string) ($r['chat_id'] ?? '') === (string) $chatId);

                        if (! $exists) {
                            $this->data['recipients'][(string) Str::uuid()] = ['name' => $name, 'chat_id' => (string) $chatId, 'scope' => 'all', 'active' => true];
                            $added[] = $name ?: $chatId;
                        }
                    }

                    $added
                        ? $this->notify('success', 'Đã thêm: '.implode(', ', $added), 'Chọn phạm vi nhận rồi bấm Lưu. Còn người khác thì bấm lấy tiếp.')
                        : $this->notify('warning', 'Không có người mới', 'Nhắn 1 tin cho bot trong Zalo rồi bấm lại. Người đã có trong danh sách sẽ không thêm lại.');
                }),

            Action::make('test')
                ->label('Gửi tin thử')
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->requiresConfirmation()
                ->modalDescription('Gửi 1 tin thử tới mọi người nhận đang bật trong danh sách đã lưu.')
                ->action(function (): void {
                    $targets = collect(ZaloBot::recipients())->where('active', true);

                    if ($targets->isEmpty()) {
                        $this->notify('warning', 'Chưa có người nhận', 'Thêm người nhận và bấm Lưu trước.');

                        return;
                    }

                    $text = '✅ Tin thử từ website '.config('app.name').' ('.now()->format('d/m/Y H:i').'). Có lead mới bạn sẽ nhận tin ở đây.';
                    $errors = [];

                    foreach ($targets as $r) {
                        $result = ZaloBot::send($r['chat_id'], $text);

                        if (! $result['ok']) {
                            $errors[] = ($r['name'] ?: $r['chat_id']).': '.($result['description'] ?? 'lỗi');
                        }
                    }

                    $errors
                        ? $this->notify('danger', 'Có tin gửi lỗi', implode("\n", $errors))
                        : $this->notify('success', 'Đã gửi '.$targets->count().' tin thử');
                }),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $recipients = collect($data['recipients'] ?? [])
            ->map(fn (array $r): array => [
                'name' => filled($r['name'] ?? null) ? trim($r['name']) : null,
                'chat_id' => trim((string) $r['chat_id']),
                'scope' => $r['scope'] ?? 'all',
                'active' => (bool) ($r['active'] ?? true),
            ])
            ->values()
            ->all();

        DB::transaction(function () use ($data, $recipients): void {
            Setting::set(ZaloBot::SETTING_ENABLED, ! empty($data['enabled']) ? '1' : '0');
            Setting::set(ZaloBot::SETTING_RECIPIENTS, $recipients ? json_encode($recipients, JSON_UNESCAPED_UNICODE) : null);

            if (filled($data['token'] ?? null)) {
                ZaloBot::storeToken($data['token']);
            }
        });

        $this->data['token'] = null;

        if (! empty($data['enabled']) && ZaloBot::token() === null) {
            $this->notify('warning', 'Đã lưu, nhưng chưa có token', 'Nhập Bot Token để bắt đầu nhận tin.');

            return;
        }

        $this->notify('success', 'Đã lưu');
    }

    /** Token đang gõ trong form (chưa lưu) hoặc token đã lưu. */
    private function typedToken(): ?string
    {
        $typed = trim((string) ($this->data['token'] ?? ''));

        return $typed !== '' ? $typed : ZaloBot::token();
    }

    private function notify(string $status, string $title, ?string $body = null): void
    {
        Notification::make()->status($status)->title($title)->body($body)->send();
    }
}
