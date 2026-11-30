@extends('layouts.app')

@section('title', 'Edit Reservasi')
@section('heading', 'Edit Reservasi')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.reservations.show', $reservation) }}" class="btn-secondary">← Kembali ke Detail</a>
    <x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" />
</div>

<x-card title="Formulir Reservasi" :subtitle="'Perbarui reservasi '.$reservation->reservation_number">
    @include('admin.reservations.partials.form', [
        'reservation' => $reservation,
        'guests' => $guests,
        'rooms' => $rooms,
        'statuses' => $statuses,
        'action' => route('admin.reservations.update', $reservation),
    ])
</x-card>
@endsection
