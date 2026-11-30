@extends('layouts.app')

@section('title', 'Edit Pengguna')
@section('heading', 'Edit Pengguna')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.users.show', $user) }}" class="nav-link">← Kembali ke detail pengguna</a>
</div>

<x-card title="Data Pengguna" subtitle="Perbarui informasi akun, peran, atau statusnya">
    @include('admin.users.partials.form', ['action' => route('admin.users.update', $user)])
</x-card>
@endsection
