@props(['property', 'showPrice' => true])

@php
    $cover = $property->coverImage();
    $price = $property->nightlyRateFrom();
    $amenities = array_slice($property->amenities ?? [], 0, 3);
@endphp

<article {{ $attributes->merge(['class' => 'group card overflow-hidden transition duration-200 hover:-translate-y-0.5 hover:shadow-[var(--shadow-float)]']) }}>
    <a href="{{ route('properties.show', $property) }}" class="block">
        <div class="relative aspect-[4/3] overflow-hidden bg-zinc-100">
            <img src="{{ $cover }}" alt="{{ $property->name }}" loading="lazy"
                 class="size-full object-cover transition duration-500 group-hover:scale-[1.03]"
                 onerror="this.style.display='none'">

            @if ($property->is_featured)
                <span class="absolute left-3 top-3 rounded-full bg-sand-500 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm">Featured</span>
            @endif

            @if ($property->rating)
                <span class="absolute bottom-3 left-3 inline-flex items-center gap-1 rounded-lg bg-white/95 px-2 py-1 text-xs font-bold text-ink-900 shadow-sm backdrop-blur">
                    {{ number_format((float) $property->rating, 1) }}
                    <x-ui.icon name="star" class="size-3.5 text-sand-500" />
                </span>
            @else
                <span class="absolute bottom-3 left-3 rounded-lg bg-white/95 px-2 py-1 text-[11px] font-semibold text-ink-900 shadow-sm backdrop-blur">New to BookStay</span>
            @endif
        </div>

        <div class="space-y-3 p-4">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700">{{ $property->type->label() }}</p>
                <h3 class="mt-0.5 line-clamp-1 text-base font-semibold tracking-tight text-ink-900">{{ $property->name }}</h3>
                <p class="mt-1 flex items-center gap-1 text-xs text-zinc-500">
                    <x-ui.icon name="map-pin" class="size-3.5 shrink-0 text-zinc-400" />
                    <span class="line-clamp-1">{{ $property->locationLabel() }}</span>
                </p>
            </div>

            @if ($amenities !== [])
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($amenities as $amenity)
                        <span class="rounded-md bg-zinc-100 px-2 py-1 text-[11px] font-medium text-zinc-600">{{ $amenity }}</span>
                    @endforeach
                </div>
            @endif

            <div class="flex items-end justify-between border-t border-zinc-100 pt-3">
                @if ($property->reviews_count > 0)
                    <p class="text-[11px] text-zinc-500">{{ number_format($property->reviews_count) }} reviews</p>
                @else
                    <p class="text-[11px] text-zinc-500">Free cancellation options</p>
                @endif

                @if ($showPrice && $price)
                    <p class="text-right">
                        <span class="block text-[10px] uppercase tracking-wide text-zinc-400">From</span>
                        <span class="text-base font-bold text-ink-900">{{ money($price, $property->business) }}</span>
                        <span class="text-[11px] text-zinc-500">/ night</span>
                    </p>
                @endif
            </div>
        </div>
    </a>
</article>
