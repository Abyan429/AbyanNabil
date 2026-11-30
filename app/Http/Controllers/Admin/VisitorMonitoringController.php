<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VisitorStatus;
use App\Http\Controllers\Controller;
use App\Models\Visitor;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;

class VisitorMonitoringController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Visitor::class);

        $stats = [
            'active' => Visitor::query()->active()->count(),
            'today' => Visitor::query()->today()->count(),
            'checkedOut' => Visitor::query()
                ->where('status', VisitorStatus::CheckedOut)
                ->whereDate('checked_out_at', today())
                ->count(),
            'pending' => Visitor::query()
                ->where('status', VisitorStatus::Pending)
                ->count(),
        ];

        $activeVisitors = Visitor::query()
            ->active()
            ->with(['purpose', 'host'])
            ->latest('checked_in_at')
            ->limit(50)
            ->get();

        $recentCheckIns = Visitor::query()
            ->whereNotNull('checked_in_at')
            ->with('purpose')
            ->latest('checked_in_at')
            ->limit(8)
            ->get();

        $recentCheckOuts = Visitor::query()
            ->whereNotNull('checked_out_at')
            ->with('purpose')
            ->latest('checked_out_at')
            ->limit(8)
            ->get();

        return view('admin.monitoring.index', compact('stats', 'activeVisitors', 'recentCheckIns', 'recentCheckOuts'));
    }
}
