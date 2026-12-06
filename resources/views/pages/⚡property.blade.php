<?php

use App\Models\Property;
use App\Models\Room;
use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.public')] #[Title('Property details — BookStay')] class extends Component {
    public Property $property;

    #[Url]
    public string $check_in = '';

    #[Url]
    public string $check_out = '';

    #[Url]
    public int $guests = 2;

    public string $month = '';

    public function mount(Property $property): void
    {
        $this->property = $property->load(['business', 'roomCategories']);
        $this->month = now()->startOfMonth()->toDateString();

        $this->check_in = $this->check_in ?: now()->addDay()->toDateString();
        $this->check_out = $this->check_out ?: now()->addDays(3)->toDateString();

        abort_unless($property->is_active && $property->business?->isApproved(), 404);
    }

    #[Computed]
    public function rooms()
    {
        return $this->property->rooms()
            ->where('is_active', true)
            ->with(['rates', 'blocks', 'category'])
            ->orderBy('price_per_night')
            ->get();
    }

    #[Computed]
    public function nights(): int
    {
        if (! $this->check_in || ! $this->check_out) {
            return 0;
        }

        return max(0, (int) Carbon::parse($this->check_in)->diffInDays(Carbon::parse($this->check_out)));
    }

    #[Computed]
    public function monthStart(): Carbon
    {
        return Carbon::parse($this->month ?: now()->toDateString())->startOfMonth();
    }

    #[Computed]
    public function calendarMonths(): array
    {
        return [$this->monthStart, $this->monthStart->copy()->addMonthNoOverflow()];
    }

    /**
     * Dates on which every active room is unavailable.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function fullyBooked(): array
    {
        $availability = app(AvailabilityService::class);
        $start = $this->monthStart;
        $end = $start->copy()->addMonthsNoOverflow(2);
        $blocked = [];

        $rooms = $this->rooms;

        if ($rooms->isEmpty()) {
            return [];
        }

        foreach ($rooms as $room) {
            foreach ($availability->unavailableNights($room, $start, $end) as $date) {
                $blocked[$date] = ($blocked[$date] ?? 0) + 1;
            }
        }

        return array_keys(array_filter($blocked, fn (int $count) => $count >= $rooms->count()));
    }

    public function selectDate(string $date): void
    {
        $selected = Carbon::parse($date);

        if ($selected->isPast()) {
            return;
        }

        if (! $this->check_in || ($this->check_in && $this->check_out)) {
            $this->check_in = $selected->toDateString();
            $this->check_out = '';

            return;
        }

        if ($selected->lte(Carbon::parse($this->check_in))) {
            $this->check_in = $selected->toDateString();

            if ($this->check_out && $selected->gte(Carbon::parse($this->check_out))) {
                $this->check_out = '';
            }

            return;
        }

        $this->check_out = $selected->toDateString();
        unset($this->nights);
    }

    public function clearDates(): void
    {
        $this->check_in = '';
        $this->check_out = '';
        unset($this->nights);
    }

    public function previousMonth(): void
    {
        if ($this->monthStart->isSameMonth(now())) {
            return;
        }

        $this->month = $this->monthStart->copy()->subMonthNoOverflow()->toDateString();
        unset($this->fullyBooked);
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart->copy()->addMonthNoOverflow()->toDateString();
        unset($this->fullyBooked);
    }

    #[Computed]
    public function roomAvailability(): array
    {
        if (! $this->check_in || ! $this->check_out) {
            return $this->rooms->mapWithKeys(fn (Room $room) => [$room->id => [
                'available' => true,
                'price' => (float) $room->price_per_night,
                'total' => null,
            ]])->all();
        }

        $availability = app(AvailabilityService::class);
        $checkIn = Carbon::parse($this->check_in);
        $checkOut = Carbon::parse($this->check_out);

        return $this->rooms->mapWithKeys(function (Room $room) use ($availability, $checkIn, $checkOut) {
            $available = $availability->isRoomAvailable($room, $checkIn, $checkOut)
                && $room->max_adults >= $this->guests;

            $price = $available ? $availability->priceStay($room, $checkIn, $checkOut) : null;

            return [$room->id => [
                'available' => $available,
                'price' => $price['average'] ?? (float) $room->price_per_night,
                'total' => $price['subtotal'] ?? null,
            ]];
        })->all();
    }

    #[Computed]
    public function relatedProperties()
    {
        return Property::query()
            ->visible()
            ->whereKeyNot($this->property->id)
            ->where('city', $this->property->city)
            ->with('business')
            ->take(3)
            ->get();
    }

    public function bookUrl(Room $room): string
    {
        return route('properties.book', [
            'property' => $this->property,
            'room' => $room,
            'check_in' => $this->check_in,
            'check_out' => $this->check_out,
            'guests' => $this->guests,
        ]);
    }
};
?>

@php
    $gallery = $this->property->gallery();
    $facilityIcons = [
        'wifi' => 'wifi', 'breakfast' => 'coffee', 'pool' => 'pool', 'parking' => 'car',
    ];
@endphp

<div>
    <div class="border-b border-zinc-200 bg-white">
        <div class="shell flex flex-wrap items-center justify-between gap-3 py-4">
            <div class="flex items-center gap-3 text-xs text-zinc-500">
                <a href="{{ route('search') }}" class="hover:text-brand-700">All stays</a>
                <x-ui.icon name="chevron-right" class="size-3.5 text-zinc-300" />
                <a href="{{ route('search', ['destination' => $this->property->city]) }}" class="hover:text-brand-700">{{ $this->property->city ?: 'Destination' }}</a>
                <x-ui.icon name="chevron-right" class="size-3.5 text-zinc-300" />
                <span class="text-zinc-700">{{ $this->property->name }}</span>
            </div>

            <div class="flex items-center gap-2">
                <span class="badge-info">{{ $this->property->type->label() }}</span>
                @if ($this->property->rating)
                    <span class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-1 text-xs font-bold text-brand-800">
                        {{ number_format((float) $this->property->rating, 1) }} <x-ui.icon name="star" class="size-3.5 text-sand-500" />
                    </span>
                @endif
            </div>
        </div>
    </div>

    <div class="shell py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl text-ink-900 sm:text-4xl">{{ $this->property->name }}</h1>
                <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-zinc-500">
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="map-pin" class="size-4 text-brand-600" /> {{ $this->property->locationLabel() }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="building" class="size-4 text-brand-600" /> {{ $this->property->business->name }}</span>
                    <span class="inline-flex items-center gap-1.5"><x-ui.icon name="clock" class="size-4 text-brand-600" /> Check-in {{ $this->property->check_in_time }} · Check-out {{ $this->property->check_out_time }}</span>
                </p>
            </div>
        </div>

        <div
            x-data="{
                open: false,
                active: 0,
                name: @js($this->property->name),
                images: @js($gallery),
                show(index) { this.active = index; this.open = true; },
                close() { this.open = false; },
                next() { this.active = (this.active + 1) % this.images.length; },
                previous() { this.active = (this.active - 1 + this.images.length) % this.images.length; },
            }"
            x-effect="document.body.classList.toggle('overflow-hidden', open)"
            x-on:livewire:navigating.window="open = false"
            x-on:keydown.escape.window="open && close()"
            x-on:keydown.arrow-right.window="open && next()"
            x-on:keydown.arrow-left.window="open && previous()"
            class="mt-5"
        >
            @if (count($gallery) >= 5)
                <div class="grid gap-2.5 overflow-hidden rounded-2xl sm:h-[26rem] sm:grid-cols-4 sm:grid-rows-2">
                    <button type="button" x-on:click="show(0)" class="group relative overflow-hidden rounded-2xl bg-zinc-100 sm:col-span-2 sm:row-span-2" aria-label="Open the photo gallery">
                        <img src="{{ $gallery[0] }}" alt="{{ $this->property->name }}" class="h-64 w-full object-cover transition duration-500 group-hover:scale-[1.02] sm:size-full" onerror="this.style.display='none'">
                        <span class="pointer-events-none absolute inset-0 bg-ink-900/0 transition duration-300 group-hover:bg-ink-900/10"></span>
                    </button>
                    @foreach (array_slice($gallery, 1, 4) as $index => $image)
                        <button type="button" x-on:click="show({{ $index + 1 }})" class="group relative hidden overflow-hidden rounded-2xl bg-zinc-100 sm:block" aria-label="Open photo {{ $index + 2 }} of {{ count($gallery) }}">
                            <img src="{{ $image }}" alt="{{ $this->property->name }} photo {{ $index + 2 }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]" loading="lazy" onerror="this.style.display='none'">
                            @if ($index === 3 && count($gallery) > 5)
                                <span class="pointer-events-none absolute inset-0 flex items-center justify-center bg-ink-900/55 text-lg font-semibold text-white">+{{ count($gallery) - 5 }}</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            @elseif (count($gallery) === 4)
                <div class="grid gap-2.5 overflow-hidden rounded-2xl sm:h-[26rem] sm:grid-cols-3 sm:grid-rows-3">
                    <button type="button" x-on:click="show(0)" class="group relative overflow-hidden rounded-2xl bg-zinc-100 sm:col-span-2 sm:row-span-3" aria-label="Open the photo gallery">
                        <img src="{{ $gallery[0] }}" alt="{{ $this->property->name }}" class="h-64 w-full object-cover transition duration-500 group-hover:scale-[1.02] sm:size-full" onerror="this.style.display='none'">
                        <span class="pointer-events-none absolute inset-0 bg-ink-900/0 transition duration-300 group-hover:bg-ink-900/10"></span>
                    </button>
                    @foreach (array_slice($gallery, 1) as $index => $image)
                        <button type="button" x-on:click="show({{ $index + 1 }})" class="group relative hidden overflow-hidden rounded-2xl bg-zinc-100 sm:col-start-3 sm:block" aria-label="Open photo {{ $index + 2 }} of {{ count($gallery) }}">
                            <img src="{{ $image }}" alt="{{ $this->property->name }} photo {{ $index + 2 }}" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]" loading="lazy" onerror="this.style.display='none'">
                        </button>
                    @endforeach
                </div>
            @else
                <button type="button" x-on:click="show(0)" class="group relative block w-full overflow-hidden rounded-2xl bg-zinc-100" aria-label="Open the photo gallery">
                    <img src="{{ $gallery[0] }}" alt="{{ $this->property->name }}" class="h-64 w-full object-cover transition duration-500 group-hover:scale-[1.02] sm:h-[26rem]" onerror="this.style.display='none'">
                    <span class="pointer-events-none absolute inset-0 bg-gradient-to-t from-ink-900/40 to-transparent"></span>
                    <span class="pointer-events-none absolute bottom-4 right-4 inline-flex items-center gap-1.5 rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-zinc-800 shadow-sm backdrop-blur transition group-hover:bg-white">
                        <x-ui.icon name="images" class="size-4" />
                        View all {{ count($gallery) }} {{ Str::plural('photo', count($gallery)) }}
                    </span>
                </button>
            @endif

            <div class="mt-3 flex items-center justify-between gap-3">
                <p class="text-xs text-zinc-500">{{ count($gallery) }} {{ Str::plural('photo', count($gallery)) }}</p>
                <button type="button" x-on:click="show(0)" class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-3 py-1.5 text-xs font-semibold text-zinc-700 transition hover:border-brand-200 hover:text-brand-700">
                    <x-ui.icon name="images" class="size-4" />
                    View all photos
                </button>
            </div>

            <div
                x-cloak
                :class="open ? 'opacity-100' : 'invisible opacity-0'"
                class="fixed inset-0 z-[100] flex flex-col bg-ink-900/95 p-4 transition-opacity duration-200 sm:p-6"
                role="dialog"
                aria-modal="true"
                :aria-hidden="! open"
            >
                <div class="flex items-center justify-between gap-4 text-white">
                    <p class="text-xs font-semibold uppercase tracking-widest text-white/70">
                        <span x-text="active + 1"></span> / <span x-text="images.length"></span>
                        <span class="ml-2 hidden normal-case tracking-normal text-white/50 sm:inline">{{ $this->property->name }}</span>
                    </p>
                    <button type="button" x-on:click="close()" class="rounded-full p-2 text-white/70 transition hover:bg-white/10 hover:text-white" aria-label="Close the gallery">
                        <x-ui.icon name="x" class="size-6" />
                    </button>
                </div>

                <div class="relative flex min-h-0 flex-1 items-center justify-center py-4" x-on:click.self="close()">
                    @if (count($gallery) > 1)
                        <button type="button" x-on:click.stop="previous()" class="absolute left-0 z-10 flex size-11 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur transition hover:bg-white/20 sm:left-2" aria-label="Previous photo">
                            <x-ui.icon name="chevron-left" class="size-6" />
                        </button>
                    @endif

                    <img :src="images[active]" :alt="name + ' photo ' + (active + 1)" class="max-h-full max-w-full rounded-xl object-contain shadow-2xl">

                    @if (count($gallery) > 1)
                        <button type="button" x-on:click.stop="next()" class="absolute right-0 z-10 flex size-11 items-center justify-center rounded-full bg-white/10 text-white backdrop-blur transition hover:bg-white/20 sm:right-2" aria-label="Next photo">
                            <x-ui.icon name="chevron-right" class="size-6" />
                        </button>
                    @endif
                </div>

                @if (count($gallery) > 1)
                    <div class="flex shrink-0 justify-center gap-2 overflow-x-auto pb-1">
                        <template x-for="(image, index) in images" :key="index">
                            <button type="button" x-on:click="active = index" class="relative h-14 w-20 shrink-0 overflow-hidden rounded-lg ring-2 transition sm:h-16 sm:w-24" :class="active === index ? 'ring-white' : 'ring-transparent opacity-50 hover:opacity-100'">
                                <img :src="image" alt="" class="size-full object-cover">
                            </button>
                        </template>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_360px]">
            <div class="space-y-8">
                <section class="card p-6">
                    <h2 class="section-title">About this stay</h2>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-zinc-600">{{ $this->property->description ?: 'The host has not added a description yet.' }}</p>

                    @if ($this->property->amenities)
                        <div class="mt-6 border-t border-zinc-100 pt-5">
                            <h3 class="text-sm font-semibold text-ink-900">Facilities & amenities</h3>
                            <div class="mt-3 grid gap-2.5 sm:grid-cols-2">
                                @foreach ($this->property->amenities as $amenity)
                                    <div class="flex items-center gap-2 text-sm text-zinc-600">
                                        <span class="flex size-7 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                            <x-ui.icon :name="$facilityIcons[Str::lower($amenity)] ?? 'check'" class="size-4" />
                                        </span>
                                        {{ $amenity }}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </section>

                <section class="card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="section-title">Choose your dates</h2>
                        <button type="button" wire:click="clearDates" class="text-xs font-semibold text-brand-700 hover:underline">Clear dates</button>
                    </div>
                    <p class="mt-1 text-xs text-zinc-500">Tap a check-in date, then a check-out date. Strikethrough dates are fully booked.</p>

                    <div class="mt-4 flex items-center justify-between rounded-xl bg-zinc-50 px-3 py-2">
                        <button type="button" wire:click="previousMonth" @disabled($this->monthStart->isSameMonth(now()))
                                class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-white hover:text-brand-700 disabled:opacity-30">
                            <x-ui.icon name="chevron-left" class="size-5" />
                        </button>
                        <p class="text-xs font-semibold text-zinc-600">
                            {{ $this->check_in ? Carbon::parse($this->check_in)->format('d M Y') : 'Check-in' }}
                            <span class="mx-1 text-zinc-300">→</span>
                            {{ $this->check_out ? Carbon::parse($this->check_out)->format('d M Y') : 'Check-out' }}
                            @if ($this->nights > 0)
                                <span class="ml-2 rounded-md bg-brand-600 px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $this->nights }} {{ Str::plural('night', $this->nights) }}</span>
                            @endif
                        </p>
                        <button type="button" wire:click="nextMonth" class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-white hover:text-brand-700">
                            <x-ui.icon name="chevron-right" class="size-5" />
                        </button>
                    </div>

                    <div class="mt-4 grid gap-6 md:grid-cols-2" wire:key="cal-{{ $month }}">
                        @foreach ($this->calendarMonths as $monthDate)
                            <div>
                                <p class="mb-2 text-center text-sm font-semibold text-ink-900">{{ $monthDate->format('F Y') }}</p>
                                <div class="cal-grid">
                                    @foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $day)
                                        <span class="cal-head">{{ $day }}</span>
                                    @endforeach

                                    @for ($i = 1; $i < $monthDate->copy()->startOfMonth()->dayOfWeekIso; $i++)
                                        <span></span>
                                    @endfor

                                    @for ($day = 1; $day <= $monthDate->daysInMonth; $day++)
                                        @php
                                            $date = $monthDate->copy()->day($day);
                                            $key = $date->toDateString();
                                            $isPast = $date->lt(now()->startOfDay());
                                            $unavailable = in_array($key, $this->fullyBooked, true);
                                            $isCheckIn = $this->check_in === $key;
                                            $isCheckOut = $this->check_out === $key;
                                            $inRange = $this->check_in && $this->check_out && $date->gt(Carbon::parse($this->check_in)) && $date->lt(Carbon::parse($this->check_out));
                                        @endphp
                                        <button type="button"
                                                wire:key="day-{{ $key }}"
                                                wire:click="selectDate('{{ $key }}')"
                                                @disabled($isPast || $unavailable)
                                                @class([
                                                    'cal-day',
                                                    'cal-day-muted' => $isPast,
                                                    'cal-day-unavailable' => $unavailable && ! $isPast,
                                                    'cal-day-in-range' => $inRange,
                                                    'cal-day-edge' => $isCheckIn || $isCheckOut,
                                                    'cal-day-today' => $date->isToday(),
                                                ])>
                                            {{ $day }}
                                        </button>
                                    @endfor
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>

                <section class="card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="section-title">Available rooms</h2>
                        <p class="text-xs text-zinc-500">{{ $this->nights ? $this->nights.' '.Str::plural('night', $this->nights).' · '.$guests.' '.\Illuminate\Support\Str::plural('guest', $guests) : 'Select dates to check live availability' }}</p>
                    </div>

                    <div class="mt-4 space-y-4">
                        @foreach ($this->rooms as $room)
                            @php
                                $availability = $this->roomAvailability[$room->id] ?? ['available' => false, 'price' => 0, 'total' => null];
                            @endphp
                            <article class="overflow-hidden rounded-2xl border border-zinc-200">
                                <div class="flex flex-col sm:flex-row">
                                    <div class="relative h-40 shrink-0 bg-gradient-to-br from-brand-100 via-brand-50 to-sand-100 sm:h-auto sm:w-52">
                                        @if ($room->coverImage())
                                            <img src="{{ $room->coverImage() }}" alt="{{ $room->name }}" class="size-full object-cover" loading="lazy" onerror="this.style.display='none'">
                                        @else
                                            <div class="flex size-full items-center justify-center text-brand-600">
                                                <x-ui.icon name="bed" class="size-10" />
                                            </div>
                                        @endif
                                    </div>

                                    <div class="flex flex-1 flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div>
                                            <h3 class="text-sm font-semibold text-ink-900">{{ $room->name }}</h3>
                                            <p class="mt-0.5 text-xs text-zinc-500">
                                                {{ $room->beds }} {{ Str::plural('bed', $room->beds) }} · up to {{ $room->max_adults }} adults
                                                @if ($room->max_children > 0) · {{ $room->max_children }} children @endif
                                                @if ($room->room_number) · Room {{ $room->room_number }} @endif
                                            </p>
                                            @if ($room->facilities)
                                                <div class="mt-2 flex flex-wrap gap-1">
                                                    @foreach (array_slice($room->facilities, 0, 4) as $facility)
                                                        <span class="rounded-md bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-600">{{ $facility }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                            <p class="mt-2 line-clamp-2 text-xs leading-relaxed text-zinc-500">{{ $room->description }}</p>
                                        </div>

                                        <div class="shrink-0 text-left sm:text-right">
                                            @if ($availability['available'])
                                                <p class="text-lg font-bold text-ink-900">{{ money($availability['price'], $this->property->business) }} <span class="text-[11px] font-normal text-zinc-500">/ night</span></p>
                                                @if ($availability['total'])
                                                    <p class="text-xs text-zinc-500">{{ money($availability['total'], $this->property->business) }} total</p>
                                                @endif
                                                <a href="{{ $this->bookUrl($room) }}" class="btn-primary btn-sm mt-2 w-full sm:w-auto">Reserve</a>
                                            @else
                                                <span class="badge-danger">Unavailable</span>
                                                <p class="mt-2 text-[11px] text-zinc-400">No availability for selected dates</p>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="grid gap-4 sm:grid-cols-2">
                    <div class="card p-5">
                        <h3 class="flex items-center gap-2 text-sm font-semibold text-ink-900"><x-ui.icon name="clock" class="size-4 text-brand-600" /> House rules</h3>
                        <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-zinc-500">{{ $this->property->house_rules ?: 'Standard house rules apply. Please respect quiet hours and shared spaces.' }}</p>
                    </div>
                    <div class="card p-5">
                        <h3 class="flex items-center gap-2 text-sm font-semibold text-ink-900"><x-ui.icon name="shield" class="size-4 text-brand-600" /> Cancellation policy</h3>
                        <p class="mt-2 whitespace-pre-line text-xs leading-relaxed text-zinc-500">{{ $this->property->cancellation_policy ?: 'Free cancellation up to '.$this->property->free_cancellation_days.' days before check-in.' }}</p>
                    </div>
                </section>
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                <div class="card overflow-hidden">
                    <div class="bg-brand-900 p-5 text-white">
                        <p class="text-xs font-bold uppercase tracking-widest text-brand-200">Your stay</p>
                        <p class="mt-2 text-sm">
                            {{ $this->check_in ? Carbon::parse($this->check_in)->format('d M') : '—' }}
                            <span class="text-brand-300">→</span>
                            {{ $this->check_out ? Carbon::parse($this->check_out)->format('d M Y') : '—' }}
                        </p>
                        <p class="mt-1 text-xs text-white/70">{{ $guests }} {{ Str::plural('guest', $guests) }}{{ $this->nights ? ' · '.$this->nights.' '.Str::plural('night', $this->nights) : '' }}</p>
                    </div>

                    <div class="space-y-3 p-5">
                        <div>
                            <label class="field-label">Guests</label>
                            <select wire:model.live="guests" class="field">
                                @foreach (range(1, 8) as $count)
                                    <option value="{{ $count }}">{{ $count }} {{ Str::plural('guest', $count) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="field-label">Check-in</label>
                                <input type="date" wire:model.live="check_in" min="{{ now()->toDateString() }}" class="field">
                            </div>
                            <div>
                                <label class="field-label">Check-out</label>
                                <input type="date" wire:model.live="check_out" min="{{ now()->addDay()->toDateString() }}" class="field">
                            </div>
                        </div>

                        @if ($this->property->nightlyRateFrom())
                            <div class="rounded-xl bg-zinc-50 p-3">
                                <p class="text-[11px] uppercase tracking-wide text-zinc-400">Rates from</p>
                                <p class="mt-0.5 text-lg font-bold text-ink-900">{{ money($this->property->nightlyRateFrom(), $this->property->business) }} <span class="text-xs font-normal text-zinc-500">/ night</span></p>
                            </div>
                        @endif

                        <p class="text-[11px] leading-relaxed text-zinc-500">
                            You won't be charged yet. Book now and pay by bank transfer — your dates are held until payment is verified.
                        </p>

                        <a href="#rooms" class="btn-primary w-full">See available rooms</a>
                    </div>
                </div>

                <div class="card p-5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Hosted by</p>
                    <div class="mt-2 flex items-center gap-3">
                        <span class="flex size-10 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ $this->property->business->initials() }}</span>
                        <div>
                            <p class="text-sm font-semibold text-ink-900">{{ $this->property->business->name }}</p>
                            <p class="text-xs text-zinc-500">Verified partner since {{ $this->property->business->created_at?->format('Y') }}</p>
                        </div>
                    </div>
                    @if ($this->property->business->phone)
                        <p class="mt-3 flex items-center gap-1.5 text-xs text-zinc-500"><x-ui.icon name="users" class="size-3.5" /> {{ $this->property->business->phone }}</p>
                    @endif
                </div>
            </aside>
        </div>

        @if ($this->relatedProperties->isNotEmpty())
            <section class="mt-14">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="font-serif text-2xl text-ink-900">More stays in {{ $this->property->city }}</h2>
                    <a href="{{ route('search', ['destination' => $this->property->city]) }}" class="text-sm font-semibold text-brand-700 hover:underline">View all</a>
                </div>
                <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($this->relatedProperties as $related)
                        <x-property-card :property="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>
