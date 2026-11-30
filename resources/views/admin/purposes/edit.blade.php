@extends('layouts.app')

@section('title', 'Edit Keperluan')
@section('heading', 'Edit Keperluan')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.purposes.index') }}" class="nav-link">← Kembali ke daftar keperluan</a>
</div>

<x-card title="Data Keperluan" subtitle="Perbarui nama, deskripsi, atau status keperluan">
    @include('admin.purposes.partials.form', ['action' => route('admin.purposes.update', $purpose)])
</x-card>
@endsection
