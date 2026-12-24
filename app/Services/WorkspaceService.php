<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WorkspaceService
{
    public function __construct(private InstanceSettings $settings) {}

    /**
     * A new workspace with email alerts ready to go, and nobody in it yet.
     */
    public function provision(string $name, string $email, string $timezone): Workspace
    {
        $workspace = Workspace::create([
            'name' => $name,
            'slug' => Workspace::uniqueSlug($name),
            'timezone' => $timezone,
        ]);

        $workspace->integrations()->create([
            'type' => 'email',
            'config' => ['recipients' => $email],
        ]);

        return $workspace;
    }

    /**
     * Give someone another workspace and open it.
     */
    public function create(User $user, string $name): Workspace
    {
        return DB::transaction(function () use ($user, $name): Workspace {
            // Lock the user so two requests at once can't both take the last place.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $limit = $this->settings->workspaceLimit();

            if ($user->workspaces()->count() >= $limit) {
                throw ValidationException::withMessages([
                    'name' => "You’ve reached the limit of {$limit} ".str('workspace')->plural($limit).'. Ask the admin of this server for more.',
                ]);
            }

            $workspace = $this->provision($name, $user->email, $user->timezone ?? $user->workspace->timezone);
            $user->workspaces()->attach($workspace);
            $this->open($user, $workspace);

            return $workspace;
        });
    }

    public function open(User $user, Workspace $workspace): void
    {
        $user->workspace()->associate($workspace);
        $user->save();
    }

    /**
     * Deleting a workspace also deletes whoever still has it open, so everyone
     * has to be out of it first.
     */
    public function delete(User $user, Workspace $workspace): void
    {
        DB::transaction(function () use ($user, $workspace): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $next = $user->workspaces()->whereKeyNot($workspace->id)->orderBy('workspaces.id')->first();

            if ($next === null) {
                throw ValidationException::withMessages(['workspace' => 'This is your only workspace. Create another one first.']);
            }

            if ($workspace->users()->whereKeyNot($user->id)->exists()) {
                throw ValidationException::withMessages(['workspace' => 'Other people still use this workspace.']);
            }

            if ($user->workspace_id === $workspace->id) {
                $this->open($user, $next);
            }

            $workspace->delete();
        });
    }
}
