@extends('layouts.app')

@section('title', 'Edit Fasilitas')
@section('heading', 'Edit Fasilitas')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.facilities.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Fasilitas" :subtitle="'Perbarui fasilitas '.$facility->name">
    @include('admin.facilities.partials.form', [
        'facility' => $facility,
        'action' => route('admin.facilities.update', $facility),
    ])
</x-card>
@endsection
