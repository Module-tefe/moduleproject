<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SentryUser extends Model
{
    protected $table = 'sentry_users';

    protected $fillable = [
        'email',
        'name',
        'password',
        'avatar',
        'is_active',
        'password_changed_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password_changed_at' => 'datetime',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(SentryProjectMembership::class, 'user_id');
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->where('is_active', true);
    }

    public static function isInternalEmail(string $email): bool
    {
        $clean = strtolower(trim($email));

        return str_ends_with($clean, '.internal') || str_ends_with($clean, '.smk');
    }

    public function scopeInternalAccounts($query)
    {
        return $query->where(function ($q) {
            $q->whereRaw("LOWER(email) LIKE '%.internal'")
              ->orWhereRaw("LOWER(email) LIKE '%.smk'");
        });
    }

    public function scopeTefaAccounts($query)
    {
        return $query->whereRaw("LOWER(email) NOT LIKE '%.internal'")
            ->whereRaw("LOWER(email) NOT LIKE '%.smk'");
    }

    public function isInternal(): bool
    {
        return static::isInternalEmail((string) $this->email);
    }

    public function isTefa(): bool
    {
        return ! $this->isInternal();
    }

    public function tierLabel(): string
    {
        $clean = strtolower(trim((string) $this->email));
        if (str_ends_with($clean, '.smk')) {
            return 'Guru (.smk)';
        }

        return $this->isInternal() ? 'Mentor (.internal)' : 'Developer (.tefa)';
    }

    public function displayName(): string
    {
        $name = trim((string) $this->name);
        if ($name !== '') {
            return $name;
        }

        return (string) Str::before((string) $this->email, '@');
    }

    /**
     * Mendukung password hash (Bcrypt/Argon2) maupun teks biasa yang diinput langsung di Supabase Table Editor.
     * Jika teks biasa cocok saat login pertama, otomatis di-hash aman ke database.
     */
    public function verifyAndUpgradePassword(string $plain): bool
    {
        $stored = (string) $this->password;
        if ($stored === '') {
            return false;
        }

        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
            return Hash::check($plain, $stored);
        }

        if (hash_equals($stored, $plain)) {
            $this->password = Hash::make($plain);
            $this->save();

            return true;
        }

        return false;
    }
}
