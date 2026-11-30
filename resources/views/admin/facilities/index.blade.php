@extends('layouts.app')

@section('title', 'Fasilitas Kamar')
@section('heading', 'Fasilitas Kamar')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola fasilitas yang dapat ditautkan ke kamar.</p>
    <a href="{{ route('admin.facilities.create') }}" class="btn-gold">+ Tambah Fasilitas</a>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Fasilitas" :value="$stats['total']" icon="✧" tone="gold" />
    <x-stat-card label="Total Kamar" :value="$stats['rooms']" icon="▤" tone="ink" />
    <x-stat-card label="Fasilitas Terpakai" :value="$stats['assigned']" icon="✓" tone="success" />
</div>

<x-card title="Filter Pencarian" subtitle="Cari fasilitas berdasarkan nama, deskripsi, atau ikon">
    <form method="GET" action="{{ route('admin.facilities.index') }}" class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nama atau deskripsi fasilitas" :value="$filters['q'] ?? null" />
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.facilities.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Fasilitas" :subtitle="'Menampilkan '.$facilities->total().' fasilitas'">
    @if ($facilities->isEmpty())
        <x-empty-state title="Tidak ada fasilitas" description="Ubah filter atau tambahkan fasilitas baru." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Fasilitas</th>
                        <th>Ikon</th>
                        <th>Deskripsi</th>
                        <th>Kamar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facilities as $facility)
                        <tr>
                            <td class="font-semibold text-ink">{{ $facility->name }}</td>
                            <td>{{ $facility->icon ?: '-' }}</td>
                            <td>{{ $facility->description ?: '-' }}</td>
                            <td>{{ $facility->rooms_count }}</td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.facilities.edit', $facility) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    <x-confirm-modal
                                        :id="'delete-facility-'.$facility->id"
                                        title="Hapus Fasilitas"
                                        :message="'Hapus fasilitas '.$facility->name.'? Tindakan ini tidak dapat dibatalkan.'"
                                        trigger="Hapus"
                                    >
                                        <form method="POST" action="{{ route('admin.facilities.destroy', $facility) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger">Ya, Hapus</button>
                                        </form>
                                    </x-confirm-modal>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$facilities" />
</x-card>
@endsection
