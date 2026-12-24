<?php

namespace App\Http\Controllers;

use App\Enums\Range;
use App\Models\Workspace;
use App\Services\Monitoring\Metrics;
use App\Services\Presenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StatusPageController extends Controller
{
    /**
     * Until it is published, only people in the workspace can preview it.
     */
    public function show(Request $request, Workspace $workspace, Presenter $presenter): View
    {
        $isMember = $request->user()?->isInWorkspace($workspace->id) ?? false;

        abort_unless($workspace->status_page_enabled || $isMember, 404);

        $monitors = $workspace->monitors()->where('is_public', true)->where('is_paused', false)->orderBy('name')->get();

        return view('status.show', [
            'workspace' => $workspace,
            'isPreview' => ! $workspace->status_page_enabled,
            'data' => [
                'name' => $workspace->name,
                'timezone' => $workspace->timezone,
                'monitors' => $monitors->map(fn ($monitor): array => collect($presenter->monitor($monitor))
                    ->only(['id', 'name', 'host', 'group', 'status'])->all()),
                'metrics' => app(Metrics::class)->forMonitors($monitors, Range::Quarter),
                'incidents' => $presenter->incidents($workspace, publicOnly: true),
            ],
        ]);
    }
}
