@extends('layouts.app')

@section('title', 'Detail Reservasi')
@section('heading', 'Detail Reservasi')

@section('content')
@php
    $statusTone = str_replace('badge-', '', $reservation->status->badgeClass());
    $paymentTone = str_replace('badge-', '', $reservation->payment_status->badgeClass());
    $canCheckIn = in_array($reservation->status, [\App\Enums\ReservationStatus::Pending, \App\Enums\ReservationStatus::Confirmed], true);
    $canCheckOut = $reservation->status === \App\Enums\ReservationStatus::CheckedIn;
    $paidAmount = $reservation->payments->sum('amount');
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Nomor reservasi <span class="font-semibold text-ink">{{ $reservation->reservation_number }}</span></p>
        <div class="mt-2 flex flex-wrap items-center gap-2">
            <x-badge :tone="$statusTone" :text="$reservation->status->label()" />
            <x-badge :tone="$paymentTone" :text="$reservation->payment_status->label()" />
        </div>
    </div>
    <a href="{{ route('portal.reservations') }}" class="btn-secondary">Kembali ke Daftar</a>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">
        <x-card title="Informasi Reservasi" subtitle="Detail menginap dan tagihan">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tamu Utama</dt>
                    <dd class="mt-1 text-sm text-ink">{{ $reservation->guest?->full_name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah Tamu</dt>
                    <dd class="mt-1 text-sm text-ink">{{ $reservation->guest_count }} orang</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kamar</dt>
                    <dd class="mt-1 text-sm text-ink">
                        {{ $reservation->room?->room_number ?? '-' }}
                        @if ($reservation->room?->type)
                            <span class="text-slate-500">· {{ $reservation->room->type->name }}</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lantai</dt>
                    <dd class="mt-1 text-sm text-ink">{{ $reservation->room?->floor ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Check-in</dt>
                    <dd class="mt-1 text-sm text-ink">{{ $reservation->check_in_date?->format('d F Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Check-out</dt>
                    <dd class="mt-1 text-sm text-ink">{{ $reservation->check_out_date?->format('d F Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lama Menginap</dt>
                    <dd class="mt-1 text-sm text-ink">{{ $reservation->nights }} malam</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Tagihan</dt>
                    <dd class="mt-1 text-sm font-semibold text-ink">Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</dd>
                </div>
            </dl>
            @if ($reservation->notes)
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan Reservasi</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $reservation->notes }}</p>
                </div>
            @endif
        </x-card>

        <x-card title="Pembayaran" subtitle="Total pembayaran tercatat: Rp {{ number_format((float) $paidAmount, 0, ',', '.') }}">
            @if ($reservation->payments->isEmpty())
                <x-empty-state title="Belum ada pembayaran" description="Pembayaran akan tampil setelah tercatat oleh resepsionis." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[520px] text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2.5 font-semibold">Metode</th>
                                <th class="px-3 py-2.5 font-semibold">Referensi</th>
                                <th class="px-3 py-2.5 font-semibold">Status</th>
                                <th class="px-3 py-2.5 font-semibold">Tanggal</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($reservation->payments as $payment)
                                @php
                                    $paymentStatusTone = str_replace('badge-', '', $payment->status->badgeClass());
                                @endphp
                                <tr>
                                    <td class="px-3 py-3 capitalize text-slate-600">{{ $payment->method }}</td>
                                    <td class="px-3 py-3 text-slate-600">{{ $payment->reference ?? '-' }}</td>
                                    <td class="px-3 py-3"><x-badge :tone="$paymentStatusTone" :text="$payment->status->label()" /></td>
                                    <td class="px-3 py-3 text-slate-600">{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                                    <td class="px-3 py-3 text-right text-slate-600">Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

    <div class="space-y-6">
        <x-card title="Data Tamu" subtitle="Informasi kontak tamu utama">
            <dl class="space-y-3 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Lengkap</dt>
                    <dd class="mt-0.5 text-ink">{{ $reservation->guest?->full_name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Identitas</dt>
                    <dd class="mt-0.5 text-ink">{{ $reservation->guest?->identity_type ?? '-' }} · {{ $reservation->guest?->identity_number ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Telepon</dt>
                    <dd class="mt-0.5 text-ink">{{ $reservation->guest?->phone ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                    <dd class="mt-0.5 text-ink">{{ $reservation->guest?->email ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat</dt>
                    <dd class="mt-0.5 text-ink">{{ $reservation->guest?->address ?? '-' }}</dd>
                </div>
            </dl>
        </x-card>

        @if ($canCheckIn)
            <x-card title="Check-in Mandiri" subtitle="Konfirmasi kedatangan Anda ke hotel">
                <form method="POST" action="{{ route('portal.reservations.check-in', $reservation) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="label" for="check-in-notes">Catatan (opsional)</label>
                        <textarea id="check-in-notes" name="notes" rows="3" maxlength="1000" class="input" placeholder="Contoh: tiba pukul 15.00">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-gold w-full">Konfirmasi Check-in</button>
                </form>
            </x-card>
        @endif

        @if ($canCheckOut)
            <x-card title="Check-out Mandiri" subtitle="Konfirmasi kepulangan Anda dari hotel">
                <form method="POST" action="{{ route('portal.reservations.check-out', $reservation) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="label" for="check-out-notes">Catatan (opsional)</label>
                        <textarea id="check-out-notes" name="notes" rows="3" maxlength="1000" class="input" placeholder="Contoh: kunci sudah dikembalikan">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="btn-secondary w-full">Konfirmasi Check-out</button>
                </form>
            </x-card>
        @endif

        @if ($reservation->checkIn)
            <x-card title="Bukti Check-in">
                <p class="text-sm text-slate-600">Check-in pada {{ $reservation->checkIn->checked_in_at?->format('d M Y H:i') ?? '-' }}</p>
                @if ($reservation->checkIn->notes)
                    <p class="mt-2 text-sm text-slate-500">{{ $reservation->checkIn->notes }}</p>
                @endif
            </x-card>
        @endif

        @if ($reservation->checkOut)
            <x-card title="Bukti Check-out">
                <p class="text-sm text-slate-600">Check-out pada {{ $reservation->checkOut->checked_out_at?->format('d M Y H:i') ?? '-' }}</p>
                @if ($reservation->checkOut->notes)
                    <p class="mt-2 text-sm text-slate-500">{{ $reservation->checkOut->notes }}</p>
                @endif
            </x-card>
        @endif
    </div>
</div>
@endsection
