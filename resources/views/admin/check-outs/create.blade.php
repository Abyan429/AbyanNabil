@extends('layouts.app')

@section('title', 'Proses Check-out')
@section('heading', 'Proses Check-out')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.reservations.show', $reservation) }}" class="btn-secondary">← Kembali ke Reservasi</a>
</div>

<div class="mb-6"><x-alert type="info" message="Pastikan tagihan dan kondisi kamar telah diperiksa sebelum melakukan check-out." /></div>

<x-card title="Reservasi yang Akan Di-check-out" subtitle="{{ $reservation->reservation_number }}">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Tamu</dt>
            <dd class="text-sm font-medium text-ink">{{ $reservation->guest?->full_name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Kamar</dt>
            <dd class="text-sm">{{ $reservation->room?->room_number ?? '-' }} · {{ $reservation->room?->type?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Total Tagihan</dt>
            <dd class="text-sm font-semibold text-gold-dark">Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="label">Status</dt>
            <dd class="text-sm"><x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" /></dd>
        </div>
        <div>
            <dt class="label">Pembayaran</dt>
            <dd class="text-sm"><x-badge :tone="str_replace('badge-', '', $reservation->payment_status->badgeClass())" :text="$reservation->payment_status->label()" /></dd>
        </div>
        <div>
            <dt class="label">Jumlah Pembayaran</dt>
            <dd class="text-sm">{{ $reservation->payments->count() }} transaksi</dd>
        </div>
    </dl>
</x-card>

<x-card class="mt-6" title="Formulir Check-out" subtitle="Tambahkan catatan akhir sebelum menyimpan check-out">
    <form method="POST" action="{{ route('admin.check-outs.store') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="reservation_id" value="{{ $reservation->id }}" />

        <div>
            <label class="label" for="notes">Catatan Check-out</label>
            <textarea id="notes" name="notes" rows="3" class="input @error('notes') input-error @enderror" placeholder="Catatan akhir atau temuan saat check-out">{{ old('notes') }}</textarea>
            @error('notes')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        @error('reservation_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-gold">Simpan Check-out</button>
            <a href="{{ route('admin.reservations.show', $reservation) }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</x-card>
@endsection
