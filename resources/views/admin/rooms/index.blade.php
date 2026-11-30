@extends('layouts.app')

@section('title', 'Data Kamar')
@section('heading', 'Data Kamar')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola kamar, tipe kamar, fasilitas, dan status ketersediaan.</p>
    @can('create', \App\Models\Room::class)
        <a href="{{ route('admin.rooms.create') }}" class="btn-gold">+ Tambah Kamar</a>
    @endcan
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Kamar" :value="$stats['total']" icon="▤" tone="gold" />
    <x-stat-card label="Tersedia" :value="$stats['available']" icon="✓" tone="success" />
    <x-stat-card label="Terisi" :value="$stats['occupied']" icon="◆" tone="warning" />
    <x-stat-card label="Perawatan / Pembersihan" :value="$stats['maintenance']" icon="⚒" tone="danger" />
</div>

<x-card title="Filter Pencarian" subtitle="Sempitkan daftar kamar sesuai kriteria">
    <form method="GET" action="{{ route('admin.rooms.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nomor kamar, tipe, deskripsi" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="room_type_id">Tipe Kamar</label>
            <select id="room_type_id" name="room_type_id" class="input">
                <option value="">Semua tipe</option>
                @foreach ($roomTypes as $roomType)
                    <option value="{{ $roomType->id }}" @selected((string) ($filters['room_type_id'] ?? '') === (string) $roomType->id)>{{ $roomType->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected(($filters['status'] ?? null) === $status['value'])>{{ $status['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="floor">Lantai</label>
            <select id="floor" name="floor" class="input">
                <option value="">Semua lantai</option>
                @foreach ($floors as $floor)
                    <option value="{{ $floor }}" @selected((string) ($filters['floor'] ?? '') === (string) $floor)>Lantai {{ $floor }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-2 md:col-span-2 xl:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.rooms.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Kamar" :subtitle="'Menampilkan '.$rooms->total().' kamar'">
    @if ($rooms->isEmpty())
        <x-empty-state title="Tidak ada kamar" description="Ubah filter atau tambahkan kamar baru untuk mengelola akomodasi." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kamar</th>
                        <th>Tipe</th>
                        <th>Lantai</th>
                        <th>Kapasitas</th>
                        <th>Harga / Malam</th>
                        <th>Status</th>
                        <th>Fasilitas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rooms as $room)
                        <tr>
                            <td>
                                <a href="{{ route('admin.rooms.show', $room) }}" class="font-semibold text-gold-dark hover:underline">{{ $room->room_number }}</a>
                            </td>
                            <td>{{ $room->type?->name ?? '-' }}</td>
                            <td>{{ $room->floor ?? '-' }}</td>
                            <td>{{ $room->capacity }} orang</td>
                            <td>Rp {{ number_format((float) $room->price_per_night, 0, ',', '.') }}</td>
                            <td><x-badge :tone="str_replace('badge-', '', $room->status->badgeClass())" :text="$room->status->label()" /></td>
                            <td>{{ $room->facilities->count() }} item</td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.rooms.show', $room) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                                    @can('update', $room)
                                        <a href="{{ route('admin.rooms.edit', $room) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    @endcan
                                    @can('delete', $room)
                                        <x-confirm-modal
                                            :id="'delete-room-'.$room->id"
                                            title="Hapus Kamar"
                                            :message="'Hapus kamar '.$room->room_number.'? Tindakan ini tidak dapat dibatalkan.'"
                                            trigger="Hapus"
                                        >
                                            <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger">Ya, Hapus</button>
                                            </form>
                                        </x-confirm-modal>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$rooms" />
</x-card>
@endsection
