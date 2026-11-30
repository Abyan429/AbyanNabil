@extends('layouts.app')

@section('title', 'Monitoring Pengunjung')
@section('heading', 'Monitoring Pengunjung')

@push('styles')
<meta http-equiv="refresh" content="30">
@endpush

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Pantau pengunjung yang sedang berada di hotel dan aktivitas check-in/check-out terbaru.</p>
    <div class="flex items-center gap-2 text-xs text-slate-400">
        <span class="h-2 w-2 animate-pulse rounded-full bg-success"></span>
        Diperbarui otomatis setiap 30 detik
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Sedang di Hotel" :value="$stats['active']" icon="◎" tone="success" hint="Sudah check-in, belum check-out" />
    <x-stat-card label="Kunjungan Hari Ini" :value="$stats['today']" icon="◉" tone="gold" hint="Data sesuai jadwal hari ini" />
    <x-stat-card label="Check-out Hari Ini" :value="$stats['checkedOut']" icon="↗" tone="ink" hint="Kunjungan yang telah selesai" />
    <x-stat-card label="Menunggu Check-in" :value="$stats['pending']" icon="◷" tone="warning" hint="Pendaftaran belum check-in" />
</div>

<x-card class="mt-6" title="Pengunjung Sedang di Hotel" subtitle="Daftar pengunjung aktif saat ini">
    @if ($activeVisitors->isEmpty())
        <x-empty-state title="Tidak ada pengunjung di hotel" description="Pengunjung yang melakukan check-in akan tampil di sini." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Kunjungan</th>
                        <th>Nama</th>
                        <th>Keperluan</th>
                        <th>Host</th>
                        <th>Check-in</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activeVisitors as $visitor)
                        <tr>
                            <td class="font-semibold text-gold-dark">{{ $visitor->visit_number }}</td>
                            <td>
                                <p class="font-medium text-ink">{{ $visitor->full_name }}</p>
                                <p class="text-xs text-slate-400">{{ $visitor->company ?: 'Perorangan' }}</p>
                            </td>
                            <td>{{ $visitor->purpose?->name ?? '-' }}</td>
                            <td>{{ $visitor->host_name }}</td>
                            <td>
                                <p>{{ $visitor->checked_in_at?->format('H:i') }}</p>
                                <p class="text-xs text-slate-400">{{ $visitor->checked_in_at?->diffForHumans() }}</p>
                            </td>
                            <td><a href="{{ route('admin.visitors.show', $visitor) }}" class="nav-link px-2 py-1 text-xs">Lihat Detail</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-card>

<div class="mt-6 grid gap-6 xl:grid-cols-2">
    <x-card title="Check-in Terbaru" subtitle="Aktivitas check-in terkini">
        @if ($recentCheckIns->isEmpty())
            <x-empty-state title="Belum ada check-in" description="Aktivitas check-in akan tampil di sini." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($recentCheckIns as $visitor)
                    @php($tone = str_replace('badge-', '', $visitor->status->badgeClass()))
                    <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <a href="{{ route('admin.visitors.show', $visitor) }}" class="truncate text-sm font-medium text-ink hover:text-gold-dark">{{ $visitor->full_name }}</a>
                            <p class="text-xs text-slate-400">{{ $visitor->visit_number }} · {{ $visitor->purpose?->name ?? '-' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <x-badge :tone="$tone" :text="$visitor->status->label()" />
                            <span class="text-xs text-slate-400">{{ $visitor->checked_in_at?->format('H:i') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>

    <x-card title="Check-out Terbaru" subtitle="Aktivitas check-out terkini">
        @if ($recentCheckOuts->isEmpty())
            <x-empty-state title="Belum ada check-out" description="Aktivitas check-out akan tampil di sini." />
        @else
            <div class="divide-y divide-slate-100">
                @foreach ($recentCheckOuts as $visitor)
                    @php($tone = str_replace('badge-', '', $visitor->status->badgeClass()))
                    <div class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                        <div class="min-w-0">
                            <a href="{{ route('admin.visitors.show', $visitor) }}" class="truncate text-sm font-medium text-ink hover:text-gold-dark">{{ $visitor->full_name }}</a>
                            <p class="text-xs text-slate-400">{{ $visitor->visit_number }} · {{ $visitor->purpose?->name ?? '-' }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3">
                            <x-badge :tone="$tone" :text="$visitor->status->label()" />
                            <span class="text-xs text-slate-400">{{ $visitor->checked_out_at?->format('H:i') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>
</div>
@endsection
