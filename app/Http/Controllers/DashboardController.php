<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}

    public function index(): View
    {
        return view('dashboard.index', [
            'metrics' => $this->dashboard->metrics(),
            'charts' => $this->dashboard->charts(),
            'activities' => $this->dashboard->recentActivities(),
        ]);
    }
}
