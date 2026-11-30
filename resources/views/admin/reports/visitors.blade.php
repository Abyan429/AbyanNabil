@extends('layouts.app')

@section('title', 'Laporan Pengunjung')
@section('heading', 'Laporan Pengunjung')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Ringkasan kunjungan, status, dan hasil filter untuk keperluan pelaporan.</p>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.reports.guests') }}" class="btn-secondary">Laporan Tamu</a>
        <a href="{{ route('admin.reports.export', ['type' => 'reservations', 'format' => 'xlsx']) }}" class="btn-secondary">Ekspor Reservasi</a>
        <a href="{{ route('admin.reports.export', ['type' => 'rooms', 'format' => 'xlsx']) }}" class="btn-secondary">Ekspor Kamar</a>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Kunjungan" :value="$metrics['total']" icon="◉" tone="gold" />
    <x-stat-card label="Berada di Hotel" :value="$metrics['checked_in']" icon="↘" tone="success" />
    <x-stat-card label="Sudah Check-out" :value="$metrics['checked_out']" icon="↗" tone="ink" />
    <x-stat-card label="Dibatalkan" :value="$metrics['cancelled']" icon="×" tone="danger" />
</div>

<x-card class="mt-6" title="Filter Laporan" subtitle="Sempitkan data berdasarkan kata kunci, status, dan rentang tanggal">
    <form method="GET" action="{{ route('admin.reports.visitors') }}" class="grid gap-4 md:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nomor, nama, telepon" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected(($filters['status'] ?? null) === $status['value'])>{{ $status['label'] }}</option>
                @endforeach
            </select>
        </div>
        <x-input-field label="Dari Tanggal" name="date_from" type="date" :value="$filters['date_from'] ?? null" />
        <x-input-field label="Sampai Tanggal" name="date_to" type="date" :value="$filters['date_to'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.reports.visitors') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Hasil Laporan" :subtitle="'Menampilkan '.$visitors->total().' kunjungan'">
    @if ($visitors->isEmpty())
        <x-empty-state title="Tidak ada data pengunjung" description="Ubah filter laporan untuk melihat kunjungan yang tersedia." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Pengunjung</th>
                        <th>Keperluan</th>
                        <th>Host</th>
                        <th>Jadwal</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($visitors as $visitor)
                        @php($tone = match ($visitor->status?->value) { 'pending' => 'warning', 'checked_in' => 'success', 'checked_out' => 'neutral', 'cancelled' => 'danger', default => 'neutral' })
                        <tr>
                            <td>
                                <a href="{{ route('admin.visitors.show', $visitor) }}" class="font-semibold text-gold-dark hover:underline">{{ $visitor->visit_number }}</a>
                                <p class="text-xs text-slate-400">{{ $visitor->company ?: 'Perorangan' }}</p>
                            </td>
                            <td>
                                <p class="font-medium text-ink">{{ $visitor->full_name }}</p>
                                <p class="text-xs text-slate-400">{{ $visitor->phone }}</p>
                            </td>
                            <td>{{ $visitor->purpose?->name ?? '-' }}</td>
                            <td>{{ $visitor->host_name }}</td>
                            <td>{{ $visitor->scheduled_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $visitor->checked_in_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $visitor->checked_out_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td><x-badge :tone="$tone" :text="$visitor->status?->label() ?? '-'" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$visitors" />
</x-card>

<x-card class="mt-6" title="Ekspor Laporan" subtitle="Filter di atas akan ikut diekspor ke dalam berkas">
    <div class="mb-4">
        <x-alert type="info" message="Format tersedia: XLSX, CSV, dan PDF. Nama berkas dibuat otomatis dengan tanggal hari ini." />
    </div>
    <form method="GET" action="{{ route('admin.reports.export') }}" class="flex flex-wrap items-end gap-4">
        <input type="hidden" name="type" value="visitors">
        @foreach (['q', 'status', 'date_from', 'date_to'] as $filter)
            @if (filled($filters[$filter] ?? null))
                <input type="hidden" name="{{ $filter }}" value="{{ $filters[$filter] }}">
            @endif
        @endforeach
        <div>
            <label class="label" for="format">Format</label>
            <select id="format" name="format" class="input">
                <option value="xlsx">Excel (.xlsx)</option>
                <option value="csv">CSV (.csv)</option>
                <option value="pdf">PDF (.pdf)</option>
            </select>
        </div>
        <button type="submit" class="btn-gold">Unduh Laporan</button>
    </form>
</x-card>
@endsection
