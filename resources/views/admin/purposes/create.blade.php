@extends('layouts.app')

@section('title', 'Tambah Keperluan')
@section('heading', 'Tambah Keperluan')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.purposes.index') }}" class="nav-link">← Kembali ke daftar keperluan</a>
</div>

<x-card title="Data Keperluan" subtitle="Slug akan dibuat otomatis jika dikosongkan">
    @include('admin.purposes.partials.form', ['action' => route('admin.purposes.store')])
</x-card>
@endsection
