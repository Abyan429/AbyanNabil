@extends('layouts.app')

@section('title', 'Keperluan Kunjungan')
@section('heading', 'Keperluan Kunjungan')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola kategori keperluan yang tersedia saat pendaftaran pengunjung.</p>
    <a href="{{ route('admin.purposes.create') }}" class="btn-gold">+ Tambah Keperluan</a>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Keperluan" :value="$purposes->total()" icon="⚑" tone="gold" />
    <x-stat-card label="Aktif" :value="$activeCount" icon="✓" tone="success" />
    <x-stat-card label="Nonaktif" :value="$inactiveCount" icon="×" tone="muted" />
</div>

<x-card class="mt-6" title="Filter Keperluan" subtitle="Cari berdasarkan nama atau slug">
    <form method="GET" action="{{ route('admin.purposes.index') }}" class="flex flex-wrap items-end gap-4">
        <div class="w-full md:w-96">
            <x-input-field label="Kata Kunci" name="q" placeholder="Nama atau slug" :value="$filters['q'] ?? null" />
        </div>
        <button type="submit" class="btn-primary">Terapkan Filter</button>
        <a href="{{ route('admin.purposes.index') }}" class="btn-secondary">Reset</a>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Keperluan" :subtitle="'Menampilkan '.$purposes->total().' keperluan'">
    @if ($purposes->isEmpty())
        <x-empty-state title="Tidak ada keperluan" description="Tambahkan kategori keperluan agar pengunjung dapat memilih saat mendaftar." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Slug</th>
                        <th>Deskripsi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($purposes as $purpose)
                        <tr>
                            <td class="font-medium text-ink">{{ $purpose->name }}</td>
                            <td><code class="rounded bg-slate-100 px-2 py-1 text-xs">{{ $purpose->slug }}</code></td>
                            <td>{{ $purpose->description ?: '-' }}</td>
                            <td><x-badge :tone="$purpose->is_active ? 'success' : 'neutral'" :text="$purpose->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.purposes.edit', $purpose) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    <x-confirm-modal
                                        :id="'delete-purpose-'.$purpose->id"
                                        title="Hapus Keperluan"
                                        :message="'Hapus keperluan '.$purpose->name.'? Tindakan ini tidak dapat dibatalkan.'"
                                        trigger="Hapus"
                                    >
                                        <form method="POST" action="{{ route('admin.purposes.destroy', $purpose) }}">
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
    <x-pagination :paginator="$purposes" />
</x-card>
@endsection
