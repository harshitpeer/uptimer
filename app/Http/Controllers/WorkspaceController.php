<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\WorkspaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WorkspaceController extends Controller
{
    public function __construct(private WorkspaceService $workspaces) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'min:2', 'max:40']]);
        $workspace = $this->workspaces->create($request->user(), $validated['name']);

        return response()->json(['id' => $workspace->id, 'name' => $workspace->name], 201);
    }

    public function open(Request $request, Workspace $workspace): Response
    {
        $this->workspaces->open($request->user(), $workspace);

        return response()->noContent();
    }

    public function destroy(Request $request, Workspace $workspace): Response
    {
        $this->workspaces->delete($request->user(), $workspace);

        return response()->noContent();
    }
}
