@php
    $isEdit = $room->exists;
    $selectedFacilities = old('facilities', $isEdit ? $room->facilities->pluck('id')->all() : []);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6" enctype="multipart/form-data">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nomor Kamar" name="room_number" :value="$room->room_number" :required="true" placeholder="Contoh: 101" />
        <div>
            <label class="label" for="room_type_id">Tipe Kamar <span class="text-red-500">*</span></label>
            <select id="room_type_id" name="room_type_id" class="input @error('room_type_id') input-error @enderror" required>
                <option value="">Pilih tipe kamar</option>
                @foreach ($roomTypes as $roomType)
                    <option value="{{ $roomType->id }}" @selected((string) old('room_type_id', $room->room_type_id) === (string) $roomType->id)>{{ $roomType->name }}</option>
                @endforeach
            </select>
            @error('room_type_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-input-field label="Lantai" name="floor" type="number" :value="$room->floor" min="0" max="200" />
        <x-input-field label="Kapasitas" name="capacity" type="number" :value="$room->capacity" :required="true" min="1" max="20" />
        <x-input-field label="Harga per Malam" name="price_per_night" type="number" :value="$room->price_per_night" :required="true" min="0" step="0.01" />
        <div>
            <label class="label" for="status">Status <span class="text-red-500">*</span></label>
            <select id="status" name="status" class="input @error('status') input-error @enderror" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected(old('status', $room->status?->value) === $status['value'])>{{ $status['label'] }}</option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-input-field label="Foto Kamar" name="image" type="file" accept="image/*" />
    </div>

    <div>
        <label class="label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="3" class="input @error('description') input-error @enderror" placeholder="Deskripsi kamar">{{ old('description', $room->description) }}</textarea>
        @error('description')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <p class="label">Fasilitas Kamar</p>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($facilities as $facility)
                <label class="flex items-center gap-2 text-sm text-ink">
                    <input type="checkbox" name="facilities[]" value="{{ $facility->id }}" class="rounded border-slate-300" @checked(in_array($facility->id, $selectedFacilities)) />
                    <span>{{ $facility->name }}</span>
                </label>
            @endforeach
        </div>
        @error('facilities')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
        @error('facilities.*')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    @if ($isEdit && $room->images->isNotEmpty())
        <x-alert type="info" :message="'Foto utama saat ini: '.$room->images->where('is_primary', true)->first()?->path" />
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kamar' }}</button>
        <a href="{{ $isEdit ? route('admin.rooms.show', $room) : route('admin.rooms.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
