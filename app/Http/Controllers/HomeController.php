<?php

namespace App\Http\Controllers;

use App\Models\Workspace;
use App\Services\Presenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * A custom status domain shows its status page. Everyone else gets the
     * landing page if it is turned on, or goes to the app.
     */
    public function __invoke(Request $request, Presenter $presenter): View|RedirectResponse
    {
        $workspace = Workspace::query()
            ->where('status_domain', $request->getHost())
            ->where('status_page_enabled', true)
            ->first();

        if ($workspace !== null) {
            return app(StatusPageController::class)->show($request, $workspace, $presenter);
        }

        if (config('uptimer.landing_page')) {
            return view('landing');
        }

        return redirect()->route($request->user() ? 'dashboard' : 'login');
    }
}
