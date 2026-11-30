@extends('layouts.guest')

@section('title', 'Check-out Pengunjung — '.config('app.name'))

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Check-out Pengunjung</h1>
        <p class="mt-2 text-sm text-slate-500">Masukkan token dari kartu kunjungan atau nomor kunjungan Anda.</p>
    </div>

    <div class="mb-5"><x-alert type="info" message="Cukup isi salah satu: token kartu atau nomor kunjungan. Jika keduanya diisi, datanya harus cocok." /></div>

    <x-card title="Data Kunjungan" subtitle="Verifikasi identitas kunjungan Anda">
        <form method="POST" action="{{ route('visitors.checkout.store') }}" class="space-y-5">
            @csrf
            <x-input-field name="token" label="Token Kartu Kunjungan" placeholder="Tempel token dari kartu kunjungan" autocomplete="off" />
            <div class="flex items-center gap-3">
                <span class="h-px flex-1 bg-slate-200"></span>
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-400">atau</span>
                <span class="h-px flex-1 bg-slate-200"></span>
            </div>
            <x-input-field name="visit_number" label="Nomor Kunjungan" placeholder="Contoh: VIS-20261130-ABC123" autocomplete="off" />

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <a href="{{ route('home') }}" class="btn-secondary">Kembali</a>
                <button type="submit" class="btn-gold">Proses Check-out</button>
            </div>
        </form>
    </x-card>

    <p class="mt-6 text-center text-xs text-slate-400">Butuh kartu kunjungan? <a href="{{ route('visitors.register') }}" class="font-semibold text-gold-dark hover:underline">Daftar kunjungan baru</a></p>
</div>
@endsection
