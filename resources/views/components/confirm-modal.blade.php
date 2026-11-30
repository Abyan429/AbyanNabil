@props(['id' => 'confirm-modal', 'title' => 'Konfirmasi tindakan', 'message' => 'Apakah Anda yakin ingin melanjutkan?'])

<div x-data="{ open: false }" x-on:open-modal.window="$event.detail === '{{ $id }}' && (open = true)" class="no-print">
    <button type="button" class="btn-danger" x-on:click="$dispatch('open-modal', '{{ $id }}')">
        {{ $trigger ?? 'Hapus' }}
    </button>

    <div x-cloak x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-ink/50 p-4" x-on:click.self="open = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
            <h3 class="section-title">{{ $title }}</h3>
            <p class="mt-2 text-sm text-slate-500">{{ $message }}</p>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button" class="btn-secondary" x-on:click="open = false">Batal</button>
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
