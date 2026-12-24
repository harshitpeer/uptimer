<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\IncidentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class IncidentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return IncidentResource::collection(
            $request->user()->workspace->incidents()->with('monitor', 'updates')->latest('started_at')->paginate(50),
        );
    }
}
