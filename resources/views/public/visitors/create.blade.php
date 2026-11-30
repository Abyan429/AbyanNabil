@extends('layouts.guest')

@section('title', 'Daftar Kunjungan — '.config('app.name'))

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Daftar Kunjungan</h1>
    <p class="mt-2 text-sm text-slate-500">Isi data berikut untuk mendapatkan kartu kunjungan digital.</p>
</div>

<div class="mb-5"><x-alert type="info" message="Foto dan tanda tangan Anda disimpan secara privat dan hanya digunakan untuk keperluan kunjungan." /></div>

<form method="POST" action="{{ route('visitors.register.store') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf

    <x-card title="Identitas Pengunjung" subtitle="Data diri sesuai identitas yang berlaku">
        <div class="grid gap-5 md:grid-cols-2">
            <x-input-field name="full_name" label="Nama Lengkap" :required="true" placeholder="Nama lengkap pengunjung" autofocus />
            <x-input-field name="company" label="Perusahaan / Instansi" placeholder="Nama perusahaan (opsional)" />
            <x-input-field name="phone" label="Nomor Telepon" type="tel" :required="true" placeholder="081234567890" />
            <x-input-field name="email" label="Email" type="email" placeholder="nama@perusahaan.com" />
            <div>
                <label for="purpose_id" class="label">Tujuan Kunjungan <span class="text-red-500">*</span></label>
                <select id="purpose_id" name="purpose_id" required class="input @error('purpose_id') input-error @enderror">
                    <option value="">Pilih tujuan kunjungan</option>
                    @foreach ($purposes as $purpose)
                        <option value="{{ $purpose->id }}" @selected(old('purpose_id') == $purpose->id)>{{ $purpose->name }}</option>
                    @endforeach
                </select>
                @error('purpose_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="host_user_id" class="label">Tuan Rumah (Staf)</label>
                <select id="host_user_id" name="host_user_id" class="input @error('host_user_id') input-error @enderror">
                    <option value="">Pilih staf (opsional)</option>
                    @foreach ($hosts as $host)
                        <option value="{{ $host->id }}" @selected(old('host_user_id') == $host->id)>{{ $host->name }}{{ $host->email ? ' — '.$host->email : '' }}</option>
                    @endforeach
                </select>
                @error('host_user_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </x-card>

    <x-card title="Detail Tuan Rumah" subtitle="Orang yang akan Anda temui selama kunjungan">
        <div class="grid gap-5 md:grid-cols-2">
            <x-input-field name="host_name" label="Nama Tuan Rumah" :required="true" placeholder="Nama orang yang dituju" />
            <x-input-field name="host_email" label="Email Tuan Rumah" type="email" placeholder="nama@hotel.com" />
            <x-input-field name="host_phone" label="Telepon Tuan Rumah" type="tel" placeholder="081234567890" />
        </div>
    </x-card>

    <x-card title="Foto & Tanda Tangan" subtitle="Ambil foto langsung atau unggah dari perangkat Anda">
        <div class="grid gap-6 md:grid-cols-2">
            <div class="space-y-4">
                <x-input-field name="photo" label="Foto Pengunjung" type="file" accept="image/*" capture="environment" />
                <input type="hidden" name="photo_data" id="photo_data" value="{{ old('photo_data') }}">
                <div class="flex flex-wrap gap-2">
                    <button type="button" id="startCamera" class="btn-secondary">Aktifkan Kamera</button>
                    <button type="button" id="capturePhoto" class="btn-secondary">Ambil Foto</button>
                    <button type="button" id="stopCamera" class="btn-secondary">Matikan Kamera</button>
                </div>
                <video id="cameraPreview" class="hidden w-full rounded-xl bg-ink" autoplay playsinline muted></video>
                <img id="photoPreview" src="" alt="Pratinjau foto pengunjung" class="hidden w-full rounded-xl border border-slate-200">
                @error('photo') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('photo_data') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="signatureCanvas" class="label">Tanda Tangan Pengunjung</label>
                <canvas id="signatureCanvas" class="h-40 w-full touch-none rounded-xl border border-slate-200 bg-white"></canvas>
                <input type="hidden" name="signature_data" id="signature_data" value="{{ old('signature_data') }}">
                <button type="button" data-signature-clear class="btn-secondary mt-3">Hapus Tanda Tangan</button>
                @error('signature_data') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
    </x-card>

    <x-card title="Catatan Tambahan" subtitle="Informasi lain yang perlu diketahui (opsional)">
        <label for="notes" class="label">Catatan</label>
        <textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="Contoh: membawa peralatan kerja" class="input @error('notes') input-error @enderror">{{ old('notes') }}</textarea>
        @error('notes') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </x-card>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('home') }}" class="btn-secondary">Kembali</a>
        <button type="submit" class="btn-gold">Kirim Pendaftaran</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        window.initSignaturePad(document.getElementById('signatureCanvas'), document.getElementById('signature_data'));

        const video = document.getElementById('cameraPreview');
        const camera = window.initCamera(
            video,
            document.getElementById('photo_data'),
            document.getElementById('photoPreview'),
        );

        document.getElementById('startCamera')?.addEventListener('click', async () => {
            try {
                await camera.start();
                video.classList.remove('hidden');
            } catch (error) {
                window.alert(error.message || 'Kamera tidak dapat diaktifkan.');
            }
        });

        document.getElementById('capturePhoto')?.addEventListener('click', () => {
            camera.capture();
        });

        document.getElementById('stopCamera')?.addEventListener('click', () => {
            camera.stop();
            video.classList.add('hidden');
        });
    });
</script>
@endpush
