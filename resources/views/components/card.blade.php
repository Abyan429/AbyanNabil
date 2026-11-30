<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    @isset($title)
        <div class="mb-4 flex items-start justify-between gap-4">
            <div>
                <h3 class="section-title">{{ $title }}</h3>
                @isset($subtitle)
                    <p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>
                @endisset
            </div>
            {{ $actions ?? '' }}
        </div>
    @endisset

    {{ $slot }}
</div>
