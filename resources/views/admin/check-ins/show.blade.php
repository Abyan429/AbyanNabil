@extends('layouts.app')

@section('title', 'Detail Check-in')
@section('heading', 'Detail Check-in')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.check-ins.index') }}" class="btn-secondary">← Kembali</a>
        <span class="text-sm font-semibold text-gold-dark">{{ $checkIn->reservation?->reservation_number ?? '-' }}</span>
        <x-badge tone="success" text="Sudah Check-in" />
    </div>
    <a href="{{ route('admin.reservations.show', $checkIn->reservation) }}" class="btn-primary">Lihat Reservasi</a>
</div>

<x-card title="Detail Check-in" subtitle="Catatan kehadiran tamu dan kamar yang ditempati">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Tamu</dt>
            <dd class="text-sm font-medium text-ink">{{ $checkIn->guest?->full_name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Kamar</dt>
            <dd class="text-sm">{{ $checkIn->room?->room_number ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Waktu Check-in</dt>
            <dd class="text-sm">{{ $checkIn->checked_in_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Petugas</dt>
            <dd class="text-sm">{{ $checkIn->actor?->name ?? 'Sistem' }}</dd>
        </div>
        <div>
            <dt class="label">Bukti</dt>
            <dd class="text-sm">
                @if ($checkIn->proof_path)
                    <a href="{{ route('admin.files.download', ['path' => $checkIn->proof_path]) }}" class="nav-link px-0 py-0 text-xs">Lihat bukti</a>
                @else
                    Tidak ada
                @endif
            </dd>
        </div>
        <div>
            <dt class="label">Dibuat</dt>
            <dd class="text-sm">{{ $checkIn->created_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div class="md:col-span-3">
            <dt class="label">Catatan</dt>
            <dd class="text-sm">{{ $checkIn->notes ?: '-' }}</dd>
        </div>
    </dl>
</x-card>

<x-card class="mt-6" title="Reservasi Terkait" subtitle="Ringkasan reservasi yang menjadi sumber check-in">
    @if ($checkIn->reservation === null)
        <x-empty-state title="Reservasi tidak tersedia" description="Data reservasi untuk check-in ini tidak ditemukan." />
    @else
        <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
            <div>
                <dt class="label">Nomor Reservasi</dt>
                <dd class="text-sm">{{ $checkIn->reservation->reservation_number }}</dd>
            </div>
            <div>
                <dt class="label">Jumlah Malam</dt>
                <dd class="text-sm">{{ $checkIn->reservation->nights }}</dd>
            </div>
            <div>
                <dt class="label">Total Tagihan</dt>
                <dd class="text-sm">Rp {{ number_format((float) $checkIn->reservation->total_amount, 0, ',', '.') }}</dd>
            </div>
        </dl>
    @endif
</x-card>
@endsection
