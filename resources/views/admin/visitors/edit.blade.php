@extends('layouts.app')

@section('title', 'Edit Pengunjung')
@section('heading', 'Edit Pengunjung')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.visitors.show', $visitor) }}" class="btn-secondary">← Kembali ke Detail</a>
    <x-badge :tone="str_replace('badge-', '', $visitor->status->badgeClass())" :text="$visitor->status->label()" />
</div>

<x-card title="Formulir Kunjungan" :subtitle="'Perbarui data '.$visitor->visit_number">
    @include('admin.visitors.partials.form', [
        'visitor' => $visitor,
        'purposes' => $purposes,
        'hosts' => $hosts,
        'action' => route('admin.visitors.update', $visitor),
    ])
</x-card>
@endsection
