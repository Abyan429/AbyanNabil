@extends('layouts.app')

@section('title', 'Data Tamu')
@section('heading', 'Data Tamu')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola profil tamu hotel, dokumen identitas, dan riwayat reservasinya.</p>
    <a href="{{ route('admin.guests.create') }}" class="btn-gold">+ Tambah Tamu</a>
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Tamu" :value="$stats['total']" icon="♙" tone="gold" />
    <x-stat-card label="Tamu Baru Bulan Ini" :value="$stats['new_this_month']" icon="＋" tone="success" />
    <x-stat-card label="Total Reservasi" :value="$stats['reservations']" icon="▦" tone="ink" />
</div>

<x-card title="Filter Pencarian" subtitle="Sempitkan daftar tamu sesuai kriteria">
    <form method="GET" action="{{ route('admin.guests.index') }}" class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nama, telepon, email, alamat" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="identity_type">Jenis Identitas</label>
            <select id="identity_type" name="identity_type" class="input">
                <option value="">Semua identitas</option>
                @foreach ($identityTypes as $identityType)
                    <option value="{{ $identityType }}" @selected(($filters['identity_type'] ?? null) === $identityType)>{{ $identityType }}</option>
                @endforeach
            </select>
        </div>
        <x-input-field label="Dari Tanggal Daftar" name="date_from" type="date" :value="$filters['date_from'] ?? null" />
        <x-input-field label="Sampai Tanggal Daftar" name="date_to" type="date" :value="$filters['date_to'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-2 xl:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.guests.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Tamu" :subtitle="'Menampilkan '.$guests->total().' tamu'">
    @if ($guests->isEmpty())
        <x-empty-state title="Tidak ada tamu" description="Ubah filter atau tambahkan data tamu baru untuk mulai mencatat profil tamu." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Tamu</th>
                        <th>Identitas</th>
                        <th>Kontak</th>
                        <th>Kebangsaan</th>
                        <th>Reservasi</th>
                        <th>Didaftarkan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($guests as $guest)
                        <tr>
                            <td>
                                <a href="{{ route('admin.guests.show', $guest) }}" class="font-semibold text-gold-dark hover:underline">{{ $guest->full_name }}</a>
                                <p class="text-xs text-slate-400">{{ $guest->email ?: 'Tanpa email' }}</p>
                            </td>
                            <td>
                                <x-badge tone="info" :text="$guest->identity_type" />
                                <p class="mt-1 text-xs text-slate-400">{{ Str::mask((string) $guest->identity_number, '*', 3) }}</p>
                            </td>
                            <td>{{ $guest->phone }}</td>
                            <td>{{ $guest->nationality ?: '-' }}</td>
                            <td>{{ $guest->reservations_count }}</td>
                            <td>{{ $guest->created_at?->format('d M Y') ?? '-' }}</td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.guests.show', $guest) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                                    <a href="{{ route('admin.guests.edit', $guest) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    <x-confirm-modal
                                        :id="'delete-guest-'.$guest->id"
                                        title="Hapus Tamu"
                                        :message="'Hapus data '.$guest->full_name.'? Tindakan ini tidak dapat dibatalkan.'"
                                        trigger="Hapus"
                                    >
                                        <form method="POST" action="{{ route('admin.guests.destroy', $guest) }}">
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
    <x-pagination :paginator="$guests" />
</x-card>
@endsection
