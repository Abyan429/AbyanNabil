@extends('layouts.app')

@section('title', 'Tambah Tipe Kamar')
@section('heading', 'Tambah Tipe Kamar')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.room-types.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Tipe Kamar" subtitle="Tentukan kategori kamar dan harga dasarnya">
    @include('admin.room-types.partials.form', [
        'roomType' => $roomType,
        'action' => route('admin.room-types.store'),
    ])
</x-card>
@endsection
