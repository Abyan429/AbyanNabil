@extends('layouts.guest')

@section('title', 'Selamat Datang — '.config('app.name'))

@section('content')
<div class="relative isolate overflow-hidden rounded-3xl bg-ink px-6 py-12 text-white sm:px-12 sm:py-16">
    <img
        src="{{ asset('images/hero-visit.avif') }}"
        alt=""
        aria-hidden="true"
        class="absolute inset-0 -z-10 h-full w-full object-cover"
    >
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ocean-dark/90 via-ocean-dark/70 to-clay/40"></div>
    <div class="absolute -right-20 -top-24 -z-10 h-80 w-80 rounded-full bg-gold/30 blur-3xl"></div>
    <div class="relative max-w-3xl">
        <x-badge tone="info" text="Visitor Experience" />
        <h1 class="mt-5 text-3xl font-semibold leading-tight tracking-tight sm:text-5xl">
            Kunjungan ke hotel tanpa antre, tanpa kertas.
        </h1>
        <p class="mt-5 max-w-2xl text-sm leading-relaxed text-slate-300 sm:text-base">
            Daftar kunjungan Anda, terima kartu digital, dan lakukan check-out hanya dengan satu tautan.
            Semua proses tercatat rapi untuk keamanan dan kenyamanan Anda.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('visitors.register') }}" class="btn-gold">Daftar Kunjungan</a>
            <a href="{{ route('visitors.checkout') }}" class="btn border border-white/20 text-white hover:bg-white/10">Check-out Pengunjung</a>
        </div>
    </div>
</div>

<div class="mt-6 grid gap-4 sm:grid-cols-3">
    <x-card title="01 · Isi Data" subtitle="Lengkapi identitas dan tujuan kunjungan">
        <p class="text-sm leading-relaxed text-slate-500">Unggah foto, gunakan kamera, atau ambil tanda tangan langsung dari perangkat Anda.</p>
    </x-card>
    <x-card title="02 · Terima Kartu" subtitle="Kartu kunjungan digital">
        <p class="text-sm leading-relaxed text-slate-500">Simpan atau cetak kartu Anda. Tunjukkan kartu atau nomor kunjungan kepada resepsionis saat tiba.</p>
    </x-card>
    <x-card title="03 · Check-out" subtitle="Selesaikan kunjungan dengan mudah">
        <p class="text-sm leading-relaxed text-slate-500">Masukkan token kartu atau nomor kunjungan untuk mencatat waktu pulang Anda.</p>
    </x-card>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <x-card title="Cepat & Paperless" subtitle="Proses pendaftaran singkat">
        <p class="text-sm leading-relaxed text-slate-500">Formulir adaptif dapat diisi dari ponsel maupun komputer tanpa perlu mencetak formulir.</p>
    </x-card>
    <x-card title="Aman & Terlacak" subtitle="Setiap langkah tercatat">
        <p class="text-sm leading-relaxed text-slate-500">Riwayat kunjungan dan status kartu tersimpan untuk keperluan keamanan hotel.</p>
    </x-card>
    <x-card title="Notifikasi Otomatis" subtitle="Tuan rumah tetap informasi">
        <p class="text-sm leading-relaxed text-slate-500">Detail kunjungan dapat dikirim kepada staf atau tuan rumah yang dituju.</p>
    </x-card>
</div>

<x-card class="mt-6" title="Tujuan Kunjungan" subtitle="Kategori yang tersedia saat ini">
    @if ($purposes->isEmpty())
        <x-empty-state
            title="Belum ada tujuan kunjungan"
            description="Tujuan kunjungan akan ditampilkan setelah tersedia melalui panel administrator."
        />
    @else
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($purposes as $purpose)
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <x-badge tone="info" text="Aktif" />
                    <p class="mt-3 font-semibold text-ink">{{ $purpose->name }}</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-500">{{ $purpose->description ?: 'Kategori kunjungan' }}</p>
                </div>
            @endforeach
        </div>
    @endif
</x-card>

<div class="mt-6 flex flex-col items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white px-6 py-8 text-center sm:flex-row sm:text-left">
    <div>
        <p class="section-title">Siap melakukan kunjungan?</p>
        <p class="mt-1 text-sm text-slate-500">Pendaftaran hanya membutuhkan beberapa langkah singkat.</p>
    </div>
    <div class="flex flex-wrap justify-center gap-3">
        <a href="{{ route('visitors.register') }}" class="btn-primary">Mulai Daftar</a>
        <a href="{{ route('visitors.checkout') }}" class="btn-secondary">Sudah punya kartu?</a>
    </div>
</div>
@endsection
