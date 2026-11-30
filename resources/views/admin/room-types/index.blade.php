@extends('layouts.app')

@section('title', 'Tipe Kamar')
@section('heading', 'Tipe Kamar')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola kategori kamar, harga dasar, dan kapasitas maksimal.</p>
    <a href="{{ route('admin.room-types.create') }}" class="btn-gold">+ Tambah Tipe</a>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Tipe" :value="$stats['total']" icon="◇" tone="gold" />
    <x-stat-card label="Tipe Aktif" :value="$stats['active']" icon="✓" tone="success" />
    <x-stat-card label="Total Kamar" :value="$stats['rooms']" icon="▤" tone="ink" />
</div>

<x-card title="Filter Pencarian" subtitle="Cari tipe kamar berdasarkan nama atau status">
    <form method="GET" action="{{ route('admin.room-types.index') }}" class="grid gap-4 md:grid-cols-3">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nama, slug, deskripsi" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="is_active">Status</label>
            <select id="is_active" name="is_active" class="input">
                <option value="">Semua status</option>
                <option value="1" @selected(($filters['is_active'] ?? null) !== null && filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN))>Aktif</option>
                <option value="0" @selected(($filters['is_active'] ?? null) !== null && ! filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN))>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.room-types.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Tipe Kamar" :subtitle="'Menampilkan '.$roomTypes->total().' tipe'">
    @if ($roomTypes->isEmpty())
        <x-empty-state title="Tidak ada tipe kamar" description="Ubah filter atau tambahkan tipe kamar baru." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Tipe</th>
                        <th>Slug</th>
                        <th>Harga Dasar</th>
                        <th>Kapasitas</th>
                        <th>Jumlah Kamar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roomTypes as $roomType)
                        <tr>
                            <td>
                                <p class="font-semibold text-ink">{{ $roomType->name }}</p>
                                <p class="text-xs text-slate-400">{{ Str::limit($roomType->description ?? '-', 60) }}</p>
                            </td>
                            <td>{{ $roomType->slug }}</td>
                            <td>Rp {{ number_format((float) $roomType->base_price, 0, ',', '.') }}</td>
                            <td>{{ $roomType->max_capacity }} orang</td>
                            <td>{{ $roomType->rooms_count }}</td>
                            <td><x-badge :tone="$roomType->is_active ? 'success' : 'neutral'" :text="$roomType->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.room-types.edit', $roomType) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    <x-confirm-modal
                                        :id="'delete-room-type-'.$roomType->id"
                                        title="Hapus Tipe Kamar"
                                        :message="'Hapus tipe '.$roomType->name.'? Tindakan ini tidak dapat dibatalkan.'"
                                        trigger="Hapus"
                                    >
                                        <form method="POST" action="{{ route('admin.room-types.destroy', $roomType) }}">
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
    <x-pagination :paginator="$roomTypes" />
</x-card>
@endsection
