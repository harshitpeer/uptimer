<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Works out which workspace a request is about. Browser tabs and API clients
 * name it in the X-Workspace header, so switching workspace in one tab never
 * changes what another tab, or a script, is working on.
 */
class UseWorkspace
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $id = $request->header('X-Workspace');

        if ($id !== null) {
            $workspace = $user->workspaces()->whereKey($id)->first();
            abort_if($workspace === null, 422, 'That workspace doesn’t exist, or you’re not in it.');
            $user->setRelation('workspace', $workspace);
        } elseif ($request->is('api/*')) {
            $user->setRelation('workspace', $user->workspaces()->orderBy('workspaces.id')->first());
        }

        return $next($request);
    }
}
