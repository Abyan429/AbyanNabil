@extends('layouts.app')

@section('title', 'Data Pengunjung')
@section('heading', 'Data Pengunjung')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Kelola pendaftaran, status, dan riwayat kunjungan tamu.</p>
    @can('create', \App\Models\Visitor::class)
        <a href="{{ route('admin.visitors.create') }}" class="btn-gold">+ Tambah Pengunjung</a>
    @endcan
</div>

<x-card title="Filter Pencarian" subtitle="Sempitkan daftar pengunjung sesuai kriteria">
    <form method="GET" action="{{ route('admin.visitors.index') }}" class="grid gap-4 md:grid-cols-3 xl:grid-cols-5">
        <x-input-field label="Kata Kunci" name="q" placeholder="Nama, nomor, telepon" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua status</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status['value'] }}" @selected(($filters['status'] ?? null) === $status['value'])>({{ $status['label'] }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="purpose_id">Keperluan</label>
            <select id="purpose_id" name="purpose_id" class="input">
                <option value="">Semua keperluan</option>
                @foreach ($purposes as $purpose)
                    <option value="{{ $purpose->id }}" @selected((string) ($filters['purpose_id'] ?? '') === (string) $purpose->id)>{{ $purpose->name }}</option>
                @endforeach
            </select>
        </div>
        <x-input-field label="Dari Tanggal" name="date_from" type="date" :value="$filters['date_from'] ?? null" />
        <x-input-field label="Sampai Tanggal" name="date_to" type="date" :value="$filters['date_to'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-3 xl:col-span-5">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.visitors.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" :title="'Daftar Pengunjung'" :subtitle="'Menampilkan '.$visitors->total().' kunjungan'">
    @if ($visitors->isEmpty())
        <x-empty-state title="Tidak ada pengunjung" description="Ubah filter atau tambahkan kunjungan baru untuk mulai mencatat data." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor Kunjungan</th>
                        <th>Pengunjung</th>
                        <th>Kontak</th>
                        <th>Keperluan</th>
                        <th>Tujuan</th>
                        <th>Jadwal</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($visitors as $visitor)
                        @php($tone = str_replace('badge-', '', $visitor->status->badgeClass()))
                        <tr>
                            <td>
                                <a href="{{ route('admin.visitors.show', $visitor) }}" class="font-semibold text-gold-dark hover:underline">{{ $visitor->visit_number }}</a>
                            </td>
                            <td>
                                <p class="font-medium text-ink">{{ $visitor->full_name }}</p>
                                <p class="text-xs text-slate-400">{{ $visitor->company ?: 'Perorangan' }}</p>
                            </td>
                            <td>
                                <p>{{ $visitor->phone }}</p>
                                <p class="text-xs text-slate-400">{{ $visitor->email ?: '-' }}</p>
                            </td>
                            <td>{{ $visitor->purpose?->name ?? '-' }}</td>
                            <td>
                                <p>{{ $visitor->host_name }}</p>
                                <p class="text-xs text-slate-400">{{ $visitor->host?->name ?? 'Staf tidak terdaftar' }}</p>
                            </td>
                            <td>{{ $visitor->scheduled_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td><x-badge :tone="$tone" :text="$visitor->status->label()" /></td>
                            <td>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.visitors.show', $visitor) }}" class="nav-link px-2 py-1 text-xs">Lihat</a>
                                    @can('update', $visitor)
                                        <a href="{{ route('admin.visitors.edit', $visitor) }}" class="nav-link px-2 py-1 text-xs">Edit</a>
                                    @endcan
                                    @can('checkIn', $visitor)
                                        @if ($visitor->status->value === 'pending')
                                            <form method="POST" action="{{ route('admin.visitors.check-in', $visitor) }}">
                                                @csrf
                                                <button type="submit" class="nav-link px-2 py-1 text-xs">Check-in</button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('checkOut', $visitor)
                                        @if ($visitor->status->value === 'checked_in')
                                            <form method="POST" action="{{ route('admin.visitors.check-out', $visitor) }}">
                                                @csrf
                                                <button type="submit" class="nav-link px-2 py-1 text-xs">Check-out</button>
                                            </form>
                                        @endif
                                    @endcan
                                    @can('delete', $visitor)
                                        <x-confirm-modal
                                            :id="'delete-visitor-'.$visitor->id"
                                            title="Hapus Pengunjung"
                                            :message="'Hapus data '.$visitor->full_name.'? Tindakan ini tidak dapat dibatalkan.'"
                                            trigger="Hapus"
                                        >
                                            <form method="POST" action="{{ route('admin.visitors.destroy', $visitor) }}">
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
    <x-pagination :paginator="$visitors" />
</x-card>
@endsection
