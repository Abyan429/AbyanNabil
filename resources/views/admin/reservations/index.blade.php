@extends('layouts.app')

@section('title', 'Reservasi')
@section('heading', 'Reservasi')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola reservasi tamu, pembayaran, dan proses check-in/check-out.</p>
    @can('create', \App\Models\Reservation::class)
        <a href="{{ route('admin.reservations.create') }}" class="btn-gold">+ Buat Reservasi</a>
    @endcan
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Reservasi" :value="$stats['total']" icon="▦" tone="gold" />
    <x-stat-card label="Terkonfirmasi" :value="$stats['confirmed']" icon="✓" tone="info" />
    <x-stat-card label="Check-in" :value="$stats['checked_in']" icon="↘" tone="success" />
    <x-stat-card label="Total Nilai Reservasi" :value="'Rp '.number_format($stats['revenue'], 0, ',', '.')" icon="Rp" tone="ink" />
</div>

<x-card title="Filter Pencarian" subtitle="Sempitkan daftar reservasi sesuai kriteria">
    <form method="GET" action="{{ route('admin.reservations.index') }}" class="grid gap-4 md:grid-cols-3 xl:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nomor reservasi, tamu, kamar" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="status">Status Reservasi</label>
            <select id="status" name="status" class="input">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected(($filters['status'] ?? null) === $status['value'])>{{ $status['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="payment_status">Status Pembayaran</label>
            <select id="payment_status" name="payment_status" class="input">
                <option value="">Semua pembayaran</option>
                @foreach ($paymentStatuses as $paymentStatus)
                    <option value="{{ $paymentStatus['value'] }}" @selected(($filters['payment_status'] ?? null) === $paymentStatus['value'])>{{ $paymentStatus['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="hotel_guest_id">Tamu</label>
            <select id="hotel_guest_id" name="hotel_guest_id" class="input">
                <option value="">Semua tamu</option>
                @foreach ($guests as $guest)
                    <option value="{{ $guest->id }}" @selected((string) ($filters['hotel_guest_id'] ?? '') === (string) $guest->id)>{{ $guest->full_name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="room_id">Kamar</label>
            <select id="room_id" name="room_id" class="input">
                <option value="">Semua kamar</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected((string) ($filters['room_id'] ?? '') === (string) $room->id)>{{ $room->room_number }}</option>
                @endforeach
            </select>
        </div>
        <x-input-field label="Dari Check-in" name="date_from" type="date" :value="$filters['date_from'] ?? null" />
        <x-input-field label="Sampai Check-in" name="date_to" type="date" :value="$filters['date_to'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-3 xl:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.reservations.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Reservasi" :subtitle="'Menampilkan '.$reservations->total().' reservasi'">
    @if ($reservations->isEmpty())
        <x-empty-state title="Tidak ada reservasi" description="Ubah filter atau buat reservasi baru untuk tamu." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Reservasi</th>
                        <th>Tamu</th>
                        <th>Kamar</th>
                        <th>Tanggal</th>
                        <th>Malam</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td>
                                <a href="{{ route('admin.reservations.show', $reservation) }}" class="font-semibold text-gold-dark hover:underline">{{ $reservation->reservation_number }}</a>
                            </td>
                            <td>
                                <p>{{ $reservation->guest?->full_name ?? '-' }}</p>
                                <p class="text-xs text-slate-400">{{ $reservation->guest_count }} tamu</p>
                            </td>
                            <td>
                                <p>{{ $reservation->room?->room_number ?? '-' }}</p>
                                <p class="text-xs text-slate-400">{{ $reservation->room?->type?->name ?? '-' }}</p>
                            </td>
                            <td>{{ $reservation->check_in_date?->format('d M Y') }} — {{ $reservation->check_out_date?->format('d M Y') }}</td>
                            <td>{{ $reservation->nights }}</td>
                            <td>Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</td>
                            <td><x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" /></td>
                            <td><x-badge :tone="str_replace('badge-', '', $reservation->payment_status->badgeClass())" :text="$reservation->payment_status->label()" /></td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.reservations.show', $reservation) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                                    @can('update', $reservation)
                                        @if (! in_array($reservation->status->value, ['checked_in', 'checked_out', 'cancelled'], true))
                                            <a href="{{ route('admin.reservations.edit', $reservation) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                        @endif
                                    @endcan
                                    @can('checkIn', $reservation)
                                        @if (in_array($reservation->status->value, ['pending', 'confirmed'], true))
                                            <a href="{{ route('admin.check-ins.create', $reservation) }}" class="nav-link px-2 py-1 text-xs">Check-in</a>
                                        @endif
                                    @endcan
                                    @can('checkOut', $reservation)
                                        @if ($reservation->status->value === 'checked_in')
                                            <a href="{{ route('admin.check-outs.create', $reservation) }}" class="nav-link px-2 py-1 text-xs">Check-out</a>
                                        @endif
                                    @endcan
                                    @can('cancel', $reservation)
                                        @if (in_array($reservation->status->value, ['pending', 'confirmed'], true))
                                            <form method="POST" action="{{ route('admin.reservations.cancel', $reservation) }}">
                                                @csrf
                                                <button type="submit" class="nav-link px-2 py-1 text-xs">Batalkan</button>
                                            </form>
                                        @endif
                                    @endcan
                                    <x-confirm-modal
                                        :id="'delete-reservation-'.$reservation->id"
                                        title="Hapus Reservasi"
                                        :message="'Hapus reservasi '.$reservation->reservation_number.'? Tindakan ini tidak dapat dibatalkan.'"
                                        trigger="Hapus"
                                    >
                                        <form method="POST" action="{{ route('admin.reservations.destroy', $reservation) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger">Ya, Hapus</button>
                                        </form>
                                    </x-confirm-modal>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$reservations" />
</x-card>
@endsection
