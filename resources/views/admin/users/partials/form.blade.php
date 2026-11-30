@php($isEdit = $user->exists)

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="grid gap-4 md:grid-cols-2">
        <x-input-field label="Nama Lengkap" name="name" :value="$user->name" :required="true" placeholder="Nama staf" />
        <x-input-field label="Email" name="email" type="email" :value="$user->email" :required="true" placeholder="nama@hotel.com" />
        <x-input-field label="Nomor Telepon" name="phone" :value="$user->phone" placeholder="08xxxxxxxxxx" />
        <div>
            <label class="label" for="role">Peran <span class="text-red-500">*</span></label>
            <select id="role" name="role" class="input @error('role') input-error @enderror" required>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(old('role', $user->role?->value ?? 'receptionist') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('role')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <x-input-field label="Password" name="password" type="password" :required="! $isEdit" placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" />
        <x-input-field label="Konfirmasi Password" name="password_confirmation" type="password" :required="! $isEdit" placeholder="Ulangi password" />
    </div>

    <div>
        <input type="hidden" name="is_active" value="0">
        <label class="flex items-center gap-3 text-sm text-ink">
            <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-slate-300 text-gold-dark" @checked((bool) old('is_active', $user->is_active ?? true))>
            Akun aktif
        </label>
        @error('is_active')
            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <button type="submit" class="btn-gold">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pengguna' }}</button>
        <a href="{{ $isEdit ? route('admin.users.show', $user) : route('admin.users.index') }}" class="btn-secondary">Batal</a>
    </div>
</form>
