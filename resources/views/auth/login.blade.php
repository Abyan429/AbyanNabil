@extends('layouts.guest')

@section('title', 'Masuk — '.config('app.name'))

@section('content')
<div class="mx-auto grid max-w-5xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl lg:grid-cols-2">
    <div class="relative hidden bg-ink p-10 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="absolute -right-16 -top-16 h-64 w-64 rounded-full bg-gold/20 blur-3xl"></div>
        <div class="relative">
            <p class="text-xs font-bold uppercase tracking-[0.3em] text-gold">Hospitality Operations</p>
            <h1 class="mt-6 text-4xl font-semibold leading-tight tracking-tight">Kelola tamu dan pengunjung dalam satu ruang kerja.</h1>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-300">
                Reservasi, check-in, kartu kunjungan digital, keamanan, dan laporan—terintegrasi untuk operasional hotel modern.
            </p>
        </div>
        <div class="relative grid grid-cols-3 gap-4 border-t border-white/10 pt-8 text-center">
            <div><p class="text-2xl font-semibold text-gold">24/7</p><p class="text-xs text-slate-400">Monitoring</p></div>
            <div><p class="text-2xl font-semibold text-gold">Digital</p><p class="text-xs text-slate-400">Visitor Pass</p></div>
            <div><p class="text-2xl font-semibold text-gold">RBAC</p><p class="text-xs text-slate-400">Keamanan</p></div>
        </div>
    </div>

    <div class="p-8 sm:p-12">
        <h2 class="text-2xl font-semibold tracking-tight">Masuk ke sistem</h2>
        <p class="mt-2 text-sm text-slate-500">Gunakan akun staf atau akun tamu Anda.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input @error('email') input-error @enderror" placeholder="nama@hotel.com">
                @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">Kata Sandi</label>
                <input id="password" name="password" type="password" required class="input @error('password') input-error @enderror" placeholder="••••••••">
                @error('password') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-slate-300 text-gold focus:ring-gold">
                Ingat saya
            </label>
            <button type="submit" class="btn-gold w-full">Masuk</button>
        </form>

        <p class="mt-8 text-xs text-slate-400">Akun demo dibuat melalui seeder. Hubungi administrator jika belum memiliki akun.</p>
    </div>
</div>
@endsection
