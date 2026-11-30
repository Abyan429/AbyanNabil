@php
    $isEdit = $facility->exists;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nama Fasilitas" name="name" :value="$facility->name" :required="true" placeholder="Contoh: Wi-Fi" />
        <x-input-field label="Ikon" name="icon" :value="$facility->icon" placeholder="Opsional, contoh: wifi" />
    </div>

    <div>
        <label class="label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3" class="input @error('description') input-error @enderror" placeholder="Deskripsi fasilitas">{{ old('description', $facility->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Fasilitas' }}</button>
        <a href="{{ route('admin.facilities.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
