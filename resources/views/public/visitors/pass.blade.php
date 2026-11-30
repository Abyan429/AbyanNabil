@extends('layouts.guest')

@section('title', ($print ? 'Cetak Kartu Kunjungan' : 'Kartu Kunjungan').' — '.config('app.name'))

@section('content')
<div class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 no-print">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ $print ? 'Cetak Kartu Kunjungan' : 'Kartu Kunjungan Digital' }}</h1>
            <p class="mt-2 text-sm text-slate-500">Tunjukkan kartu ini kepada resepsionis saat kunjungan.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @if ($print)
                <button type="button" onclick="window.print()" class="btn-primary">Cetak Ulang</button>
                <a href="{{ route('visitors.pass', $token) }}" class="btn-secondary">Lihat Kartu</a>
            @else
                <a href="{{ route('visitors.pass.print', $token) }}" class="btn-primary">Cetak Kartu</a>
                <a href="{{ route('visitors.checkout') }}" class="btn-secondary">Check-out</a>
            @endif
        </div>
    </div>

    @if ($isExpired)
        <x-alert type="warning" message="Kartu kunjungan ini sudah kedaluwarsa. Silakan daftar ulang atau hubungi resepsionis untuk bantuan." />
    @endif

    <x-card title="Kartu Kunjungan" :subtitle="$visitor->visit_number">
        <x-slot:actions>
            <x-badge :tone="$statusTone" :text="$visitor->status->label()" />
        </x-slot:actions>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <p class="label">Nomor Kunjungan</p>
                <p class="font-semibold text-ink">{{ $visitor->visit_number }}</p>
            </div>
            <div>
                <p class="label">Nama Pengunjung</p>
                <p class="font-semibold text-ink">{{ $visitor->full_name }}</p>
            </div>
            <div>
                <p class="label">Perusahaan / Instansi</p>
                <p class="text-sm text-slate-600">{{ $visitor->company ?: '-' }}</p>
            </div>
            <div>
                <p class="label">Tujuan Kunjungan</p>
                <p class="text-sm text-slate-600">{{ $visitor->purpose?->name ?? '-' }}</p>
            </div>
            <div>
                <p class="label">Tuan Rumah</p>
                <p class="text-sm text-slate-600">{{ $visitor->host_name }}</p>
                @if ($visitor->host)
                    <p class="text-xs text-slate-400">Staf: {{ $visitor->host->name }}</p>
                @endif
            </div>
            <div>
                <p class="label">Status</p>
                <x-badge :tone="$statusTone" :text="$visitor->status->label()" />
            </div>
        </div>
    </x-card>

    <x-card title="Detail Waktu" subtitle="Periode berlaku kartu dan jadwal kunjungan">
        <div class="grid gap-5 sm:grid-cols-3">
            <div>
                <p class="label">Diterbitkan</p>
                <p class="text-sm text-slate-600">{{ $pass->issued_at?->format('d M Y H:i') ?? '-' }}</p>
            </div>
            <div>
                <p class="label">Berlaku Hingga</p>
                <p class="text-sm text-slate-600">{{ $pass->expires_at?->format('d M Y H:i') ?? 'Tidak ditentukan' }}</p>
                @if ($isExpired)
                    <x-badge tone="danger" text="Kedaluwarsa" />
                @else
                    <x-badge tone="success" text="Masih Berlaku" />
                @endif
            </div>
            <div>
                <p class="label">Jadwal Kunjungan</p>
                <p class="text-sm text-slate-600">{{ $visitor->scheduled_at?->format('d M Y H:i') ?? '-' }}</p>
            </div>
            <div>
                <p class="label">Check-in</p>
                <p class="text-sm text-slate-600">{{ $visitor->checked_in_at?->format('d M Y H:i') ?? '-' }}</p>
            </div>
            <div>
                <p class="label">Check-out</p>
                <p class="text-sm text-slate-600">{{ $visitor->checked_out_at?->format('d M Y H:i') ?? '-' }}</p>
            </div>
            <div>
                <p class="label">Durasi Kunjungan</p>
                <p class="text-sm text-slate-600">{{ $visitor->durationInMinutes() !== null ? $visitor->durationInMinutes().' menit' : '-' }}</p>
            </div>
        </div>
    </x-card>

    <x-card title="Kontak & Catatan" subtitle="Informasi pendukung kunjungan">
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <p class="label">Telepon</p>
                <p class="text-sm text-slate-600">{{ $visitor->phone }}</p>
            </div>
            <div>
                <p class="label">Email</p>
                <p class="text-sm text-slate-600">{{ $visitor->email ?: '-' }}</p>
            </div>
        </div>
        <div class="mt-5 border-t border-slate-100 pt-5">
            <p class="label">Catatan</p>
            @if ($visitor->notes)
                <p class="text-sm leading-relaxed text-slate-600">{{ $visitor->notes }}</p>
            @else
                <x-empty-state title="Tidak ada catatan" description="Tidak ada catatan tambahan untuk kunjungan ini." />
            @endif
        </div>
    </x-card>

    <div class="flex flex-wrap justify-center gap-3 no-print">
        <a href="{{ route('home') }}" class="btn-secondary">Kembali ke Beranda</a>
        <a href="{{ route('visitors.register') }}" class="btn-secondary">Daftar Kunjungan Baru</a>
    </div>
</div>
@endsection

@push('styles')
<style>
    @media print {
        main {
            padding: 0 !important;
        }

        .card {
            box-shadow: none !important;
            border-color: #cbd5e1 !important;
            break-inside: avoid;
        }
    }
</style>
@endpush
