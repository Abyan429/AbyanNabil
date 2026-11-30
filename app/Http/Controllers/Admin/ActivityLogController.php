<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
            'q' => ['nullable', 'string', 'max:150'],
            'actor' => ['nullable', 'integer', 'exists:users,id'],
            'date' => ['nullable', 'date'],
        ]);

        $logs = ActivityLog::query()
            ->with('actor')
            ->when($filters['action'] ?? null, fn (Builder $query, string $action): Builder => $query->where('action', $action))
            ->when($filters['actor'] ?? null, fn (Builder $query, string|int $actor): Builder => $query->where('actor_id', $actor))
            ->when($filters['date'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', $date))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('description', 'like', '%'.$search.'%')
                        ->orWhere('subject_type', 'like', '%'.$search.'%')
                        ->orWhere('ip', 'like', '%'.$search.'%')
                        ->orWhere('user_agent', 'like', '%'.$search.'%');
                });
            })
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $actions = ActivityLog::query()->distinct()->orderBy('action')->pluck('action');
        $actors = User::query()->orderBy('name')->get(['id', 'name']);

        $metrics = [
            'total' => ActivityLog::query()->count(),
            'today' => ActivityLog::query()->whereDate('created_at', today())->count(),
            'actors' => ActivityLog::query()->distinct('actor_id')->count('actor_id'),
        ];

        return view('admin.activity-logs.index', compact('logs', 'filters', 'actions', 'actors', 'metrics'));
    }
}
