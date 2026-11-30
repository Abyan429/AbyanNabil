@php($isEdit = $purpose->exists)

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nama Keperluan" name="name" :value="$purpose->name" :required="true" placeholder="Contoh: Rapat Bisnis" />
        @if ($isEdit)
            <div>
                <label class="label" for="slug-display">Slug</label>
                <p id="slug-display" class="input bg-slate-50 text-slate-500">{{ $purpose->slug }}</p>
                <p class="mt-1.5 text-xs text-slate-400">Slug tidak dapat diubah setelah dibuat.</p>
            </div>
        @else
            <x-input-field label="Slug" name="slug" :value="$purpose->slug" placeholder="Opsional, dibuat dari nama" />
        @endif
    </div>

    <div>
        <label class="label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3" class="input @error('description') input-error @enderror" placeholder="Keterangan tambahan">{{ old('description', $purpose->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-3 text-sm text-ink">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-gold-dark" @checked((bool) old('is_active', $purpose->is_active ?? true))>
            Aktif digunakan
        </label>
        @error('is_active')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Keperluan' }}</button>
        <a href="{{ route('admin.purposes.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
