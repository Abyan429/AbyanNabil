@extends('layouts.app')

@section('title', 'Laporan Tamu')
@section('heading', 'Laporan Tamu')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Ringkasan tamu menginap berdasarkan reservasi, kamar, dan statusnya.</p>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.reports.visitors') }}" class="btn-secondary">Laporan Pengunjung</a>
        <a href="{{ route('admin.reports.export', ['type' => 'guests', 'format' => 'xlsx']) }}" class="btn-secondary">Ekspor Tamu</a>
        <a href="{{ route('admin.reports.export', ['type' => 'rooms', 'format' => 'xlsx']) }}" class="btn-secondary">Ekspor Kamar</a>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Reservasi" :value="$metrics['total']" icon="▦" tone="gold" />
    <x-stat-card label="Check-in" :value="$metrics['checked_in']" icon="↘" tone="success" />
    <x-stat-card label="Check-out" :value="$metrics['checked_out']" icon="↗" tone="ink" />
    <x-stat-card label="Total Nilai" :value="'Rp '.number_format($metrics['revenue'], 0, ',', '.')" icon="Rp" tone="warning" hint="Akumulasi total reservasi sesuai filter" />
</div>

<x-card class="mt-6" title="Filter Laporan" subtitle="Sempitkan data berdasarkan kata kunci, status, dan rentang tanggal check-in">
    <form method="GET" action="{{ route('admin.reports.guests') }}" class="grid gap-4 md:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nomor, tamu, kamar" :value="$filters['q'] ?? null" />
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
            <a href="{{ route('admin.reports.guests') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Hasil Laporan" :subtitle="'Menampilkan '.$reservations->total().' reservasi'">
    @if ($reservations->isEmpty())
        <x-empty-state title="Tidak ada data tamu" description="Ubah filter laporan untuk melihat reservasi tamu yang tersedia." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Reservasi</th>
                        <th>Tamu</th>
                        <th>Kamar</th>
                        <th>Check-in</th>
                        <th>Check-out</th>
                        <th>Malam</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $reservation)
                        @php($tone = match ($reservation->status?->value) { 'pending' => 'warning', 'confirmed' => 'info', 'checked_in' => 'success', 'checked_out' => 'neutral', 'cancelled' => 'danger', default => 'neutral' })
                        @php($paymentTone = match ($reservation->payment_status?->value) { 'paid' => 'success', 'partial' => 'info', 'refunded' => 'danger', default => 'warning' })
                        <tr>
                            <td>
                                <a href="{{ route('admin.reservations.show', $reservation) }}" class="font-semibold text-gold-dark hover:underline">{{ $reservation->reservation_number }}</a>
                            </td>
                            <td>
                                <p class="font-medium text-ink">{{ $reservation->guest?->full_name ?? '-' }}</p>
                                <p class="text-xs text-slate-400">{{ $reservation->guest?->phone ?? '-' }}</p>
                            </td>
                            <td>{{ $reservation->room?->room_number ?? '-' }}</td>
                            <td>{{ $reservation->check_in_date?->format('d M Y') ?? '-' }}</td>
                            <td>{{ $reservation->check_out_date?->format('d M Y') ?? '-' }}</td>
                            <td>{{ $reservation->nights }}</td>
                            <td>Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</td>
                            <td><x-badge :tone="$tone" :text="$reservation->status?->label() ?? '-'" /></td>
                            <td><x-badge :tone="$paymentTone" :text="$reservation->payment_status?->label() ?? '-'" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$reservations" />
</x-card>

<x-card class="mt-6" title="Ekspor Laporan" subtitle="Filter di atas akan ikut diekspor ke dalam berkas">
    <div class="mb-4">
        <x-alert type="info" message="Format tersedia: XLSX, CSV, dan PDF. Nama berkas dibuat otomatis dengan tanggal hari ini." />
    </div>
    <form method="GET" action="{{ route('admin.reports.export') }}" class="flex flex-wrap items-end gap-4">
        <input type="hidden" name="type" value="guests">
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
