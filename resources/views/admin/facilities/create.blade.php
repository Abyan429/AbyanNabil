@extends('layouts.app')

@section('title', 'Tambah Fasilitas')
@section('heading', 'Tambah Fasilitas')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.facilities.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Fasilitas" subtitle="Tambahkan fasilitas baru untuk kamar">
    @include('admin.facilities.partials.form', [
        'facility' => $facility,
        'action' => route('admin.facilities.store'),
    ])
</x-card>
@endsection
