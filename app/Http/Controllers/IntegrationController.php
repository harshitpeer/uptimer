<?php

namespace App\Http\Controllers;

use App\Jobs\SendAlert;
use App\Models\Integration;
use App\Models\Monitor;
use App\Services\Alerts\AlertDispatcher;
use App\Services\Alerts\IntegrationCatalog;
use App\Services\Presenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class IntegrationController extends Controller
{
    public function __construct(private Presenter $presenter) {}

    public function index(Request $request): View
    {
        $workspace = $request->user()->workspace;

        return view('app.integrations', ['data' => [
            ...$this->presenter->shell($request->user()),
            'integrations' => $this->presenter->integrations($workspace),
            'policy' => $workspace->escalationSteps(),
            'rules' => config('uptimer.rules'),
        ]]);
    }

    public function update(Request $request, string $type): JsonResponse
    {
        $definition = $this->definition($type);
        $workspace = $request->user()->workspace;
        $existing = $workspace->integrations()->firstWhere('type', $type);

        // A secret left blank keeps the one already saved.
        foreach ($definition['fields'] as $key => $field) {
            if (($field['secret'] ?? false) && blank($request->input($key)) && filled($existing?->config[$key] ?? null)) {
                $request->merge([$key => $existing->config[$key]]);
            }
        }

        $config = $request->validate(
            array_map(fn (array $field): array => $field['rules'], $definition['fields']),
            attributes: array_map(fn (array $field): string => mb_strtolower($field['label']), $definition['fields']),
        );

        DB::transaction(function () use ($workspace, $type, $config, $existing): void {
            $workspace->integrations()->updateOrCreate(
                ['type' => $type],
                ['config' => $config, 'failed_at' => null, 'last_error' => null],
            );

            if ($existing === null) {
                // A new channel starts out switched on for every monitor.
                $workspace->monitors->each(fn (Monitor $monitor) => $monitor->update([
                    'channels' => array_values(array_unique([...$monitor->channels, $type])),
                ]));
            }
        });

        return response()->json($this->presenter->integrations($workspace));
    }

    public function destroy(Request $request, string $type): JsonResponse
    {
        $workspace = $request->user()->workspace;

        DB::transaction(function () use ($workspace, $type): void {
            $workspace->integrations()->where('type', $type)->delete();
            $workspace->monitors->each(fn (Monitor $monitor) => $monitor->update([
                'channels' => array_values(array_diff($monitor->channels, [$type])),
            ]));
        });

        return response()->json($this->presenter->integrations($workspace));
    }

    /**
     * Sent straight away rather than queued, so people see at once if it fails.
     */
    public function test(Request $request, string $type, AlertDispatcher $alerts): Response|JsonResponse
    {
        /** @var Integration $integration */
        $integration = $request->user()->workspace->integrations()->where('type', $type)->firstOrFail();

        try {
            SendAlert::dispatchSync($integration, $alerts->testMessage($request->user()->workspace));
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'The test didn’t go through. '.SendAlert::describe($exception)], 422);
        }

        return response()->noContent();
    }

    public function updatePolicy(Request $request): Response
    {
        $validated = $request->validate([
            'steps' => ['present', 'array', 'list', 'max:5'],
            'steps.*.after' => ['required', 'integer', 'between:1,1440'],
            'steps.*.channels' => ['required', 'array', 'list', 'min:1'],
            'steps.*.channels.*' => ['string', Rule::in(array_keys(IntegrationCatalog::all()))],
        ], [
            'steps.*.channels.*' => 'Pick at least one channel for each step.',
            'steps.*.after.*' => 'Each step needs a time between 1 and 1,440 minutes.',
        ]);

        $request->user()->workspace->update([
            'escalation_policy' => collect($validated['steps'])
                ->map(fn (array $step): array => ['after' => (int) $step['after'], 'channels' => array_values(array_unique($step['channels']))])
                ->sortBy('after')->values()->all(),
        ]);

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function definition(string $type): array
    {
        return IntegrationCatalog::all()[$type] ?? abort(404);
    }
}
