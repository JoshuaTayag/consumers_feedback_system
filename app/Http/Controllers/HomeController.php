<?php

namespace App\Http\Controllers;

use App\Services\Home\DashboardService;
use App\Support\Navigation\MainMenu;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The home page: work waiting for the user, then shortcuts to every module they can open. */
class HomeController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
        $this->middleware('auth');
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->hasRole('Consumer')) {
            return view('consumer.dashboard');
        }

        return view('home', [
            'dashboardCards' => $this->dashboardService->cardsFor($user),
            'menuSections' => MainMenu::sectionsFor($user),
        ]);
    }
}
