<?php

namespace App\Http\Controllers;

use App\Enums\Range;
use App\Http\Requests\MonitorRequest;
use App\Models\Monitor;
use App\Services\MonitorService;
use App\Services\Presenter;
use App\Services\WorkspaceService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MonitorController extends Controller
{
    public function __construct(private MonitorService $monitors, private Presenter $presenter) {}

    /**
     * Links in alerts can point into a workspace that isn't open, so open it.
     */
    public function show(Request $request, Monitor $monitor, WorkspaceService $workspaces): View
    {
        if ($monitor->workspace_id !== $request->user()->workspace_id) {
            $workspaces->open($request->user(), $monitor->workspace);
        }

        return view('app.monitor', [
            'monitor' => $monitor,
            'data' => $this->presenter->detail($request->user(), $monitor, null),
        ]);
    }

    public function data(Request $request, Monitor $monitor): JsonResponse
    {
        return response()->json($this->presenter->detail($request->user(), $monitor, $request->enum('range', Range::class)));
    }

    public function store(MonitorRequest $request): JsonResponse
    {
        $monitor = $this->monitors->create($request->user()->workspace, $request->attributesToSave());

        return response()->json($this->presenter->monitor($monitor), 201);
    }

    public function update(MonitorRequest $request, Monitor $monitor): JsonResponse
    {
        return response()->json($this->presenter->monitor($this->monitors->update($monitor, $request->attributesToSave())));
    }

    public function pause(Request $request, Monitor $monitor): JsonResponse
    {
        $validated = $request->validate(['paused' => ['required', 'boolean']]);

        return response()->json($this->presenter->monitor($this->monitors->setPaused($monitor, (bool) $validated['paused'])));
    }

    public function destroy(Monitor $monitor): Response
    {
        $monitor->delete();

        return response()->noContent();
    }
}
