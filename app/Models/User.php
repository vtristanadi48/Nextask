<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role_id', 'profile_photo_path', 'last_read_notif_at', 'must_change_credentials'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const MAX_PINNED_TASKS = 3;

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'last_read_notif_at' => 'datetime',
            'must_change_credentials' => 'boolean',
        ];
    }

    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $profilePhotoPath = $this->getAttribute('profile_photo_path');

            if (! \is_string($profilePhotoPath) || $profilePhotoPath === '') {
                return null;
            }

            return asset('storage/'.$profilePhotoPath);
        });
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function guruProfile(): HasOne
    {
        return $this->hasOne(GuruProfile::class);
    }

    public function siswaProfile(): HasOne
    {
        return $this->hasOne(SiswaProfile::class);
    }

    public function pinnedTasks(): BelongsToMany
    {
        return $this->belongsToMany(TugasPelajaran::class, 'tugas_pelajaran_pins', 'user_id', 'tugas_pelajaran_id')
            ->withTimestamps();
    }

    public function bantuanTokens(): HasMany
    {
        return $this->hasMany(BantuanToken::class);
    }

    public function bantuanTokenPesans(): HasMany
    {
        return $this->hasMany(BantuanTokenPesan::class);
    }

    public function hasRole(string $roleName): bool
    {
        return $this->role?->name === $roleName;
    }
}
