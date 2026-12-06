@props(['paginator'])

@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $start = max(1, $current - 2);
        $end = min($last, $current + 2);
    @endphp

    <nav role="navigation" aria-label="Pagination" class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-zinc-500">
            Showing <span class="font-semibold text-zinc-700">{{ $paginator->firstItem() }}</span>
            to <span class="font-semibold text-zinc-700">{{ $paginator->lastItem() }}</span>
            of <span class="font-semibold text-zinc-700">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-300">
                    <x-ui.icon name="chevron-left" class="size-4" />
                </span>
            @else
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 transition hover:border-brand-300 hover:text-brand-700">
                    <x-ui.icon name="chevron-left" class="size-4" />
                </button>
            @endif

            @if ($start > 1)
                <button type="button" wire:click="gotoPage(1)" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-sm font-medium text-zinc-600 hover:border-brand-300 hover:text-brand-700">1</button>
                @if ($start > 2)
                    <span class="px-1 text-zinc-400">…</span>
                @endif
            @endif

            @foreach (range($start, $end) as $page)
                @if ($page === $current)
                    <span class="flex size-9 items-center justify-center rounded-lg bg-brand-600 text-sm font-semibold text-white">{{ $page }}</span>
                @else
                    <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-sm font-medium text-zinc-600 transition hover:border-brand-300 hover:text-brand-700">{{ $page }}</button>
                @endif
            @endforeach

            @if ($end < $last)
                @if ($end < $last - 1)
                    <span class="px-1 text-zinc-400">…</span>
                @endif
                <button type="button" wire:click="gotoPage({{ $last }})" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-sm font-medium text-zinc-600 hover:border-brand-300 hover:text-brand-700">{{ $last }}</button>
            @endif

            @if ($paginator->hasMorePages())
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 transition hover:border-brand-300 hover:text-brand-700">
                    <x-ui.icon name="chevron-right" class="size-4" />
                </button>
            @else
                <span class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-300">
                    <x-ui.icon name="chevron-right" class="size-4" />
                </span>
            @endif
        </div>
    </nav>
@endif
