@extends('layouts.app')

@section('title', 'Verifikasi Keamanan')
@section('heading', 'Verifikasi Keamanan')

@section('content')
<div class="mb-6">
    <p class="text-sm text-slate-500">Verifikasi kartu kunjungan dengan memasukkan token kartu atau nomor kunjungan.</p>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <x-card class="xl:col-span-2" title="Formulir Verifikasi" subtitle="Pilih aksi check-in atau check-out sebelum memverifikasi">
        <form method="POST" action="{{ route('admin.security.verify') }}" class="space-y-5">
            @csrf
            <x-input-field label="Token Kartu" name="token" :value="old('token')" placeholder="Tempel token dari kartu kunjungan" />
            <x-input-field label="Nomor Kunjungan" name="visit_number" :value="old('visit_number')" placeholder="Contoh: VIS-20261130-ABC123" />
            <div>
                <span class="label">Aksi Verifikasi <span class="text-red-500">*</span></span>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" name="action" value="check_in" class="h-4 w-4 accent-[#c6a56b]" @checked(old('action', 'check_in') === 'check_in')>
                        Check-in
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" name="action" value="check_out" class="h-4 w-4 accent-[#c6a56b]" @checked(old('action') === 'check_out')>
                        Check-out
                    </label>
                </div>
                @error('action')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-gold">Verifikasi Sekarang</button>
        </form>
    </x-card>

    <div class="space-y-6">
        <x-card title="Hasil Verifikasi" subtitle="Detail kunjungan dari verifikasi terakhir">
            @if (session('verification_result'))
                @php($result = session('verification_result'))
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="label">Nomor Kunjungan</dt>
                        <dd class="font-semibold text-ink">{{ $result['visit_number'] }}</dd>
                    </div>
                    <div>
                        <dt class="label">Nama Pengunjung</dt>
                        <dd>{{ $result['full_name'] }}</dd>
                    </div>
                    <div>
                        <dt class="label">Perusahaan</dt>
                        <dd>{{ $result['company'] ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="label">Keperluan</dt>
                        <dd>{{ $result['purpose'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="label">Tujuan</dt>
                        <dd>{{ $result['host_name'] }}</dd>
                    </div>
                    <div>
                        <dt class="label">Aksi</dt>
                        <dd>{{ $result['action'] === 'check_in' ? 'Check-in' : 'Check-out' }}</dd>
                    </div>
                    <div>
                        <dt class="label">Status Saat Ini</dt>
                        <dd>{{ $result['status'] }}</dd>
                    </div>
                    <div>
                        <dt class="label">Waktu Check-in</dt>
                        <dd>{{ $result['checked_in_at'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="label">Waktu Check-out</dt>
                        <dd>{{ $result['checked_out_at'] ?? '-' }}</dd>
                    </div>
                </dl>
            @else
                <x-alert type="info" message="Belum ada verifikasi. Masukkan token kartu atau nomor kunjungan untuk mulai memverifikasi." />
            @endif
        </x-card>

        <x-card title="Catatan Keamanan">
            <x-alert type="warning" message="Verifikasi hanya berlaku untuk kunjungan hari ini atau pengunjung yang masih berada di hotel." />
        </x-card>
    </div>
</div>
@endsection
