<?php

namespace App\Http\Controllers;

use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Groups have no id, and their names may contain slashes, so requests carry
 * the name in the body.
 */
class GroupController extends Controller
{
    public function __construct(private GroupService $groups) {}

    public function update(Request $request): Response
    {
        $validated = $request->validate([
            'group' => ['required', 'string'],
            'name' => ['required', 'string', 'max:40'],
        ], ['name.*' => 'Give the group a name of up to 40 characters.']);

        $this->groups->rename($request->user()->workspace, $validated['group'], $validated['name']);

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $validated = $request->validate([
            'group' => ['required', 'string'],
            'move_to' => ['present', 'nullable', 'string'],
        ]);

        $this->groups->remove($request->user()->workspace, $validated['group'], $validated['move_to']);

        return response()->noContent();
    }
}
