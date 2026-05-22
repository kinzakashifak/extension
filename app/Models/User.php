<?php

namespace App\Models;

use Spatie\Sluggable\HasSlug;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Sluggable\SlugOptions;
use Illuminate\Notifications\Notifiable;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Notifications\ResetPasswordNotification;
use App\Traits\HasSubscriptions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use App\Traits\HasTrial;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, HasApiTokens, Notifiable, HasSlug, HasTrial, HasSubscriptions;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'email',
        'password',
        'role',
        'email_verified_at',
        'last_login',
        'banned_at',
        'ban_reason',
        'apple_id',
        'google_id',
        'paddle_id',
        'remember_token',
        'app_account_token',
        'trial_started_at',
        'trial_ends_at',
        'trial_used',
        'trial_expired_notification_sent',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'banned_at' => 'datetime',
            'last_login' => 'datetime',
            'trial_started_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'trial_used' => 'boolean',
            'trial_expired_notification_sent' => 'boolean',
        ];
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->slugsShouldBeNoLongerThan(50);
    }

    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function isBanned(): bool
    {
        return !is_null($this->banned_at);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasAnyRole(string ...$roles): bool
    {
        return in_array($this->role, $roles);
    }

    /**
     * Extension access tier returned on login (backward compatible).
     */
    public function extensionAccessType(): string
    {
        if ($this->isAdmin()) {
            return 'admin';
        }

        if (method_exists($this, 'hasActiveSubscription') && $this->hasActiveSubscription()) {
            return 'premium';
        }

        if (method_exists($this, 'onTrial') && $this->onTrial()) {
            return 'trial';
        }

        return 'standard';
    }
}
