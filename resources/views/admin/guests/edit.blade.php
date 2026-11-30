@extends('layouts.app')

@section('title', 'Edit Tamu')
@section('heading', 'Edit Tamu')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.guests.show', $guest) }}" class="btn-secondary">← Kembali ke Detail</a>
    <x-badge tone="info" :text="$guest->identity_type" />
</div>

<x-card title="Formulir Data Tamu" :subtitle="'Perbarui profil '.$guest->full_name">
    @include('admin.guests.partials.form', [
        'guest' => $guest,
        'identityTypes' => $identityTypes,
        'action' => route('admin.guests.update', $guest),
    ])
</x-card>
@endsection
