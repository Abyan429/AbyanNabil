@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Ringkasan Operasional')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Pantau kondisi hotel secara real-time.</p>
    </div>
    <div class="flex items-center gap-2 text-xs text-slate-400">
        <span class="h-2 w-2 animate-pulse rounded-full bg-success"></span>
        Data diperbarui otomatis setiap 30 detik
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Pengunjung Hari Ini" :value="$metrics['visitorsToday']" icon="◉" tone="gold" hint="Pendaftaran baru hari ini" />
    <x-stat-card label="Sedang di Hotel" :value="$metrics['visitorsActive']" icon="◎" tone="success" hint="Pengunjung belum check-out" />
    <x-stat-card label="Tamu Menginap" :value="$metrics['guestsStaying']" icon="♙" tone="ink" hint="Tamu aktif dari reservasi" />
    <x-stat-card label="Reservasi Aktif" :value="$metrics['activeReservations']" icon="▦" tone="muted" hint="Belum selesai / dibatalkan" />
    <x-stat-card label="Kamar Tersedia" :value="$metrics['roomsAvailable']" icon="⌂" tone="success" hint="Siap dipesan" />
    <x-stat-card label="Kamar Terisi" :value="$metrics['roomsOccupied']" icon="▤" tone="warning" hint="Sedang digunakan tamu" />
    <x-stat-card label="Check-in Hari Ini" :value="$metrics['checkInsToday']" icon="↘" tone="ink" hint="Tamu menginap" />
    <x-stat-card label="Check-out Hari Ini" :value="$metrics['checkOutsToday']" icon="↗" tone="danger" hint="Tamu selesai menginap" />
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <x-card title="Statistik Kunjungan Harian" subtitle="7 hari terakhir" class="xl:col-span-2">
        <div class="h-72"><canvas id="dailyVisitorsChart"></canvas></div>
    </x-card>

    <x-card title="Distribusi Status Kamar" subtitle="Kondisi kamar saat ini">
        <div class="h-72"><canvas id="roomOccupancyChart"></canvas></div>
    </x-card>

    <x-card title="Reservasi Bulanan" subtitle="6 bulan terakhir" class="xl:col-span-2">
        <div class="h-72"><canvas id="monthlyReservationsChart"></canvas></div>
    </x-card>

    <x-card title="Distribusi Tipe Kamar" subtitle="Jumlah kamar per tipe">
        <div class="h-72"><canvas id="roomTypesChart"></canvas></div>
    </x-card>

    <x-card title="Pengunjung vs Tamu Menginap" subtitle="Perbandingan 7 hari terakhir" class="xl:col-span-3">
        <div class="h-72"><canvas id="visitorGuestChart"></canvas></div>
    </x-card>
</div>

<x-card title="Aktivitas Terbaru" subtitle="Perubahan yang baru saja terjadi" class="mt-6">
    @if ($activities->isEmpty())
        <x-empty-state title="Belum ada aktivitas" description="Aktivitas sistem akan tampil di sini." />
    @else
        <div class="divide-y divide-slate-100">
            @foreach ($activities as $activity)
                <div class="flex items-start gap-4 py-3 first:pt-0 last:pb-0">
                    <span class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs text-gold-dark">●</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-ink">{{ $activity['description'] }}</p>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $activity['actor'] }} · {{ $activity['created_at']->diffForHumans() }}</p>
                    </div>
                    <span class="text-xs text-slate-400">{{ $activity['created_at']->format('H:i') }}</span>
                </div>
            @endforeach
        </div>
    @endif
</x-card>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const chartData = {{ Js::from($charts) }};
        const commonOptions = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { labels: { boxWidth: 10, usePointStyle: true, font: { size: 11 } } } },
            scales: { y: { beginAtZero: true, grid: { color: '#e2e8f0' } }, x: { grid: { display: false } } }
        };

        window.createChart(document.getElementById('dailyVisitorsChart'), {
            type: 'line',
            data: {
                labels: chartData.dailyVisitors.labels,
                datasets: [{
                    label: 'Pengunjung',
                    data: chartData.dailyVisitors.data,
                    borderColor: '#c6a56b',
                    backgroundColor: 'rgba(198,165,107,0.15)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3
                }]
            },
            options: commonOptions
        });

        window.createChart(document.getElementById('roomOccupancyChart'), {
            type: 'doughnut',
            data: {
                labels: chartData.roomOccupancy.labels,
                datasets: [{ data: chartData.roomOccupancy.data, backgroundColor: ['#16a34a', '#0ea5e9', '#f59e0b', '#dc2626', '#64748b'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } }
        });

        window.createChart(document.getElementById('monthlyReservationsChart'), {
            type: 'bar',
            data: {
                labels: chartData.monthlyReservations.labels,
                datasets: [{ label: 'Reservasi', data: chartData.monthlyReservations.data, backgroundColor: '#1e293b', borderRadius: 8 }]
            },
            options: commonOptions
        });

        window.createChart(document.getElementById('roomTypesChart'), {
            type: 'doughnut',
            data: {
                labels: chartData.roomTypes.labels.length ? chartData.roomTypes.labels : ['Belum ada kamar'],
                datasets: [{ data: chartData.roomTypes.data.length ? chartData.roomTypes.data : [0], backgroundColor: ['#c6a56b', '#1e293b', '#94a3b8', '#16a34a', '#f59e0b'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } }
        });

        window.createChart(document.getElementById('visitorGuestChart'), {
            type: 'bar',
            data: {
                labels: chartData.visitorVsGuest.labels,
                datasets: [
                    { label: 'Pengunjung', data: chartData.visitorVsGuest.visitors, backgroundColor: '#c6a56b', borderRadius: 6 },
                    { label: 'Tamu Menginap', data: chartData.visitorVsGuest.guests, backgroundColor: '#1e293b', borderRadius: 6 }
                ]
            },
            options: commonOptions
        });

        setTimeout(() => window.location.reload(), 30000);
    });
</script>
@endpush
@endsection
