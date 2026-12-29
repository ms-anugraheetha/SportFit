<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, SoftDeletes;

    public const ACTIVE = 'active';

    /** Access switched off by the Owner. */
    public const INACTIVE = 'inactive';

    /** Password links for new staff (config/auth.php): same as a reset link, but it works for days. */
    public const INVITE_BROKER = 'staff_invites';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'phone',
        'avatar',
        'status',
        // 'role' is deliberately not mass-assignable: set it explicitly (seeders, admin code).
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_backup_codes',
        'two_factor_last_step',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'role' => Role::class,
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_backup_codes' => 'array',
            'two_factor_enabled_at' => 'datetime',
        ];
    }

    /**
     * Full name from first_name and last_name.
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn () => trim($this->first_name.' '.$this->last_name));
    }

    /** Sent after registration (framework listener), after an email change, and by "Resend". */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification(app()->getLocale()));
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token, app()->getLocale()));
    }

    public function hasRole(Role ...$roles): bool
    {
        return $this->role !== null && in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status !== self::INACTIVE;
    }

    /** Has connected an authenticator app (second login step for staff, TwoFactorService). */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_enabled_at !== null;
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('status')->orWhere('status', '!=', self::INACTIVE));
    }

    /** New staff who have not chosen a password yet have a longer-lived link. */
    public function passwordBroker(): string
    {
        return $this->role !== null && $this->password === null ? self::INVITE_BROKER : config('auth.defaults.passwords');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}