@extends('layouts.app')

@section('title', 'Riwayat Notifikasi')
@section('heading', 'Riwayat Notifikasi')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-500">Pantau pengiriman notifikasi email dan WhatsApp beserta statusnya.</p>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat-card label="Total Notifikasi" :value="$metrics['total']" icon="✉" tone="gold" />
    <x-stat-card label="Terkirim" :value="$metrics['sent']" icon="✓" tone="success" />
    <x-stat-card label="Antrean" :value="$metrics['queued']" icon="◷" tone="warning" />
    <x-stat-card label="Gagal / Dilewati" :value="$metrics['failed']" icon="!" tone="danger" />
</div>

<x-card class="mt-6" title="Filter Notifikasi" subtitle="Cari berdasarkan penerima, subjek, isi, kanal, atau status">
    <form method="GET" action="{{ route('admin.notifications.index') }}" class="grid gap-4 md:grid-cols-4">
        <x-input-field label="Kata Kunci" name="q" placeholder="Penerima, subjek, isi" :value="$filters['q'] ?? null" />
        <div>
            <label class="label" for="channel">Kanal</label>
            <select id="channel" name="channel" class="input">
                <option value="">Semua kanal</option>
                @foreach ($channels as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['channel'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="status">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Semua status</option>
                @foreach ($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <x-input-field label="Event" name="event" placeholder="Nama event" :value="$filters['event'] ?? null" />
        <div class="flex items-end gap-2 md:col-span-4">
            <button type="submit" class="btn-primary">Terapkan Filter</button>
            <a href="{{ route('admin.notifications.index') }}" class="btn-secondary">Reset</a>
        </div>
    </form>
</x-card>

<x-card class="mt-6" title="Daftar Notifikasi" :subtitle="'Menampilkan '.$notifications->total().' notifikasi'">
    @if ($metrics['failed'] > 0)
        <div class="mb-4"><x-alert type="warning" message="Ada notifikasi yang gagal atau dilewati. Periksa kolom keterangan pada tabel." /></div>
    @endif

    @if ($notifications->isEmpty())
        <x-empty-state title="Tidak ada notifikasi" description="Notifikasi akan muncul setelah sistem mengirim email atau WhatsApp." />
    @else
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Event</th>
                        <th>Kanal</th>
                        <th>Penerima</th>
                        <th>Subjek</th>
                        <th>Status</th>
                        <th>Dikirim</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($notifications as $notification)
                        @php($tone = match ($notification->status) { 'sent' => 'success', 'queued' => 'warning', 'failed' => 'danger', 'skipped' => 'neutral', default => 'neutral' })
                        <tr>
                            <td>{{ $notification->created_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td>
                                <p class="font-medium text-ink">{{ $notification->event }}</p>
                                <p class="text-xs text-slate-400">{{ $notification->subject }}</p>
                            </td>
                            <td><x-badge :tone="$notification->channel === 'email' ? 'info' : 'neutral'" :text="$channels[$notification->channel] ?? $notification->channel" /></td>
                            <td>{{ $notification->recipient ?: '-' }}</td>
                            <td>
                                <p class="max-w-xs truncate" title="{{ $notification->body }}">{{ $notification->body }}</p>
                                @if ($notification->error)
                                    <p class="mt-1 text-xs text-red-600" title="{{ $notification->error }}">{{ \Illuminate\Support\Str::limit($notification->error, 80) }}</p>
                                @endif
                            </td>
                            <td><x-badge :tone="$tone" :text="$statuses[$notification->status] ?? $notification->status" /></td>
                            <td>{{ $notification->sent_at?->format('d M Y H:i') ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
    <x-pagination :paginator="$notifications" />
</x-card>
@endsection
