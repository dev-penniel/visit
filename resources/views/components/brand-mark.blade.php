@props(['href' => null])

<span {{ $attributes->merge(['class' => 'flex size-9 items-center justify-center rounded-xl bg-brand-600 text-white']) }}>
    @if ($href)
        <a href="{{ $href }}" class="flex size-full items-center justify-center" aria-label="{{ config('app.name') }}">
            <svg viewBox="0 0 32 32" fill="none" class="size-5">
                <path d="M4 24V13.5a2 2 0 0 1 1-1.73l10-5.77a2 2 0 0 1 2 0l10 5.77a2 2 0 0 1 1 1.73V24a2 2 0 0 1-2 2h-5v-7h-6v7H6a2 2 0 0 1-2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </a>
    @else
        <svg viewBox="0 0 32 32" fill="none" class="size-5">
            <path d="M4 24V13.5a2 2 0 0 1 1-1.73l10-5.77a2 2 0 0 1 2 0l10 5.77a2 2 0 0 1 1 1.73V24a2 2 0 0 1-2 2h-5v-7h-6v7H6a2 2 0 0 1-2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
        </svg>
    @endif
</span>
