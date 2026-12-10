<?php

namespace App\Models;

use App\Models\Concerns\HasDrupalUuid;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\MustVerifyEmail as ConfirmsEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use ConfirmsEmail, HasDrupalUuid, HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    public const ROLE_READER = 'reader';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_ADMIN = 'admin';

    /** Ruolo e blocco NON sono assegnabili in massa: si cambiano solo esplicitamente. */
    protected $fillable = [
        'name', 'email', 'password', 'provider', 'provider_id', 'avatar_url', 'preferred_langcode',
    ];

    protected $hidden = ['password', 'remember_token', 'provider_id'];

    protected $attributes = ['role' => self::ROLE_READER, 'blocked' => false, 'preferred_langcode' => 'it'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'blocked' => 'boolean',
        ];
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [self::ROLE_EDITOR, self::ROLE_ADMIN], true);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /** Solo redazione e amministratori entrano nel pannello /admin. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isStaff() && ! $this->blocked && $this->password !== null;
    }
}
