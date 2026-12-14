<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Giá trị mặc định (khớp database) khi tạo mới bằng code. */
    protected $attributes = [
        "role" => "sales_vi",
        "is_active" => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /** Tài khoản bị khóa thì không đăng nhập được admin. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /** Ngôn ngữ lead được xem; null = tất cả. */
    public function leadLocale(): ?string
    {
        return $this->role?->leadLocale();
    }

    public function canHandleLeadLocale(string $locale): bool
    {
        return $this->leadLocale() === null || $this->leadLocale() === $locale;
    }

    public function assignedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'assigned_to');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Người xử lý được lead của ngôn ngữ này (admin + sale đúng ngôn ngữ). */
    public function scopeCanHandleLocale(Builder $query, ?string $locale): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->where('role', UserRole::Admin)
            ->when($locale === 'vi', fn (Builder $q) => $q->orWhere('role', UserRole::SalesVi))
            ->when($locale === 'en', fn (Builder $q) => $q->orWhere('role', UserRole::SalesExport)));
    }
}
