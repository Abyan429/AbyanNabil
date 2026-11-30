@php
    $isEdit = $guest->exists;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" enctype="multipart/form-data">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nama Lengkap" name="full_name" :value="$guest->full_name" :required="true" placeholder="Nama lengkap tamu" />
        <div>
            <label class="label" for="identity_type">Jenis Identitas <span class="text-red-500">*</span></label>
            <select id="identity_type" name="identity_type" class="input @error('identity_type') input-error @enderror" required>
                <option value="">Pilih identitas</option>
                @foreach ($identityTypes as $identityType)
                    <option value="{{ $identityType }}" @selected(old('identity_type', $guest->identity_type) === $identityType)>{{ $identityType }}</option>
                @endforeach
            </select>
            @error('identity_type')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-input-field label="Nomor Identitas" name="identity_number" :value="$guest->identity_number" :required="true" placeholder="Nomor KTP, paspor, atau SIM" />
        <x-input-field label="Nomor Telepon" name="phone" :value="$guest->phone" :required="true" placeholder="08xxxxxxxxxx" />
        <x-input-field label="Email" name="email" type="email" :value="$guest->email" placeholder="Opsional" />
        <x-input-field label="Kebangsaan" name="nationality" :value="$guest->nationality" placeholder="Indonesia" />
        <x-input-field label="Kontak Darurat (Nama)" name="emergency_contact_name" :value="$guest->emergency_contact_name" :required="true" placeholder="Nama kontak darurat" />
        <x-input-field label="Kontak Darurat (Telepon)" name="emergency_contact_phone" :value="$guest->emergency_contact_phone" :required="true" placeholder="08xxxxxxxxxx" />
        <x-input-field label="Jumlah Tamu" name="guest_count" type="number" :value="$guest->guest_count" :required="true" min="1" max="20" />
        <x-input-field label="Dokumen Identitas" name="id_document" type="file" accept="image/*" />
    </div>

    <div>
        <label class="label" for="address">Alamat <span class="text-red-500">*</span></label>
        <textarea id="address" name="address" rows="3" class="input @error('address') input-error @enderror" placeholder="Alamat lengkap tamu">{{ old('address', $guest->address) }}</textarea>
        @error('address')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="label" for="notes">Catatan</label>
        <textarea id="notes" name="notes" rows="3" class="input @error('notes') input-error @enderror" placeholder="Catatan tambahan">{{ old('notes', $guest->notes) }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if ($guest->id_document_path)
        <div class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-800">
            Dokumen identitas tersimpan.
            <a href="{{ route('admin.files.download', ['path' => $guest->id_document_path]) }}" class="font-semibold underline">Lihat dokumen</a>.
            Unggah file baru untuk menggantinya.
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Tamu' }}</button>
        <a href="{{ $isEdit ? route('admin.guests.show', $guest) : route('admin.guests.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
