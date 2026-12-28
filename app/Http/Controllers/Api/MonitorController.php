<?php

namespace App\Http\Controllers\Api;

use App\Enums\Range;
use App\Http\Controllers\Controller;
use App\Http\Requests\MonitorRequest;
use App\Http\Resources\CheckResource;
use App\Http\Resources\MonitorResource;
use App\Models\Monitor;
use App\Services\Monitoring\Metrics;
use App\Services\MonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class MonitorController extends Controller
{
    public function __construct(private MonitorService $monitors) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return MonitorResource::collection($request->user()->workspace->monitors()->orderBy('name')->paginate(100));
    }

    public function store(MonitorRequest $request): JsonResponse
    {
        $monitor = $this->monitors->create($request->user()->workspace, $request->attributesToSave());

        return MonitorResource::make($monitor)->response()->setStatusCode(201);
    }

    public function show(Monitor $monitor): MonitorResource
    {
        return MonitorResource::make($monitor);
    }

    public function update(MonitorRequest $request, Monitor $monitor): MonitorResource
    {
        return MonitorResource::make($this->monitors->update($monitor, $request->attributesToSave()));
    }

    public function destroy(Monitor $monitor): Response
    {
        $monitor->delete();

        return response()->noContent();
    }

    public function pause(Request $request, Monitor $monitor): MonitorResource
    {
        $request->validate(['until' => ['nullable', 'date', 'after:now', 'before:+1 year']]);

        return MonitorResource::make($this->monitors->setPaused($monitor, true, $request->date('until')));
    }

    public function resume(Monitor $monitor): MonitorResource
    {
        return MonitorResource::make($this->monitors->setPaused($monitor, false));
    }

    public function checks(Monitor $monitor): AnonymousResourceCollection
    {
        return CheckResource::collection($monitor->checks()->latest('checked_at')->latest('id')->cursorPaginate(100));
    }

    public function metrics(Request $request, Monitor $monitor, Metrics $metrics): JsonResponse
    {
        $request->validate(['range' => ['sometimes', Rule::enum(Range::class)]]);

        $range = $request->enum('range', Range::class) ?? Range::Day;
        $profile = $metrics->responseProfile($monitor, $range);
        $summary = $metrics->forMonitors(collect([$monitor]), $range)['monitors'][$monitor->public_id];

        return response()->json(['data' => [
            'range' => $range->value,
            'uptime_percent' => $summary['uptime'],
            'average_ms' => $summary['avgMs'],
            'p50_ms' => $profile['p50'],
            'p95_ms' => $profile['p95'],
            'p99_ms' => $profile['p99'],
            'peak_ms' => $profile['peak'],
        ]]);
    }
}
