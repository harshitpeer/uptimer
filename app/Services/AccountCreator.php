<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AccountCreator
{
    public function __construct(private WorkspaceService $workspaces) {}

    /**
     * Create a user with their own workspace, and email alerts ready to go.
     * Without a password, they can only log in with Google until they set one.
     */
    public function create(
        string $name,
        string $email,
        #[\SensitiveParameter] ?string $password = null,
        Role $role = Role::Member,
        ?string $workspaceName = null,
        string $timezone = 'UTC',
        ?string $googleId = null,
    ): User {
        return DB::transaction(function () use ($name, $email, $password, $role, $workspaceName, $timezone, $googleId): User {
            $workspaceName ??= mb_substr(explode(' ', trim($name))[0], 0, 26).'’s workspace';

            $workspace = $this->workspaces->provision($workspaceName, $email, $timezone);

            $user = new User(['name' => $name, 'email' => $email, 'password' => $password, 'timezone' => $timezone]);
            $user->role = $role;
            $user->google_id = $googleId;
            // Google has already checked the address.
            $user->email_verified_at = $googleId === null ? null : now();
            $user->workspace()->associate($workspace);
            $user->save();

            return $user;
        });
    }
}
