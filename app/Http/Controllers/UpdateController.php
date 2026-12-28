<?php

namespace App\Http\Controllers;

use App\Services\Monitoring\CheckRunner;
use App\Services\Updates\ReleaseFeed;
use App\Services\Updates\UpdateRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class UpdateController extends Controller
{
    public function __construct(private UpdateRequest $updates) {}

    /**
     * How the update is going. The version changes once it is done.
     */
    public function show(): JsonResponse
    {
        return response()->json(['version' => config('uptimer.version'), ...$this->updates->state()]);
    }

    public function store(Request $request): Response
    {
        $update = $this->updates->notice();

        abort_if($update === null, 422, 'You already have the latest version.');
        abort_if($update['instructions'] !== null, 422, (string) $update['instructions']);
        abort_if($this->updates->isUnderway(), 422, 'An update is already under way.');
        abort_unless(CheckRunner::isScheduled(), 422, 'Cron does the updating, but it isn’t running. Make sure it runs “php artisan schedule:run” every minute.');

        if ($update['needs_backup']) {
            $request->validate(['backed_up' => ['accepted']], ['backed_up.accepted' => 'Back up your database first.']);
        }

        $this->updates->make($update['release']);

        return response()->noContent(202);
    }

    /**
     * Ask GitHub now instead of waiting for the daily check.
     */
    public function check(ReleaseFeed $releases): JsonResponse
    {
        abort_unless($releases->isEnabled(), 422, 'Update checks are turned off on this server.');

        try {
            $releases->refresh();
        } catch (ConnectionException|RequestException|RuntimeException) {
            abort(422, 'Couldn’t get the latest version from GitHub. Try again later.');
        }

        return response()->json(['available' => $releases->available()?->version]);
    }
}
