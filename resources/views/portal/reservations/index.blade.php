@extends('layouts.app')

@section('title', 'Reservasi Saya')
@section('heading', 'Reservasi Saya')

@section('content')
<x-card title="Daftar Reservasi" subtitle="Filter dan kelola reservasi milik Anda.">
    <form method="GET" action="{{ route('portal.reservations') }}" class="mb-5 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua Status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="q">Nomor Reservasi</label>
            <input id="q" name="q" type="text" class="input" value="{{ $search }}" placeholder="Cari nomor reservasi">
        </div>
        <button type="submit" class="btn-gold">Terapkan Filter</button>
    </form>

    @if ($reservations->isEmpty())
        <x-empty-state title="Tidak ada reservasi" description="Belum ada reservasi yang cocok dengan filter Anda." />
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 font-semibold">Nomor Reservasi</th>
                        <th class="px-3 py-2.5 font-semibold">Kamar</th>
                        <th class="px-3 py-2.5 font-semibold">Tanggal</th>
                        <th class="px-3 py-2.5 font-semibold">Malam</th>
                        <th class="px-3 py-2.5 font-semibold">Status</th>
                        <th class="px-3 py-2.5 font-semibold">Pembayaran</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Total</th>
                        <th class="px-3 py-2.5 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($reservations as $reservation)
                        @php
                            $statusTone = str_replace('badge-', '', $reservation->status->badgeClass());
                            $paymentTone = str_replace('badge-', '', $reservation->payment_status->badgeClass());
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-3 py-3 font-medium text-ink">{{ $reservation->reservation_number }}</td>
                            <td class="px-3 py-3 text-slate-600">{{ $reservation->room?->room_number ?? '-' }}</td>
                            <td class="px-3 py-3 text-slate-600">
                                {{ $reservation->check_in_date?->format('d M Y') }} — {{ $reservation->check_out_date?->format('d M Y') }}
                            </td>
                            <td class="px-3 py-3 text-slate-600">{{ $reservation->nights }}</td>
                            <td class="px-3 py-3"><x-badge :tone="$statusTone" :text="$reservation->status->label()" /></td>
                            <td class="px-3 py-3"><x-badge :tone="$paymentTone" :text="$reservation->payment_status->label()" /></td>
                            <td class="px-3 py-3 text-right text-slate-600">Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-right">
                                <a href="{{ route('portal.reservations.show', $reservation) }}" class="btn-secondary px-3">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$reservations" />
    @endif
</x-card>
@endsection
