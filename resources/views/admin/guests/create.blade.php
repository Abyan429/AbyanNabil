@extends('layouts.app')

@section('title', 'Tambah Tamu')
@section('heading', 'Tambah Tamu')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.guests.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Data Tamu" subtitle="Lengkapi identitas dan kontak tamu sebelum membuat reservasi">
    @include('admin.guests.partials.form', [
        'guest' => $guest,
        'identityTypes' => $identityTypes,
        'action' => route('admin.guests.store'),
    ])
</x-card>
@endsection
