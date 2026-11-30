@props(['tone' => 'neutral', 'text'])

@php
    $toneClass = [
        'neutral' => 'badge-neutral',
        'success' => 'badge-success',
        'warning' => 'badge-warning',
        'danger' => 'badge-danger',
        'info' => 'badge-info',
    ][$tone] ?? 'badge-neutral';
@endphp

<span class="{{ $toneClass }}">{{ $text }}</span>
