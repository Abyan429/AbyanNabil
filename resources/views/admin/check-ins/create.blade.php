@extends('layouts.app')

@section('title', 'Proses Check-in')
@section('heading', 'Proses Check-in')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.reservations.show', $reservation) }}" class="btn-secondary">← Kembali ke Reservasi</a>
</div>

<div class="mb-6"><x-alert type="info" message="Pastikan identitas tamu sesuai dengan data reservasi sebelum melakukan check-in." /></div>

<x-card title="Reservasi yang Akan Di-check-in" subtitle="{{ $reservation->reservation_number }}">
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
            <dt class="label">Status</dt>
            <dd class="text-sm"><x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" /></dd>
        </div>
    </dl>
</x-card>

<x-card class="mt-6" title="Formulir Check-in" subtitle="Tambahkan catatan atau bukti check-in bila tersedia">
    <form method="POST" action="{{ route('admin.check-ins.store') }}" class="space-y-6" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="reservation_id" value="{{ $reservation->id }}" />

        <div>
            <label class="label" for="notes">Catatan Check-in</label>
            <textarea id="notes" name="notes" rows="3" class="input @error('notes') input-error @enderror" placeholder="Catatan kondisi kamar atau informasi tambahan">{{ old('notes') }}</textarea>
            @error('notes')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-input-field label="Bukti Check-in" name="proof" type="file" accept="image/*" />
        @error('reservation_id')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn-gold">Simpan Check-in</button>
            <a href="{{ route('admin.reservations.show', $reservation) }}" class="btn-secondary">Batal</a>
        </div>
    </form>
</x-card>
@endsection
