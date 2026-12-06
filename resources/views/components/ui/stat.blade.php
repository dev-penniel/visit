@props(['label', 'value', 'hint' => null, 'icon' => 'chart', 'tone' => 'brand'])

@php
    $tones = [
        'brand' => 'bg-brand-50 text-brand-700',
        'sand' => 'bg-sand-100 text-sand-700',
        'sky' => 'bg-sky-50 text-sky-700',
        'rose' => 'bg-rose-50 text-rose-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="stat-label">{{ $label }}</p>
            <p class="stat-value">{{ $value }}</p>
        </div>
        <span class="flex size-10 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['brand'] }}">
            <x-ui.icon :name="$icon" class="size-5" />
        </span>
    </div>
    @if ($hint)
        <p class="mt-3 text-xs text-zinc-500">{{ $hint }}</p>
    @endif
</div>
