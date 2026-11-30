@extends('layouts.app')

@section('title', 'Tambah Pengunjung')
@section('heading', 'Tambah Pengunjung')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.visitors.index') }}" class="btn-secondary">← Kembali ke Daftar</a>
</div>

<x-card title="Formulir Kunjungan" subtitle="Lengkapi data pengunjung sebelum kunjungan dimulai">
    @include('admin.visitors.partials.form', [
        'visitor' => $visitor,
        'purposes' => $purposes,
        'hosts' => $hosts,
        'action' => route('admin.visitors.store'),
    ])
</x-card>
@endsection
