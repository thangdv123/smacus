<?php

namespace App\Models;

use App\Enums\LeadStatus;
use App\Enums\LeadType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lead từ các form public (báo giá, đại lý, RFQ, xin mẫu, OEM) hoặc nhân viên nhập tay.
 * Không gửi email — thông báo trong admin (badge + chuông Filament) + Zalo Bot (App\Services\ZaloBot).
 */
class Lead extends Model
{
    /** Tắt thông báo chuông (dùng cho seeder dữ liệu mẫu). */
    public static bool $muteNotifications = false;

    protected $fillable = [
        'locale', 'type', 'status', 'assigned_to', 'notes',
        'name', 'company', 'company_website', 'phone', 'email', 'country', 'province_state',
        'product_id', 'product_interest', 'quantity', 'destination_port', 'incoterm', 'message', 'consent',
        'source_url', 'referrer', 'utm_source', 'utm_medium', 'utm_campaign', 'gclid', 'ip', 'user_agent',
        'quoted_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeadType::class,
            'status' => LeadStatus::class,
            'consent' => 'boolean',
            'quoted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Chuyển sang "Đã gửi báo giá" thì ghi thời điểm (lần đầu).
        static::saving(function (Lead $lead): void {
            if ($lead->status === LeadStatus::Quoted && $lead->quoted_at === null) {
                $lead->quoted_at = now();
            }
        });

        // Xóa lead thì xóa luôn file đính kèm trên đĩa.
        static::deleting(fn (Lead $lead) => $lead->attachments()->get()->each->delete());

        static::created(function (Lead $lead): void {
            if (! self::$muteNotifications) {
                $lead->notifyAdmins();

                // Báo qua Zalo Bot sau khi đã trả trang cho khách (khách không phải chờ Zalo),
                // lúc đó file đính kèm cũng đã lưu xong.
                $id = $lead->id;
                app()->terminating(function () use ($id): void {
                    if ($fresh = Lead::find($id)) {
                        \App\Services\ZaloBot::notifyLead($fresh);
                    }
                });
            }
        });
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LeadAttachment::class);
    }

    public function markQuoted(): void
    {
        $this->status = LeadStatus::Quoted;
        $this->save();
    }

    /** Lead người dùng này được xem (sales_vi: vi, sales_export: en, admin: tất cả). */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $locale = $user->leadLocale();

        return $locale === null ? $query : $query->where('locale', $locale);
    }

    /** Số lead mới mà người dùng (mặc định: người đang đăng nhập) được xem. */
    public static function newCount(?User $user = null): int
    {
        return static::query()->visibleTo($user ?? auth()->user())->where('status', LeadStatus::New)->count();
    }

    /**
     * Thông báo chuông Filament: admin + sale đúng ngôn ngữ của lead (tài khoản đang hoạt động).
     */
    public function notifyAdmins(): void
    {
        $users = User::query()->active()->canHandleLocale($this->locale)->get();

        if ($users->isEmpty()) {
            return;
        }

        $notification = \Filament\Notifications\Notification::make()
            ->title('Lead mới: '.$this->type->getLabel())
            ->body($this->name.($this->phone ? ' · '.$this->phone : '').' · '.strtoupper($this->locale))
            ->icon('heroicon-o-inbox-arrow-down')
            ->iconColor('warning')
            ->actions([
                \Filament\Actions\Action::make('view')
                    ->label('Xem lead')
                    ->url(\App\Filament\Resources\Leads\LeadResource::getUrl('edit', ['record' => $this], panel: 'admin'))
                    ->markAsRead(),
            ]);

        // Ghi ngay (notifyNow), không qua hàng đợi: chuông hiện lead mới mà không cần queue worker.
        foreach ($users as $user) {
            $user->notifyNow($notification->toDatabase());
        }
    }
}
