<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'timezone'])]
#[Hidden(['password', 'remember_token', 'api_key', 'api_key_hash'])]
class User extends Authenticatable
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
