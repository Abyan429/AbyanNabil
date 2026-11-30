@php
    $isEdit = $reservation->exists;
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="label" for="hotel_guest_id">Tamu <span class="text-red-500">*</span></label>
            <select id="hotel_guest_id" name="hotel_guest_id" class="input @error('hotel_guest_id') input-error @enderror" required>
                <option value="">Pilih tamu</option>
                @foreach ($guests as $guest)
                    <option value="{{ $guest->id }}" @selected((string) old('hotel_guest_id', $reservation->hotel_guest_id) === (string) $guest->id)>{{ $guest->full_name }} · {{ $guest->phone }}</option>
                @endforeach
            </select>
            @error('hotel_guest_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label class="label" for="room_id">Kamar <span class="text-red-500">*</span></label>
            <select id="room_id" name="room_id" class="input @error('room_id') input-error @enderror" required>
                <option value="">Pilih kamar</option>
                @foreach ($rooms as $room)
                    <option value="{{ $room->id }}" @selected((string) old('room_id', $reservation->room_id) === (string) $room->id)>
                        {{ $room->room_number }} · {{ $room->type?->name ?? '-' }} · Rp {{ number_format((float) $room->price_per_night, 0, ',', '.') }}
                    </option>
                @endforeach
            </select>
            @error('room_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-input-field label="Tanggal Check-in" name="check_in_date" type="date" :value="old('check_in_date', $reservation->check_in_date?->format('Y-m-d'))" :required="true" />
        <x-input-field label="Tanggal Check-out" name="check_out_date" type="date" :value="old('check_out_date', $reservation->check_out_date?->format('Y-m-d'))" :required="true" />
        <x-input-field label="Jumlah Tamu" name="guest_count" type="number" :value="$reservation->guest_count" :required="true" min="1" max="20" />
        @if ($isEdit)
            <div>
                <label class="label" for="status">Status Reservasi</label>
                <select id="status" name="status" class="input @error('status') input-error @enderror">
                    <option value="">Pertahankan status</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status['value'] }}" @selected(old('status', $reservation->status?->value) === $status['value'])>{{ $status['label'] }}</option>
                    @endforeach
                </select>
                @error('status')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        @endif
    </div>

    <div>
        <label class="label" for="notes">Catatan</label>
        <textarea id="notes" name="notes" rows="3" class="input @error('notes') input-error @enderror" placeholder="Catatan reservasi">{{ old('notes', $reservation->notes) }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <x-alert type="info" message="Total tagihan dan jumlah malam dihitung otomatis dari kamar serta tanggal yang dipilih." />

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Buat Reservasi' }}</button>
        <a href="{{ $isEdit ? route('admin.reservations.show', $reservation) : route('admin.reservations.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
