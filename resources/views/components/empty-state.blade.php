@props(['title' => 'Belum ada data', 'description' => 'Data akan muncul setelah tersedia.'])

<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-2xl text-slate-400">◇</div>
    <p class="font-semibold text-ink">{{ $title }}</p>
    <p class="mt-1 max-w-sm text-sm text-slate-500">{{ $description }}</p>
    {{ $slot }}
</div>
