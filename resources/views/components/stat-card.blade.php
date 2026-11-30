@props(['label', 'value', 'icon' => '•', 'tone' => 'ink', 'hint' => null])

@php
    $toneClass = [
        'ink' => 'text-ink',
        'gold' => 'text-gold-dark',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
        'muted' => 'text-muted',
    ][$tone] ?? 'text-ink';
@endphp

<div class="stat-card">
    <div class="relative z-10 flex items-start justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-3xl font-semibold tracking-tight {{ $toneClass }}">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>
            @endif
        </div>
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-lg text-gold-dark">{{ $icon }}</span>
    </div>
</div>
