@extends('layouts.app')

@section('title', 'Portal Tamu')
@section('heading', 'Ringkasan Saya')

@section('content')
@php
    $displayName = $guest?->full_name ?? auth()->user()?->name ?? 'Tamu';
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Selamat datang, {{ $displayName }}. Pantau reservasi dan status menginap Anda di sini.</p>
    </div>
    <a href="{{ route('portal.reservations') }}" class="btn-gold">Lihat Reservasi Saya</a>
</div>

@if ($guest === null)
    <div class="mb-5">
        <x-alert type="info" message="Profil tamu Anda belum terhubung ke akun ini. Hubungi resepsionis jika Anda memiliki reservasi." />
    </div>
@endif

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Reservasi" :value="$stats['total']" icon="▦" tone="ink" hint="Seluruh reservasi Anda" />
    <x-stat-card label="Reservasi Aktif" :value="$stats['active']" icon="◷" tone="warning" hint="Belum selesai atau dibatalkan" />
    <x-stat-card label="Sedang Menginap" :value="$stats['checkedIn']" icon="◎" tone="success" hint="Sudah melakukan check-in" />
    <x-stat-card label="Selesai" :value="$stats['completed']" icon="✓" tone="muted" hint="Sudah melakukan check-out" />
</div>

<x-card title="Reservasi Aktif Terbaru" subtitle="Reservasi yang masih berjalan" class="mt-6">
    @if ($activeReservations->isEmpty())
        <x-empty-state title="Belum ada reservasi aktif" description="Reservasi yang sedang berjalan akan tampil di sini.">
            <a href="{{ route('portal.reservations') }}" class="btn-secondary mt-4">Lihat Semua Reservasi</a>
        </x-empty-state>
    @else
        <div class="divide-y divide-slate-100">
            @foreach ($activeReservations as $reservation)
                @php
                    $statusTone = str_replace('badge-', '', $reservation->status->badgeClass());
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-4 py-3 first:pt-0 last:pb-0">
                    <div class="min-w-0">
                        <p class="font-semibold text-ink">{{ $reservation->reservation_number }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Kamar {{ $reservation->room?->room_number ?? '-' }} ·
                            {{ $reservation->check_in_date?->format('d M Y') }} — {{ $reservation->check_out_date?->format('d M Y') }}
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <x-badge :tone="$statusTone" :text="$reservation->status->label()" />
                        <a href="{{ route('portal.reservations.show', $reservation) }}" class="btn-secondary px-3">Detail</a>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-4 border-t border-slate-100 pt-4">
            <a href="{{ route('portal.reservations') }}" class="text-sm font-medium text-gold-dark hover:underline">Lihat semua reservasi →</a>
        </div>
    @endif
</x-card>
@endsection
