@extends('layouts.app')

@section('title', 'Tambah Pengguna')
@section('heading', 'Tambah Pengguna')

@section('content')
<div class="mb-6">
    <a href="{{ route('admin.users.index') }}" class="nav-link">← Kembali ke daftar pengguna</a>
</div>

<x-card title="Data Pengguna" subtitle="Isi informasi akun dan tentukan peran yang diberikan">
    @include('admin.users.partials.form', ['action' => route('admin.users.store')])
</x-card>
@endsection
