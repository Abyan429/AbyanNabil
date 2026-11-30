@extends('layouts.app')

@section('title', 'Tambah Kamar')
@section('heading', 'Tambah Kamar')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.rooms.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Kamar" subtitle="Tambahkan kamar beserta tipe, fasilitas, dan harga">
    @include('admin.rooms.partials.form', [
        'room' => $room,
        'roomTypes' => $roomTypes,
        'facilities' => $facilities,
        'statuses' => $statuses,
        'action' => route('admin.rooms.store'),
    ])
</x-card>
@endsection
