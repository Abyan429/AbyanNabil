@extends('layouts.app')

@section('title', 'Edit Tipe Kamar')
@section('heading', 'Edit Tipe Kamar')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.room-types.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
    <x-badge :tone="$roomType->is_active ? 'success' : 'neutral'" :text="$roomType->is_active ? 'Aktif' : 'Nonaktif'" />
</div>

<x-card title="Formulir Tipe Kamar" :subtitle="'Perbarui tipe '.$roomType->name">
    @include('admin.room-types.partials.form', [
        'roomType' => $roomType,
        'action' => route('admin.room-types.update', $roomType),
    ])
</x-card>
@endsection
