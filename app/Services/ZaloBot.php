<?php

namespace App\Services;

use App\Filament\Resources\Leads\LeadResource;
use App\Models\Lead;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Báo lead mới qua Zalo Bot (bot.zaloplatforms.com — API giống bot Telegram).
 *
 * Bot chỉ nhắn được cho người đã nhắn bot trước (chat_id lấy bằng getUpdates).
 * Cấu hình ở admin: Hệ thống → Báo lead qua Zalo (App\Filament\Pages\ZaloNotifications).
 * Token lưu mã hóa (APP_KEY) trong settings; đổi APP_KEY thì phải nhập lại token.
 */
class ZaloBot
{
    public const API = 'https://bot-api.zaloplatforms.com/bot';

    public const SETTING_ENABLED = 'zalo_bot_enabled';

    public const SETTING_TOKEN = 'zalo_bot_token';

    public const SETTING_RECIPIENTS = 'zalo_bot_recipients';

    /** Phạm vi nhận của từng người: mọi lead / chỉ lead vi / chỉ lead en. */
    public const SCOPES = [
        'all' => 'Mọi lead',
        'vi' => 'Chỉ lead tiếng Việt',
        'en' => 'Chỉ lead tiếng Anh',
    ];

    public const MAX_LENGTH = 2000;

    public static function token(): ?string
    {
        $stored = Setting::get(self::SETTING_TOKEN);

        if (! $stored) {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            return null; // APP_KEY đã đổi → cần nhập lại token.
        }
    }

    public static function storeToken(?string $token): void
    {
        $token = trim((string) $token);
        Setting::set(self::SETTING_TOKEN, $token === '' ? null : Crypt::encryptString($token));
    }

    public static function enabled(): bool
    {
        return (bool) Setting::get(self::SETTING_ENABLED) && self::token() !== null;
    }

    /**
     * @return list<array{chat_id: string, name: ?string, scope: string, active: bool}>
     */
    public static function recipients(): array
    {
        $rows = json_decode((string) Setting::get(self::SETTING_RECIPIENTS), true);

        return collect(is_array($rows) ? $rows : [])
            ->filter(fn ($row): bool => is_array($row) && filled($row['chat_id'] ?? null))
            ->map(fn (array $row): array => [
                'chat_id' => (string) $row['chat_id'],
                'name' => $row['name'] ?? null,
                'scope' => array_key_exists($row['scope'] ?? '', self::SCOPES) ? $row['scope'] : 'all',
                'active' => (bool) ($row['active'] ?? true),
            ])
            ->values()
            ->all();
    }

    /**
     * Gọi API. Không ném lỗi: luôn trả mảng có `ok` (+ `result` hoặc `description`).
     *
     * @return array{ok: bool, result?: mixed, description?: string}
     */
    public static function call(string $method, array $payload = [], ?string $token = null, int $timeout = 10): array
    {
        $token ??= self::token();

        if (! $token) {
            return ['ok' => false, 'description' => 'Chưa nhập token của bot.'];
        }

        try {
            $response = Http::acceptJson()
                ->timeout($timeout)
                ->post(self::API.$token.'/'.$method, (object) $payload);

            $json = $response->json();

            if (is_array($json) && array_key_exists('ok', $json)) {
                return $json['ok']
                    ? ['ok' => true, 'result' => $json['result'] ?? null]
                    : ['ok' => false, 'description' => (string) ($json['description'] ?? 'Lỗi '.($json['error_code'] ?? $response->status()))];
            }

            return ['ok' => false, 'description' => 'Zalo trả về lỗi HTTP '.$response->status().'.'];
        } catch (Throwable $e) {
            // Không ghi token vào log (token nằm trong URL).
            $message = str_replace($token, '***', $e->getMessage());
            Log::warning("Zalo bot {$method}: {$message}");

            return ['ok' => false, 'description' => 'Không kết nối được Zalo: '.Str::limit($message, 150)];
        }
    }

    public static function send(string $chatId, string $text, ?string $token = null): array
    {
        return self::call('sendMessage', [
            'chat_id' => $chatId,
            'text' => Str::limit($text, self::MAX_LENGTH - 3),
        ], $token);
    }

    /** Gửi lead mới cho những người nhận đúng phạm vi ngôn ngữ. Trả số tin gửi thành công. */
    public static function notifyLead(Lead $lead): int
    {
        if (! self::enabled()) {
            return 0;
        }

        $targets = collect(self::recipients())
            ->filter(fn (array $r): bool => $r['active'] && in_array($r['scope'], ['all', $lead->locale], true));

        if ($targets->isEmpty()) {
            return 0;
        }

        $text = self::leadMessage($lead);
        $sent = 0;

        foreach ($targets as $recipient) {
            $result = self::send($recipient['chat_id'], $text);

            if ($result['ok']) {
                $sent++;
            } else {
                Log::warning("Zalo bot: không gửi được lead #{$lead->id} tới {$recipient['chat_id']}: ".($result['description'] ?? ''));
            }
        }

        return $sent;
    }

    public static function leadMessage(Lead $lead): string
    {
        $lead->loadCount('attachments');

        $lines = [
            '🔔 LEAD MỚI #'.$lead->id.' — '.$lead->type->getLabel().' ('.strtoupper($lead->locale).')',
            '',
            'Họ tên: '.$lead->name,
        ];

        $fields = [
            'SĐT' => $lead->phone,
            'Email' => $lead->email,
            'Công ty' => $lead->company,
            'Website' => $lead->company_website,
            'Quốc gia' => $lead->country,
            'Tỉnh / bang' => $lead->province_state,
            'Sản phẩm' => $lead->product_interest,
            'Số lượng' => $lead->quantity,
            'Cảng đến' => $lead->destination_port,
            'Incoterm' => $lead->incoterm,
        ];

        foreach ($fields as $label => $value) {
            if (filled($value)) {
                $lines[] = $label.': '.$value;
            }
        }

        if (filled($lead->message)) {
            $lines[] = 'Nội dung: '.Str::limit(trim($lead->message), 600);
        }

        if ($lead->attachments_count) {
            $lines[] = 'Đính kèm: '.$lead->attachments_count.' file';
        }

        if (filled($lead->source_url)) {
            $lines[] = 'Gửi từ: '.$lead->source_url;
        }

        $lines[] = '';
        $lines[] = 'Xem lead: '.LeadResource::getUrl('edit', ['record' => $lead], panel: 'admin');

        return implode("\n", $lines);
    }
}
