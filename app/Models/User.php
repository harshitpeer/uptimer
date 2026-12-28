<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'timezone'])]
#[Hidden(['password', 'remember_token', 'api_key', 'api_key_hash'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->api_key_hash === null) {
                $user->assignNewApiKey();
            }
        });

        static::updating(function (User $user): void {
            // Confirming one address says nothing about the next one.
            if ($user->isDirty('email') && ! $user->isDirty('email_verified_at')) {
                $user->email_verified_at = null;
            }
        });

        static::created(function (User $user): void {
            $user->workspaces()->syncWithoutDetaching([$user->workspace_id]);
        });
    }

    /**
     * The workspace they have open.
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * Every workspace they can open.
     *
     * @return BelongsToMany<Workspace, $this>
     */
    public function workspaces(): BelongsToMany
    {
        return $this->belongsToMany(Workspace::class);
    }

    public function isInWorkspace(int $workspaceId): bool
    {
        return $this->workspaces()->whereKey($workspaceId)->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * People who signed up with Google have no password until they set one.
     */
    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    /**
     * Log them out everywhere, except in the session given.
     */
    public function endSessions(?string $except = null): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $this->id)
                ->when($except !== null, fn ($query) => $query->where('id', '!=', $except))
                ->delete();
        }
    }

    public function assignNewApiKey(): string
    {
        $key = 'ut_live_'.Str::lower(Str::random(40));

        $this->api_key = $key;
        $this->api_key_hash = self::hashApiKey($key);

        return $key;
    }

    public static function hashApiKey(string $key): string
    {
        return hash('sha256', $key);
    }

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
            'role' => Role::class,
            'api_key' => 'encrypted',
        ];
    }
}
