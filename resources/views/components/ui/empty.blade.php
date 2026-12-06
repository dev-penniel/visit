@props(['title', 'description' => null, 'icon' => 'sparkles'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 bg-zinc-50/60 px-6 py-14 text-center']) }}>
    <span class="flex size-12 items-center justify-center rounded-full bg-white text-brand-600 shadow-sm ring-1 ring-zinc-200">
        <x-ui.icon :name="$icon" class="size-6" />
    </span>
    <h3 class="mt-4 text-sm font-semibold text-ink-900">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-zinc-500">{{ $description }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
