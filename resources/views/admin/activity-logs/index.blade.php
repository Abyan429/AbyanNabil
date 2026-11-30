@extends('layouts.app')

@section('title', 'Aktivitas Sistem')
@section('heading', 'Aktivitas Sistem')

@section('content')
<div class="mb-6">
    <p class="text-sm text-slate-500">Telusuri jejak aktivitas pengguna dan perubahan data di sistem.</p>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <x-stat-card label="Total Aktivitas" :value="$metrics['total']" icon="◷" tone="gold" />
    <x-stat-card label="Hari Ini" :value="$metrics['today']" icon="◎" tone="success" />
    <x-stat-card label="Pengguna Terlibat" :value="$metrics['actors']" icon="♧" tone="ink" />
</div>

<x-card class="mt-6" title="Filter Aktivitas" subtitle="Cari berdasarkan aksi, pelaku, tanggal, atau kata kunci">
    <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="grid gap-4 md:grid-cols-4">
        <div>
            <label class="label" for="action">Aksi</label>
            <select id="action" name="action" class="input">
                <option value="">Semua aksi</option>
                @foreach ($actions as $action)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? null) === $action)>{{ $action }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="actor">Pelaku</label>
            <select id="actor" name="actor" class="input">
                <option value="">Semua pengguna</option>
                @foreach ($actors as $actor)
                    <option value="{{ $actor->id }}" @selected((string) ($filters['actor'] ?? '') === (string) $actor->id)>{{ $actor->name }}</option>
                @endforeach
            </select>
        </div>
        <x-input-field label="Tanggal" name="date" type="date" :value="$filters['date'] ?? null" />
        <x-input-field label="Kata Kunci" name="q" placeholder="Deskripsi, subjek, IP" :value="$filters['q'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.activity-logs.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Riwayat Aktivitas" :subtitle="'Menampilkan '.$logs->total().' aktivitas'">
    @if ($logs->isEmpty())
        <x-empty-state title="Tidak ada aktivitas" description="Ubah filter atau coba lagi setelah aktivitas sistem tercatat." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pelaku</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>Subjek</th>
                        <th>Detail</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        @php($actionName = strtolower($log->action))
                        @php($tone = str_contains($actionName, 'delete') || str_contains($actionName, 'cancel') ? 'danger' : (str_contains($actionName, 'create') || str_contains($actionName, 'check-in') ? 'success' : 'info'))
                        <tr>
                            <td>{{ $log->created_at?->format('d M Y H:i:s') ?? '-' }}</td>
                            <td>{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td><x-badge :tone="$tone" :text="$log->action" /></td>
                            <td class="max-w-sm">{{ $log->description }}</td>
                            <td>
                                @if ($log->subject_type)
                                    <p>{{ class_basename($log->subject_type) }}</p>
                                    <p class="text-xs text-slate-400">#{{ $log->subject_id ?? '-' }}</p>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if ($log->properties)
                                    <pre class="max-w-xs overflow-x-auto whitespace-pre-wrap text-xs text-slate-500">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $log->ip ?: '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$logs" />
</x-card>
@endsection
