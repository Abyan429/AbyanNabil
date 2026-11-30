@extends('layouts.app')

@section('title', 'Pengguna & Staf')
@section('heading', 'Pengguna & Staf')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola akun staf, peran, dan status akses ke sistem.</p>
    @can('create', \App\Models\User::class)
        <a href="{{ route('admin.users.create') }}" class="btn-gold">+ Tambah Pengguna</a>
    @endcan
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Akun" :value="$metrics['total']" icon="♧" tone="gold" />
    <x-stat-card label="Aktif" :value="$metrics['active']" icon="✓" tone="success" />
    <x-stat-card label="Staf Operasional" :value="$metrics['staff']" icon="◎" tone="ink" />
    <x-stat-card label="Super Admin" :value="$metrics['super_admins']" icon="★" tone="warning" />
</div>

<x-card class="mt-6" title="Filter Pengguna" subtitle="Cari akun berdasarkan nama, email, telepon, peran, atau status">
    <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-4 md:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nama, email, telepon" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="role">Peran</label>
            <select id="role" name="role" class="input">
                <option value="">Semua peran</option>
                @foreach ($roles as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['role'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="is_active">Status</label>
            <select id="is_active" name="is_active" class="input">
                <option value="">Semua status</option>
                <option value="1" @selected(($filters['is_active'] ?? null) === '1' || ($filters['is_active'] ?? null) === true)>Aktif</option>
                <option value="0" @selected(($filters['is_active'] ?? null) === '0' || ($filters['is_active'] ?? null) === false)>Nonaktif</option>
            </select>
        </div>
        <div class="flex items-end gap-2 md:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Pengguna" :subtitle="'Menampilkan '.$users->total().' akun'">
    @if ($users->isEmpty())
        <x-empty-state title="Tidak ada pengguna" description="Ubah filter atau tambahkan akun baru untuk mulai memberikan akses." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Telepon</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        @php($roleTone = $user->hasRole(\App\Enums\UserRole::SuperAdmin) ? 'warning' : 'info')
                        <tr>
                            <td>
                                <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-gold-dark hover:underline">{{ $user->name }}</a>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?: '-' }}</td>
                            <td><x-badge :tone="$roleTone" :text="$user->role->label()" /></td>
                            <td><x-badge :tone="$user->is_active ? 'success' : 'neutral'" :text="$user->is_active ? 'Aktif' : 'Nonaktif'" /></td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.users.show', $user) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                                    @can('update', $user)
                                        <a href="{{ route('admin.users.edit', $user) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    @endcan
                                    @can('delete', $user)
                                        <x-confirm-modal
                                            :id="'delete-user-'.$user->id"
                                            title="Hapus Pengguna"
                                            :message="'Hapus akun '.$user->name.'? Akun akan dinonaktifkan dan tidak dapat digunakan kembali.'"
                                            trigger="Hapus"
                                        >
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger">Ya, Hapus</button>
                                            </form>
                                        </x-confirm-modal>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$users" />
</x-card>
@endsection
