<?php

namespace App\Http\Controllers;

use App\Enums\Range;
use App\Services\Presenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private Presenter $presenter) {}

    public function show(Request $request): View
    {
        return view('app.dashboard', ['data' => $this->presenter->overview($request->user(), null)]);
    }

    public function data(Request $request): JsonResponse
    {
        return response()->json($this->presenter->overview($request->user(), $request->enum('range', Range::class)));
    }

    public function shell(Request $request): JsonResponse
    {
        return response()->json($this->presenter->shell($request->user()));
    }
}
