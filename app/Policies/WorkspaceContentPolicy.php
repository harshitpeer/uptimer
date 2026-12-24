<?php

namespace App\Policies;

use App\Models\Incident;
use App\Models\Monitor;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Access\Response;

/**
 * People only ever see what belongs to a workspace they are in. Anything
 * else looks as if it doesn't exist.
 */
class WorkspaceContentPolicy
{
    public function access(User $user, Workspace|Monitor|Incident $content): Response
    {
        $workspaceId = match (true) {
            $content instanceof Workspace => $content->id,
            $content instanceof Incident => $content->monitor->workspace_id,
            default => $content->workspace_id,
        };

        return $user->isInWorkspace($workspaceId) ? Response::allow() : Response::denyAsNotFound();
    }
}
