<?php

namespace App\Http\Controllers;

use App\Enums\UpdateStatus;
use App\Http\Requests\IncidentUpdateRequest;
use App\Models\Incident;
use App\Services\Monitoring\IncidentManager;
use App\Services\Presenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class IncidentController extends Controller
{
    public function __construct(private IncidentManager $incidents) {}

    public function index(Request $request, Presenter $presenter): View
    {
        return view('app.incidents', ['data' => $presenter->shell($request->user())]);
    }

    public function acknowledge(Request $request, Incident $incident): Response
    {
        $this->incidents->acknowledge($incident, $request->user());

        return response()->noContent();
    }

    public function storeUpdate(IncidentUpdateRequest $request, Incident $incident): Response
    {
        $status = $request->enum('status', UpdateStatus::class);

        if ($status === UpdateStatus::Resolved && $incident->recovered_at === null) {
            throw ValidationException::withMessages([
                'status' => 'Checks are still failing. Uptimer resolves this on its own once they pass.',
            ]);
        }

        $this->incidents->postUpdate(
            $incident,
            $status,
            $request->validated('body'),
            $request->user(),
        );

        return response()->noContent();
    }
}
