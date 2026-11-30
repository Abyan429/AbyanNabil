@extends('layouts.app')

@section('title', 'Detail Tamu')
@section('heading', 'Detail Tamu')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.guests.index') }}" class="btn-secondary">← Kembali</a>
        <span class="text-sm font-semibold text-gold-dark">{{ $guest->full_name }}</span>
        <x-badge tone="info" :text="$guest->identity_type" />
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.guests.edit', $guest) }}" class="btn-primary">Edit Data</a>
        <a href="{{ route('admin.reservations.create') }}" class="btn-gold">Buat Reservasi</a>
        <x-confirm-modal
            id="delete-guest-detail"
            title="Hapus Tamu"
            :message="'Hapus data '.$guest->full_name.'? Data yang dihapus tidak dapat dikembalikan.'"
            trigger="Hapus Tamu"
        >
            <form method="POST" action="{{ route('admin.guests.destroy', $guest) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-danger">Ya, Hapus</button>
            </form>
        </x-confirm-modal>
    </div>
</div>

<x-card title="Identitas Tamu" subtitle="Data profil dan kontak tamu">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Nama Lengkap</dt>
            <dd class="text-sm font-medium text-ink">{{ $guest->full_name }}</dd>
        </div>
        <div>
            <dt class="label">Jenis Identitas</dt>
            <dd class="text-sm">{{ $guest->identity_type }}</dd>
        </div>
        <div>
            <dt class="label">Nomor Identitas</dt>
            <dd class="text-sm">{{ $guest->identity_number }}</dd>
        </div>
        <div>
            <dt class="label">Nomor Telepon</dt>
            <dd class="text-sm">{{ $guest->phone }}</dd>
        </div>
        <div>
            <dt class="label">Email</dt>
            <dd class="text-sm">{{ $guest->email ?: '-' }}</dd>
        </div>
        <div>
            <dt class="label">Kebangsaan</dt>
            <dd class="text-sm">{{ $guest->nationality ?: '-' }}</dd>
        </div>
        <div class="md:col-span-2">
            <dt class="label">Alamat</dt>
            <dd class="text-sm">{{ $guest->address }}</dd>
        </div>
        <div>
            <dt class="label">Jumlah Tamu</dt>
            <dd class="text-sm">{{ $guest->guest_count }} orang</dd>
        </div>
        <div>
            <dt class="label">Kontak Darurat</dt>
            <dd class="text-sm">{{ $guest->emergency_contact_name }}</dd>
            <dd class="text-xs text-slate-400">{{ $guest->emergency_contact_phone }}</dd>
        </div>
        <div>
            <dt class="label">Dokumen Identitas</dt>
            <dd class="text-sm">
                @if ($guest->id_document_path)
                    <a href="{{ route('admin.files.download', ['path' => $guest->id_document_path]) }}" class="nav-link px-0 py-0 text-xs">Lihat dokumen</a>
                @else
                    Tidak ada
                @endif
            </dd>
        </div>
        <div>
            <dt class="label">Didaftarkan Oleh</dt>
            <dd class="text-sm">{{ $guest->creator?->name ?? 'Sistem' }}</dd>
        </div>
        <div class="md:col-span-3">
            <dt class="label">Catatan</dt>
            <dd class="text-sm">{{ $guest->notes ?: '-' }}</dd>
        </div>
    </dl>
</x-card>

<x-card class="mt-6" title="Riwayat Reservasi" subtitle="Reservasi terbaru yang dimiliki tamu ini">
    @if ($reservations->isEmpty())
        <x-empty-state title="Belum ada reservasi" description="Reservasi tamu akan tampil di sini setelah dibuat." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Reservasi</th>
                        <th>Kamar</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($reservations as $reservation)
                        <tr>
                            <td>
                                <a href="{{ route('admin.reservations.show', $reservation) }}" class="font-semibold text-gold-dark hover:underline">{{ $reservation->reservation_number }}</a>
                            </td>
                            <td>{{ $reservation->room?->room_number ?? '-' }}</td>
                            <td>{{ $reservation->check_in_date?->format('d M Y') }} — {{ $reservation->check_out_date?->format('d M Y') }}</td>
                            <td><x-badge :tone="str_replace('badge-', '', $reservation->status->badgeClass())" :text="$reservation->status->label()" /></td>
                            <td>Rp {{ number_format((float) $reservation->total_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-card>
@endsection
