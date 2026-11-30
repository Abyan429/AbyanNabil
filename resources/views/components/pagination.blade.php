@props(['paginator'])

@if ($paginator->hasPages())
    <div class="px-4 py-3">
        {{ $paginator->links() }}
    </div>
@endif
