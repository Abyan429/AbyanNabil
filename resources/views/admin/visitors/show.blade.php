@extends('layouts.app')

@section('title', 'Detail Pengunjung')
@section('heading', 'Detail Pengunjung')

@section('content')
@php
    $tone = str_replace('badge-', '', $visitor->status->badgeClass());
@endphp

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-3">
        <a href="{{ route('admin.visitors.index') }}" class="btn-secondary">← Kembali</a>
        <span class="text-sm font-semibold text-gold-dark">{{ $visitor->visit_number }}</span>
        <x-badge :tone="$tone" :text="$visitor->status->label()" />
    </div>
    @can('update', $visitor)
        <a href="{{ route('admin.visitors.edit', $visitor) }}" class="btn-primary">Edit Data</a>
    @endcan
</div>

<x-card title="Aksi Kunjungan" subtitle="Perbarui status kehadiran pengunjung">
    <div class="flex flex-wrap items-center gap-3">
        @can('checkIn', $visitor)
            @if ($visitor->status->value === 'pending')
                <form method="POST" action="{{ route('admin.visitors.check-in', $visitor) }}">
                    @csrf
                    <button type="submit" class="btn-gold">Lakukan Check-in</button>
                </form>
            @endif
        @endcan
        @can('checkOut', $visitor)
            @if ($visitor->status->value === 'checked_in')
                <form method="POST" action="{{ route('admin.visitors.check-out', $visitor) }}">
                    @csrf
                    <button type="submit" class="btn-primary">Lakukan Check-out</button>
                </form>
            @endif
        @endcan
        <a href="{{ route('admin.security.index') }}" class="btn-secondary">Verifikasi di Security</a>
        @can('delete', $visitor)
            <x-confirm-modal
                id="delete-visitor-detail"
                title="Hapus Pengunjung"
                :message="'Hapus data '.$visitor->full_name.'? Data yang dihapus tidak dapat dikembalikan.'"
                trigger="Hapus Pengunjung"
            >
                <form method="POST" action="{{ route('admin.visitors.destroy', $visitor) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Ya, Hapus</button>
                </form>
            </x-confirm-modal>
        @endcan
    </div>
</x-card>

<x-card class="mt-6" title="Identitas Kunjungan" subtitle="Data pendaftaran dan tujuan kunjungan">
    <dl class="grid gap-x-8 gap-y-5 md:grid-cols-3">
        <div>
            <dt class="label">Nama Lengkap</dt>
            <dd class="text-sm font-medium text-ink">{{ $visitor->full_name }}</dd>
        </div>
        <div>
            <dt class="label">Perusahaan / Instansi</dt>
            <dd class="text-sm">{{ $visitor->company ?: '-' }}</dd>
        </div>
        <div>
            <dt class="label">Keperluan</dt>
            <dd class="text-sm">{{ $visitor->purpose?->name ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Nomor Telepon</dt>
            <dd class="text-sm">{{ $visitor->phone }}</dd>
        </div>
        <div>
            <dt class="label">Email</dt>
            <dd class="text-sm">{{ $visitor->email ?: '-' }}</dd>
        </div>
        <div>
            <dt class="label">Tujuan / Host</dt>
            <dd class="text-sm">{{ $visitor->host_name }}</dd>
            @if ($visitor->host)
                <dd class="text-xs text-slate-400">Staf: {{ $visitor->host->name }}</dd>
            @endif
        </div>
        <div>
            <dt class="label">Jadwal Kunjungan</dt>
            <dd class="text-sm">{{ $visitor->scheduled_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Check-in</dt>
            <dd class="text-sm">{{ $visitor->checked_in_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Check-out</dt>
            <dd class="text-sm">{{ $visitor->checked_out_at?->format('d M Y H:i') ?? '-' }}</dd>
        </div>
        <div>
            <dt class="label">Durasi Kunjungan</dt>
            <dd class="text-sm">{{ $visitor->durationInMinutes() !== null ? $visitor->durationInMinutes().' menit' : '-' }}</dd>
        </div>
        <div>
            <dt class="label">Didaftarkan Oleh</dt>
            <dd class="text-sm">{{ $visitor->creator?->name ?? 'Pendaftaran mandiri' }}</dd>
        </div>
        <div>
            <dt class="label">Foto / Tanda Tangan</dt>
            <dd class="text-sm">
                @if ($visitor->photo_path)
                    <a href="{{ route('admin.files.download', ['path' => $visitor->photo_path]) }}" class="nav-link px-0 py-0 text-xs">Lihat foto</a>
                @else
                    Tanpa foto
                @endif
                ·
                @if ($visitor->signature_path)
                    <a href="{{ route('admin.files.download', ['path' => $visitor->signature_path]) }}" class="nav-link px-0 py-0 text-xs">Lihat tanda tangan</a>
                @else
                    Tanpa tanda tangan
                @endif
            </dd>
        </div>
        <div class="md:col-span-3">
            <dt class="label">Catatan</dt>
            <dd class="text-sm">{{ $visitor->notes ?: '-' }}</dd>
        </div>
    </dl>
</x-card>

@if ($visitor->pass)
    <x-card class="mt-6" title="Kartu Kunjungan" subtitle="Gunakan kartu ini untuk verifikasi di resepsionis atau security">
        <div class="flex flex-wrap items-center gap-4">
            <x-badge :tone="$visitor->pass->expires_at?->isPast() ? 'danger' : 'success'" :text="$visitor->pass->expires_at?->isPast() ? 'Kedaluwarsa' : 'Berlaku'" />
            <p class="text-sm text-slate-500">Diterbitkan {{ $visitor->pass->issued_at?->format('d M Y H:i') }} · Berlaku sampai {{ $visitor->pass->expires_at?->format('d M Y H:i') }}</p>
            <a href="{{ route('visitors.pass', $visitor->pass->token) }}" target="_blank" class="btn-primary">Buka Kartu Kunjungan</a>
            <a href="{{ route('visitors.pass.print', $visitor->pass->token) }}" target="_blank" class="btn-secondary">Cetak Kartu</a>
        </div>
    </x-card>
@else
    <x-card class="mt-6">
        <x-alert type="info" message="Kartu kunjungan belum diterbitkan untuk kunjungan ini." />
    </x-card>
@endif

<x-card class="mt-6" title="Riwayat Aktivitas" subtitle="Jejak perubahan status kunjungan">
    @php
        $eventLabels = [
            'registered' => 'Pendaftaran',
            'checked_in' => 'Check-in',
            'checked_out' => 'Check-out',
        ];
    @endphp
    @if ($logs->isEmpty())
        <x-empty-state title="Belum ada aktivitas" description="Riwayat kunjungan akan tampil setelah ada perubahan status." />
    @else
        <ol class="relative space-y-5 border-l border-slate-200 pl-6">
            @foreach ($logs as $log)
                <li class="relative">
                    <span class="absolute -left-[1.85rem] top-1 h-3 w-3 rounded-full bg-gold ring-4 ring-canvas"></span>
                    <p class="text-sm font-semibold text-ink">{{ $eventLabels[$log->event] ?? $log->event }}</p>
                    <p class="mt-0.5 text-xs text-slate-400">
                        {{ $log->created_at?->format('d M Y H:i') }}
                        @if ($log->actor)
                            · oleh {{ $log->actor->name }}
                        @endif
                    </p>
                </li>
            @endforeach
        </ol>
    @endif
</x-card>
@endsection
