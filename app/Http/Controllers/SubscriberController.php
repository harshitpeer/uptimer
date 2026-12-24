<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmSubscriptionMail;
use App\Models\Subscriber;
use App\Models\Workspace;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SubscriberController extends Controller
{
    /**
     * Answers the same way whether or not the address is already on the list.
     */
    public function store(Request $request, Workspace $workspace): Response
    {
        abort_unless($workspace->status_page_enabled, 404);

        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        $subscriber = $workspace->subscribers()->firstOrCreate(
            ['email' => Str::lower($validated['email'])],
            ['token' => Str::random(48)],
        );

        if ($subscriber->confirmed_at === null) {
            Mail::to($subscriber->email)->queue(new ConfirmSubscriptionMail($subscriber));
        }

        return response()->noContent();
    }

    public function confirm(Subscriber $subscriber): View
    {
        $subscriber->update(['confirmed_at' => $subscriber->confirmed_at ?? now()]);

        return view('status.subscription', ['subscriber' => $subscriber, 'state' => 'confirmed']);
    }

    /**
     * Shows a button instead of unsubscribing, because mail scanners open links.
     */
    public function leave(Subscriber $subscriber): View
    {
        return view('status.subscription', ['subscriber' => $subscriber, 'state' => 'leaving']);
    }

    public function destroy(Subscriber $subscriber): View
    {
        $subscriber->delete();

        return view('status.subscription', ['subscriber' => $subscriber, 'state' => 'left']);
    }
}
