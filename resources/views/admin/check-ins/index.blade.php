@extends('layouts.app')

@section('title', 'Check-in Tamu')
@section('heading', 'Check-in Tamu')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Catat kehadiran tamu berdasarkan reservasi yang telah dikonfirmasi.</p>
    <a href="{{ route('admin.reservations.index') }}" class="btn-gold">+ Pilih Reservasi</a>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Check-in" :value="$stats['total']" icon="↘" tone="gold" />
    <x-stat-card label="Check-in Hari Ini" :value="$stats['today']" icon="✓" tone="success" />
    <x-stat-card label="Tamu Unik" :value="$stats['guests']" icon="♙" tone="ink" />
</div>

<x-card title="Filter Pencarian" subtitle="Saring catatan check-in berdasarkan kata kunci atau tanggal">
    <form method="GET" action="{{ route('admin.check-ins.index') }}" class="grid gap-4 md:grid-cols-3">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nomor reservasi, tamu, kamar" :value="$filters['q'] ?? null" />
        <x-input-field label="Dari Tanggal" name="date_from" type="date" :value="$filters['date_from'] ?? null" />
        <x-input-field label="Sampai Tanggal" name="date_to" type="date" :value="$filters['date_to'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-3">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.check-ins.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Check-in" :subtitle="'Menampilkan '.$checkIns->total().' catatan check-in'">
    @if ($checkIns->isEmpty())
        <x-empty-state title="Belum ada check-in" description="Catatan check-in akan tampil setelah tamu tiba dan diproses." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Reservasi</th>
                        <th>Tamu</th>
                        <th>Kamar</th>
                        <th>Waktu Check-in</th>
                        <th>Petugas</th>
                        <th>Bukti</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($checkIns as $checkIn)
                        <tr>
                            <td>{{ $checkIn->reservation?->reservation_number ?? '-' }}</td>
                            <td>{{ $checkIn->guest?->full_name ?? '-' }}</td>
                            <td>{{ $checkIn->room?->room_number ?? '-' }}</td>
                            <td>{{ $checkIn->checked_in_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>{{ $checkIn->actor?->name ?? 'Sistem' }}</td>
                            <td>
                                @if ($checkIn->proof_path)
                                    <a href="{{ route('admin.files.download', ['path' => $checkIn->proof_path]) }}" class="nav-link px-2 py-1 text-xs">Bukti</a>
                                @else
                                    <x-badge tone="neutral" text="Tidak ada" />
                                @endif
                            </td>
                            <td>
                                <a href="{{ route('admin.check-ins.show', $checkIn) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$checkIns" />
</x-card>
@endsection
