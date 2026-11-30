@extends('layouts.app')

@section('title', 'Detail Reservasi')
@section('heading', 'Detail Reservasi')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.reservations.index') }}" class="btn-secondary">← Kembali</a>
        <span class="text-sm font-semibold text-gold-dark">{{ $reservation->reservation_number }}</span>
        <x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" />
        <x-badge :tone="str_replace('badge-', '', $reservation->payment_status->badgeClass())" :text="$reservation->payment_status->label()" />
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @can('update', $reservation)
            @if (! in_array($reservation->status->value, ['checked_in', 'checked_out', 'cancelled'], true))
                <a href="{{ route('admin.reservations.edit', $reservation) }}" class="btn-primary">Edit Reservasi</a>
            @endif
        @endcan
        @can('checkIn', $reservation)
            @if (in_array($reservation->status->value, ['pending', 'confirmed'], true) && $reservation->checkIn === null)
                <a href="{{ route('admin.check-ins.create', $reservation) }}" class="btn-gold">Proses Check-in</a>
            @endif
        @endcan
        @can('checkOut', $reservation)
            @if ($reservation->status->value === 'checked_in' && $reservation->checkOut === null)
                <a href="{{ route('admin.check-outs.create', $reservation) }}" class="btn-gold">Proses Check-out</a>
            @endif
        @endcan
        @can('cancel', $reservation)
            @if (in_array($reservation->status->value, ['pending', 'confirmed'], true))
                <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Batalkan Reservasi</button>
                </form>
            @endif
        @endcan
        <x-confirm-modal
            id="delete-reservation-detail"
            title="Hapus Reservasi"
            :message="'Hapus reservasi '.$reservation->reservation_number.'? Data yang dihapus tidak dapat dikembalikan.'"
            trigger="Hapus Reservasi"
        >
            <form method="POST" action="{{ route('admin.reservations.destroy', $reservation) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger">Ya, Hapus</button>
            </form>
        </x-confirm-modal>
    </div>
</div>

@if ($reservation->status->value === 'confirmed' && $reservation->checkIn === null)
    <div class="mb-6"><x-alert type="info" message="Reservasi telah dikonfirmasi. Lanjutkan proses check-in saat tamu tiba." /></div>
@endif

<x-card title="Detail Reservasi" subtitle="Informasi menginap dan tagihan">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Tamu Utama</dt>
            <dd class="text-sm font-medium text-ink">{{ $reservation->guest?->full_name ?? '-' }}</dd>
            <dd class="text-xs text-slate-400">{{ $reservation->guest?->phone ?? '' }}</dd>
        </div>
        <div>
            <dt class="label">Kamar</dt>
            <dd class="text-sm">{{ $reservation->room?->room_number ?? '-' }}</dd>
            <dd class="text-xs text-slate-400">{{ $reservation->room?->type?->name ?? '' }}</dd>
        </div>
        <div>
            <dt class="label">Jumlah Tamu</dt>
            <dd class="text-sm">{{ $reservation->guest_count }} orang</dd>
        </div>
        <div>
            <dt class="label">Check-in Reservasi</dt>
            <dd class="text-sm">{{ $reservation->check_in_date?->format('d M Y') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Check-out Reservasi</dt>
            <dd class="text-sm">{{ $reservation->check_out_date?->format('d M Y') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Jumlah Malam</dt>
            <dd class="text-sm">{{ $reservation->nights }} malam</dd>
        </div>
        <div>
            <dt class="label">Total Tagihan</dt>
            <dd class="text-sm font-semibold text-gold-dark">Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="label">Dibuat Oleh</dt>
            <dd class="text-sm">{{ $reservation->creator?->name ?? 'Sistem' }}</dd>
        </div>
        <div>
            <dt class="label">Status Pembayaran</dt>
            <dd class="text-sm">{{ $reservation->payment_status->label() }}</dd>
        </div>
        <div class="md:col-span-3">
            <dt class="label">Catatan</dt>
            <dd class="text-sm">{{ $reservation->notes ?: '-' }}</dd>
        </div>
    </dl>
</x-card>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <x-card title="Tamu Tambahan" subtitle="Daftar tamu yang terdaftar pada reservasi ini">
        @if ($reservation->additionalGuests->isEmpty())
            <x-empty-state title="Tidak ada tamu tambahan" description="Hanya tamu utama yang terdaftar pada reservasi ini." />
        @else
            <ul class="space-y-2">
                @foreach ($reservation->additionalGuests as $additionalGuest)
                    <li class="flex items-center justify-between gap-3 text-sm">
                        <span>{{ $additionalGuest->guest?->full_name ?? '-' }}</span>
                        @if ($additionalGuest->is_primary)
                            <x-badge tone="info" text="Utama" />
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-card title="Pembayaran" subtitle="Riwayat pembayaran reservasi">
        @if ($reservation->payments->isEmpty())
            <x-empty-state title="Belum ada pembayaran" description="Pembayaran akan tampil setelah dicatat oleh resepsionis." />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Referensi</th>
                            <th>Metode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reservation->payments as $payment)
                            <tr>
                                <td>{{ $payment->reference ?: '-' }}</td>
                                <td>{{ $payment->method ?: '-' }}</td>
                                <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                <td><x-badge :tone="str_replace('badge-', '', $payment->status->badgeClass())" :text="$payment->status->label()" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
    <x-card title="Check-in" subtitle="Catatan kehadiran tamu">
        @if ($reservation->checkIn === null)
            <x-alert type="warning" message="Tamu belum melakukan check-in." />
        @else
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="label">Waktu Check-in</dt>
                    <dd>{{ $reservation->checkIn->checked_in_at?->format('d M Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="label">Petugas</dt>
                    <dd>{{ $reservation->checkIn->actor?->name ?? 'Sistem' }}</dd>
                </div>
                <div>
                    <dt class="label">Catatan</dt>
                    <dd>{{ $reservation->checkIn->notes ?: '-' }}</dd>
                </div>
            </dl>
            <a href="{{ route('admin.check-ins.show', $reservation->checkIn) }}" class="nav-link mt-4 inline-block px-2 py-1 text-xs">Lihat Detail Check-in</a>
        @endif
    </x-card>

    <x-card title="Check-out" subtitle="Catatan kepulangan tamu">
        @if ($reservation->checkOut === null)
            <x-alert type="warning" message="Tamu belum melakukan check-out." />
        @else
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="label">Waktu Check-out</dt>
                    <dd>{{ $reservation->checkOut->checked_out_at?->format('d M Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="label">Petugas</dt>
                    <dd>{{ $reservation->checkOut->actor?->name ?? 'Sistem' }}</dd>
                </div>
                <div>
                    <dt class="label">Total Tagihan</dt>
                    <dd>Rp {{ number_format((float) $reservation->checkOut->total_amount, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="label">Catatan</dt>
                    <dd>{{ $reservation->checkOut->notes ?: '-' }}</dd>
                </div>
            </dl>
            <a href="{{ route('admin.check-outs.show', $reservation->checkOut) }}" class="nav-link mt-4 inline-block px-2 py-1 text-xs">Lihat Detail Check-out</a>
        @endif
    </x-card>
</div>
@endsection
