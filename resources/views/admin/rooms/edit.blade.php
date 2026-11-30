@extends('layouts.app')

@section('title', 'Edit Kamar')
@section('heading', 'Edit Kamar')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.rooms.show', $room) }}" class="btn-secondary">← Kembali ke Detail</a>
    <x-badge :tone="str_replace('badge-', '', $room->status->badgeClass())" :text="$room->status->label()" />
</div>

<x-card title="Formulir Kamar" :subtitle="'Perbarui data kamar '.$room->room_number">
    @include('admin.rooms.partials.form', [
        'room' => $room,
        'roomTypes' => $roomTypes,
        'facilities' => $facilities,
        'statuses' => $statuses,
        'action' => route('admin.rooms.update', $room),
    ])
</x-card>
@endsection
