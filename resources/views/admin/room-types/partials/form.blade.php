@php
    $isEdit = $roomType->exists;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nama Tipe" name="name" :value="$roomType->name" :required="true" placeholder="Contoh: Deluxe" />
        <x-input-field label="Slug" name="slug" :value="$roomType->slug" placeholder="Otomatis dari nama bila kosong" />
        <x-input-field label="Harga Dasar" name="base_price" type="number" :value="$roomType->base_price" :required="true" min="0" step="0.01" />
        <x-input-field label="Kapasitas Maksimal" name="max_capacity" type="number" :value="$roomType->max_capacity" :required="true" min="1" max="20" />
    </div>

    <div>
        <label class="label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3" class="input @error('description') input-error @enderror" placeholder="Deskripsi tipe kamar">{{ old('description', $roomType->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex items-center gap-2 text-sm text-ink">
        <input type="hidden" name="is_active" value="0" />
        <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300" @checked(old('is_active', $roomType->is_active)) />
        <span>Tipe aktif</span>
    </label>
    @error('is_active')
        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
    @enderror

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tipe' }}</button>
        <a href="{{ route('admin.room-types.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
