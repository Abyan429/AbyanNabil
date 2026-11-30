<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'channel' => ['nullable', 'string', 'in:email,whatsapp'],
            'status' => ['nullable', 'string', 'in:queued,sent,failed,skipped'],
            'event' => ['nullable', 'string', 'max:80'],
        ]);

        $notifications = Notification::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('event', 'like', '%'.$search.'%')
                        ->orWhere('subject', 'like', '%'.$search.'%')
                        ->orWhere('body', 'like', '%'.$search.'%')
                        ->orWhere('recipient', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['channel'] ?? null, fn (Builder $query, string $channel): Builder => $query->where('channel', $channel))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['event'] ?? null, fn (Builder $query, string $event): Builder => $query->where('event', $event))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $metrics = [
            'total' => Notification::query()->count(),
            'sent' => Notification::query()->where('status', 'sent')->count(),
            'queued' => Notification::query()->where('status', 'queued')->count(),
            'failed' => Notification::query()->whereIn('status', ['failed', 'skipped'])->count(),
        ];

        $channels = ['email' => 'Email', 'whatsapp' => 'WhatsApp'];
        $statuses = ['queued' => 'Antrean', 'sent' => 'Terkirim', 'failed' => 'Gagal', 'skipped' => 'Dilewati'];

        return view('admin.notifications.index', compact('notifications', 'filters', 'metrics', 'channels', 'statuses'));
    }
}
