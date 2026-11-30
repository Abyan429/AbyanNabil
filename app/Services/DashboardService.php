<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Models\ActivityLog;
use App\Models\CheckIn;
use App\Models\CheckOut;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Visitor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /** @return array<string, mixed> */
    public function metrics(): array
    {
        return [
            'visitorsToday' => Visitor::today()->count(),
            'visitorsActive' => Visitor::active()->count(),
            'guestsStaying' => (int) Reservation::where('status', ReservationStatus::CheckedIn->value)->sum('guest_count'),
            'roomsAvailable' => Room::where('status', RoomStatus::Available->value)->count(),
            'roomsOccupied' => Room::where('status', RoomStatus::Occupied->value)->count(),
            'activeReservations' => Reservation::active()->count(),
            'checkInsToday' => CheckIn::whereDate('checked_in_at', today())->count(),
            'checkOutsToday' => CheckOut::whereDate('checked_out_at', today())->count(),
        ];
    }

    /** @return array<string, mixed> */
    public function charts(): array
    {
        return [
            'dailyVisitors' => $this->dailyVisitors(),
            'roomOccupancy' => $this->roomOccupancy(),
            'monthlyReservations' => $this->monthlyReservations(),
            'visitorVsGuest' => $this->visitorVsGuest(),
            'roomTypes' => $this->roomTypes(),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function recentActivities(): Collection
    {
        return ActivityLog::with('actor')
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (ActivityLog $log): array => [
                'description' => $log->description,
                'action' => $log->action,
                'actor' => $log->actor?->name ?? 'Sistem',
                'created_at' => $log->created_at,
            ]);
    }

    /** @return array{labels: array<int, string>, data: array<int, int>} */
    private function dailyVisitors(): array
    {
        $rows = Visitor::query()
            ->whereDate('scheduled_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(scheduled_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(scheduled_at)')
            ->pluck('total', 'day');

        return $this->fillDays(7, $rows);
    }

    /** @return array{labels: array<int, string>, data: array<int, int>} */
    private function visitorVsGuest(): array
    {
        $visitors = Visitor::query()
            ->whereDate('scheduled_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(scheduled_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(scheduled_at)')
            ->pluck('total', 'day');

        $guests = CheckIn::query()
            ->whereDate('checked_in_at', '>=', today()->subDays(6))
            ->selectRaw('DATE(checked_in_at) as day, COUNT(*) as total')
            ->groupByRaw('DATE(checked_in_at)')
            ->pluck('total', 'day');

        $visitorSeries = $this->fillDays(7, $visitors);
        $guestSeries = $this->fillDays(7, $guests);

        return [
            'labels' => $visitorSeries['labels'],
            'visitors' => $visitorSeries['data'],
            'guests' => $guestSeries['data'],
        ];
    }

    /**
     * @param  Collection<string, mixed>  $rows
     * @return array{labels: array<int, string>, data: array<int, int>}
     */
    private function fillDays(int $days, Collection $rows): array
    {
        $labels = [];
        $data = [];

        for ($day = $days - 1; $day >= 0; $day--) {
            $date = today()->subDays($day)->toDateString();
            $labels[] = today()->subDays($day)->format('d M');
            $data[] = (int) ($rows->get($date) ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** @return array{labels: array<int, string>, data: array<int, int>} */
    private function monthlyReservations(): array
    {
        $rows = Reservation::query()
            ->where('created_at', '>=', now()->subMonths(5)->startOfMonth())
            ->get(['created_at'])
            ->pluck('created_at')
            ->countBy(fn ($createdAt): string => $createdAt->format('Y-m'));

        $labels = [];
        $data = [];

        for ($month = 5; $month >= 0; $month--) {
            $date = now()->subMonths($month);
            $key = $date->format('Y-m');
            $labels[] = $date->format('M Y');
            $data[] = (int) ($rows->get($key) ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** @return array{labels: array<int, string>, data: array<int, int>} */
    private function roomOccupancy(): array
    {
        $rows = Room::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $labels = [];
        $data = [];

        foreach (RoomStatus::cases() as $status) {
            $labels[] = $status->label();
            $data[] = (int) ($rows->get($status->value) ?? 0);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** @return array{labels: array<int, string>, data: array<int, int>} */
    private function roomTypes(): array
    {
        $rows = RoomType::query()
            ->leftJoin('rooms', function ($join): void {
                $join->on('rooms.room_type_id', '=', 'room_types.id')
                    ->whereNull('rooms.deleted_at');
            })
            ->select('room_types.name', DB::raw('COUNT(rooms.id) as total'))
            ->groupBy('room_types.id', 'room_types.name')
            ->pluck('total', 'name');

        return [
            'labels' => $rows->keys()->all(),
            'data' => $rows->values()->map(fn ($value) => (int) $value)->all(),
        ];
    }
}
