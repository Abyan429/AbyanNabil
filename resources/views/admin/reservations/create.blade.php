@extends('layouts.app')

@section('title', 'Buat Reservasi')
@section('heading', 'Buat Reservasi')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.reservations.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Reservasi" subtitle="Pilih tamu dan kamar, lalu tentukan tanggal menginap">
    @include('admin.reservations.partials.form', [
        'reservation' => $reservation,
        'guests' => $guests,
        'rooms' => $rooms,
        'statuses' => $statuses,
        'action' => route('admin.reservations.store'),
    ])
</x-card>
@endsection
