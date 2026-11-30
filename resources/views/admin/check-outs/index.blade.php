@extends('layouts.app')

@section('title', 'Check-out Tamu')
@section('heading', 'Check-out Tamu')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Catat kepulangan tamu dan ringkaskan tagihan reservasi.</p>
    <a href="{{ route('admin.check-ins.index') }}" class="btn-secondary">Lihat Check-in</a>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Check-out" :value="$stats['total']" icon="↗" tone="gold" />
    <x-stat-card label="Check-out Hari Ini" :value="$stats['today']" icon="✓" tone="success" />
    <x-stat-card label="Total Tagihan" :value="'Rp '.number_format($stats['amount'], 0, ',', '.')" icon="Rp" tone="ink" />
</div>

<x-card title="Filter Pencarian" subtitle="Saring catatan check-out berdasarkan kata kunci atau tanggal">
    <form method="GET" action="{{ route('admin.check-outs.index') }}" class="grid gap-4 md:grid-cols-3">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nomor reservasi, tamu, kamar" :value="$filters['q'] ?? null" />
        <x-input-field label="Dari Tanggal" name="date_from" type="date" :value="$filters['date_from'] ?? null" />
        <x-input-field label="Sampai Tanggal" name="date_to" type="date" :value="$filters['date_to'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-3">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.check-outs.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Check-out" :subtitle="'Menampilkan '.$checkOuts->total().' catatan check-out'">
    @if ($checkOuts->isEmpty())
        <x-empty-state title="Belum ada check-out" description="Catatan check-out akan tampil setelah tamu pulang dan diproses." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reservasi</th>
                        <th>Tamu</th>
                        <th>Kamar</th>
                        <th>Waktu Check-out</th>
                        <th>Total</th>
                        <th>Petugas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($checkOuts as $checkOut)
                        <tr>
                            <td>{{ $checkOut->reservation?->reservation_number ?? '-' }}</td>
                            <td>{{ $checkOut->guest?->full_name ?? '-' }}</td>
                            <td>{{ $checkOut->room?->room_number ?? '-' }}</td>
                            <td>{{ $checkOut->checked_out_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>Rp {{ number_format((float) $checkOut->total_amount, 0, ',', '.') }}</td>
                            <td>{{ $checkOut->actor?->name ?? 'Sistem' }}</td>
                            <td>
                                <a href="{{ route('admin.check-outs.show', $checkOut) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$checkOuts" />
</x-card>
@endsection
