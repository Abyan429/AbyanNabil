@extends('layouts.app')

@section('title', 'Detail Kamar')
@section('heading', 'Detail Kamar')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.rooms.index') }}" class="btn-secondary">← Kembali</a>
        <span class="text-sm font-semibold text-gold-dark">Kamar {{ $room->room_number }}</span>
        <x-badge :tone="str_replace('badge-', '', $room->status->badgeClass())" :text="$room->status->label()" />
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @can('update', $room)
            <a href="{{ route('admin.rooms.edit', $room) }}" class="btn-primary">Edit Kamar</a>
        @endcan
        @can('delete', $room)
            <x-confirm-modal
                id="delete-room-detail"
                title="Hapus Kamar"
                :message="'Hapus kamar '.$room->room_number.'? Data yang dihapus tidak dapat dikembalikan.'"
                trigger="Hapus Kamar"
            >
                <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Ya, Hapus</button>
                </form>
            </x-confirm-modal>
        @endcan
    </div>
</div>

<x-card title="Informasi Kamar" subtitle="Detail kamar dan status saat ini">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Nomor Kamar</dt>
            <dd class="text-sm font-medium text-ink">{{ $room->room_number }}</dd>
        </div>
        <div>
            <dt class="label">Tipe Kamar</dt>
            <dd class="text-sm">{{ $room->type?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Lantai</dt>
            <dd class="text-sm">{{ $room->floor ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Kapasitas</dt>
            <dd class="text-sm">{{ $room->capacity }} orang</dd>
        </div>
        <div>
            <dt class="label">Harga per Malam</dt>
            <dd class="text-sm font-semibold text-gold-dark">Rp {{ number_format((float) $room->price_per_night, 0, ',', '.') }}</dd>
        </div>
        <div>
            <dt class="label">Status</dt>
            <dd class="text-sm">{{ $room->status->label() }}</dd>
        </div>
        <div class="md:col-span-3">
            <dt class="label">Deskripsi</dt>
            <dd class="text-sm">{{ $room->description ?: '-' }}</dd>
        </div>
    </dl>
</x-card>

<x-card class="mt-6" title="Fasilitas" subtitle="Fasilitas yang tersedia di kamar ini">
    @if ($room->facilities->isEmpty())
        <x-empty-state title="Belum ada fasilitas" description="Tambahkan fasilitas melalui formulir edit kamar." />
    @else
        <div class="flex flex-wrap gap-2">
            @foreach ($room->facilities as $facility)
                <x-badge tone="info" :text="$facility->name" />
            @endforeach
        </div>
    @endif
</x-card>

<x-card class="mt-6" title="Foto Kamar" subtitle="Dokumen gambar yang tersimpan untuk kamar ini">
    @if ($room->images->isEmpty())
        <x-alert type="info" message="Belum ada foto kamar. Unggah foto melalui formulir edit kamar." />
    @else
        <ul class="space-y-2">
            @foreach ($room->images as $image)
                <li class="flex flex-wrap items-center gap-2 text-sm">
                    <span>{{ $image->path }}</span>
                    @if ($image->is_primary)
                        <x-badge tone="success" text="Utama" />
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-card>

<x-card class="mt-6" title="Reservasi Terbaru" subtitle="Maksimal sepuluh reservasi terakhir untuk kamar ini">
    @if ($reservations->isEmpty())
        <x-empty-state title="Belum ada reservasi" description="Reservasi kamar akan tampil di sini setelah dibuat." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Reservasi</th>
                        <th>Tamu</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td>
                                <a href="{{ route('admin.reservations.show', $reservation) }}" class="font-semibold text-gold-dark hover:underline">{{ $reservation->reservation_number }}</a>
                            </td>
                            <td>{{ $reservation->guest?->full_name ?? '-' }}</td>
                            <td>{{ $reservation->check_in_date?->format('d M Y') }} — {{ $reservation->check_out_date?->format('d M Y') }}</td>
                            <td><x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-card>
@endsection
