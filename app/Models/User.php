<?php

namespace App\Models;

use App\Mail\AccountValidation;
use App\Notifications\BackstageResetPassword;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    protected static function booted(): void
    {
        static::created(function (self $user): void {
            $user->syncShieldRole();
        });

        static::updated(function (self $user): void {
            if ($user->wasChanged('role')) {
                $user->syncShieldRole();
            }
        });
    }

    protected function syncShieldRole(): void
    {
        $role = Role::findOrCreate($this->role, $this->getDefaultGuardName());
        $this->syncRoles($role);
    }

    public function syncLegacyRoleFromShield(): void
    {
        $role = $this->roles()
            ->where('guard_name', $this->getDefaultGuardName())
            ->sole();

        if ($this->role !== $role->name) {
            $this->forceFill(['role' => $role->name])->save();
        }
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'is_active',
    ];

    protected $attributes = [
        'role' => 'author',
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
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function papers(): HasMany
    {
        return $this->hasMany(Paper::class, 'author_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'reviewer_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(UserEmailMessage::class)->latest('sent_at');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->getAssignedPanel() === $panel->getId();
    }

    public function getAssignedPanel(): ?string
    {
        $roleNames = $this->roles()
            ->where('guard_name', $this->getDefaultGuardName())
            ->pluck('name');

        foreach (['admin', 'reviewer', 'author'] as $roleName) {
            if ($roleNames->contains($roleName)) {
                return match ($roleName) {
                    'admin' => 'admin',
                    'reviewer' => 'reviewer',
                    'author' => 'author',
                };
            }
        }

        if ($roleNames->isNotEmpty()) {
            return 'admin';
        }

        return match ($this->role) {
            'admin' => 'admin',
            'author' => 'author',
            'reviewer' => 'reviewer',
            default => null,
        };
    }

    public function hasVerifiedEmail(): bool
    {
        return ! is_null($this->email_verified_at);
    }

    public function markEmailAsVerified(): bool
    {
        return $this->forceFill([
            'email_verified_at' => now(),
        ])->save();
    }

    public function sendEmailVerificationNotification(): void
    {
        Mail::to($this->email)->send(new AccountValidation($this));
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new BackstageResetPassword($token));
    }

    public function getEmailForVerification(): string
    {
        return $this->email;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isAuthor(): bool
    {
        return $this->role === 'author';
    }

    public function isReviewer(): bool
    {
        return $this->role === 'reviewer';
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }
}
