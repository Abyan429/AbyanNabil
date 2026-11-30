@extends('layouts.app')

@section('title', 'Detail Check-out')
@section('heading', 'Detail Check-out')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.check-outs.index') }}" class="btn-secondary">← Kembali</a>
        <span class="text-sm font-semibold text-gold-dark">{{ $checkOut->reservation?->reservation_number ?? '-' }}</span>
        <x-badge tone="neutral" text="Sudah Check-out" />
    </div>
    <a href="{{ route('admin.reservations.show', $checkOut->reservation) }}" class="btn-primary">Lihat Reservasi</a>
</div>

<x-card title="Detail Check-out" subtitle="Ringkasan kepulangan tamu dan tagihan akhir">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Tamu</dt>
            <dd class="text-sm font-medium text-ink">{{ $checkOut->guest?->full_name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Kamar</dt>
            <dd class="text-sm">{{ $checkOut->room?->room_number ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Waktu Check-out</dt>
            <dd class="text-sm">{{ $checkOut->checked_out_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Petugas</dt>
            <dd class="text-sm">{{ $checkOut->actor?->name ?? 'Sistem' }}</dd>
        </div>
        <div>
            <dt class="label">Total Tagihan</dt>
            <dd class="text-sm font-semibold text-gold-dark">Rp {{ number_format((float) $checkOut->total_amount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="label">Dibuat</dt>
            <dd class="text-sm">{{ $checkOut->created_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div class="md:col-span-3">
            <dt class="label">Catatan</dt>
            <dd class="text-sm">{{ $checkOut->notes ?: '-' }}</dd>
        </div>
    </dl>
</x-card>

<x-card class="mt-6" title="Pembayaran Reservasi" subtitle="Riwayat pembayaran yang tercatat">
    @if ($payments->isEmpty())
        <x-empty-state title="Belum ada pembayaran" description="Tidak ada pembayaran yang tercatat untuk reservasi ini." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Referensi</th>
                        <th>Metode</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td>{{ $payment->reference ?: '-' }}</td>
                            <td>{{ $payment->method ?: '-' }}</td>
                            <td>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                            <td><x-badge :tone="str_replace('badge-', '', $payment->status->badgeClass())" :text="$payment->status->label()" /></td>
                            <td>{{ $payment->paid_at?->format('d M Y H:i') ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-card>
@endsection
