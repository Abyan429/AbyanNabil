@extends('layouts.app')

@section('title', 'Konfigurasi Hotel')
@section('heading', 'Konfigurasi Hotel')

@section('content')
<div class="mb-6">
    <p class="text-sm text-slate-500">Kelola nilai konfigurasi hotel. Menyimpan kunci yang sudah ada akan memperbarui nilainya.</p>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <x-card class="xl:col-span-1" title="Tambah / Perbarui" subtitle="Nilai dapat diakses melalui HotelSetting::value()">
        <div class="mb-4">
            <x-alert type="info" message="Gunakan kunci yang sudah ada untuk memperbarui pengaturan tanpa membuat data ganda." />
        </div>
        <form method="POST" action="{{ route('admin.settings.store') }}" class="space-y-4">
            @csrf
            <x-input-field label="Kunci" name="key" :required="true" placeholder="misal: hotel_name" />
            <div>
                <label class="label" for="value">Nilai</label>
                <textarea id="value" name="value" rows="3" class="input @error('value') input-error @enderror" placeholder="Nilai pengaturan">{{ old('value') }}</textarea>
                @error('value')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <x-input-field label="Grup" name="group" :required="true" placeholder="misal: general" :value="old('group', 'general')" />
            <div>
                <label class="label" for="type">Tipe Nilai <span class="text-red-500">*</span></label>
                <select id="type" name="type" class="input @error('type') input-error @enderror" required>
                    @foreach ($types as $value => $label)
                        <option value="{{ $value }}" @selected(old('type', 'string') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="btn-gold">Simpan Pengaturan</button>
        </form>
    </x-card>

    <x-card class="xl:col-span-2" title="Daftar Pengaturan" :subtitle="'Tersimpan '.$settings->count().' pengaturan'">
        @if ($settings->isEmpty())
            <x-empty-state title="Belum ada pengaturan" description="Tambahkan pengaturan pertama untuk mengisi konfigurasi hotel." />
        @else
            <div class="space-y-6">
                @foreach ($groups as $group => $items)
                    <div>
                        <p class="section-title mb-3 text-sm">{{ $group }}</p>
                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Kunci</th>
                                        <th>Nilai</th>
                                        <th>Tipe</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($items as $setting)
                                        <tr>
                                            <td><code class="rounded bg-slate-100 px-2 py-1 text-xs">{{ $setting->key }}</code></td>
                                            <td class="max-w-md break-words">{{ $setting->value ?: '-' }}</td>
                                            <td><x-badge tone="info" :text="$types[$setting->type] ?? $setting->type" /></td>
                                            <td>
                                                <x-confirm-modal
                                                    :id="'delete-setting-'.$setting->id"
                                                    title="Hapus Pengaturan"
                                                    :message="'Hapus pengaturan '.$setting->key.'? Tindakan ini tidak dapat dibatalkan.'"
                                                    trigger="Hapus"
                                                >
                                                    <form method="POST" action="{{ route('admin.settings.destroy', $setting) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn-danger">Ya, Hapus</button>
                                                    </form>
                                                </x-confirm-modal>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </x-card>
</div>
@endsection
