@extends('layouts.app')

@section('title', 'Detail Pengguna')
@section('heading', 'Detail Pengguna')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <a href="{{ route('admin.users.index') }}" class="nav-link">← Kembali ke daftar pengguna</a>
    @can('update', $user)
        <a href="{{ route('admin.users.edit', $user) }}" class="btn-gold">Edit Pengguna</a>
    @endcan
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <x-card class="xl:col-span-2" title="Informasi Akun" subtitle="Data identitas dan status akun">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt>
                <dd class="mt-1 text-sm font-medium text-ink">{{ $user->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt>
                <dd class="mt-1 text-sm text-ink">{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Telepon</dt>
                <dd class="mt-1 text-sm text-ink">{{ $user->phone ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peran</dt>
                <dd class="mt-1"><x-badge tone="info" :text="$user->role->label()" /></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1"><x-badge :tone="$user->is_active ? 'success' : 'neutral'" :text="$user->is_active ? 'Aktif' : 'Nonaktif'" /></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bergabung</dt>
                <dd class="mt-1 text-sm text-ink">{{ $user->created_at?->format('d M Y H:i') ?? '-' }}</dd>
            </div>
        </dl>
    </x-card>

    <x-card title="Hak Akses" subtitle="Izin yang melekat pada peran pengguna">
        @if ($user->hasRole(\App\Enums\UserRole::SuperAdmin))
            <x-alert type="info" message="Super admin memiliki seluruh hak akses tanpa dibatasi aturan peran." />
        @elseif ($user->permissions->isEmpty())
            <x-empty-state title="Belum ada izin khusus" description="Hak akses mengikuti peran default pengguna." />
        @else
            <ul class="space-y-2">
                @foreach ($user->permissions as $permission)
                    <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span class="text-ink">{{ $permission->name }}</span>
                        <x-badge tone="success" text="Diizinkan" />
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>
@endsection
