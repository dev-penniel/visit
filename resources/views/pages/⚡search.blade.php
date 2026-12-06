<?php

use App\Enums\BookingStatus;
use App\Enums\PropertyType;
use App\Models\Property;
use App\Services\AvailabilityService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.public')] #[Title('Find your stay — BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $destination = '';

    #[Url]
    public string $check_in = '';

    #[Url]
    public string $check_out = '';

    #[Url]
    public int $guests = 2;

    #[Url]
    public array $types = [];

    #[Url]
    public string $sort = 'recommended';

    public int $max_price = 1000;

    public array $amenities = [];

    public function mount(): void
    {
        $this->check_in = $this->check_in ?: now()->addDay()->toDateString();
        $this->check_out = $this->check_out ?: now()->addDays(3)->toDateString();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['destination', 'types', 'sort', 'max_price', 'amenities', 'check_in', 'check_out', 'guests'], true)) {
            $this->resetPage();
        }

        if ($property === 'check_in' && $this->check_out <= $this->check_in) {
            $this->check_out = Carbon::parse($this->check_in)->addDay()->toDateString();
        }
    }

    public function toggleType(string $type): void
    {
        $this->types = in_array($type, $this->types, true)
            ? array_values(array_diff($this->types, [$type]))
            : [...$this->types, $type];

        $this->resetPage();
    }

    public function toggleAmenity(string $amenity): void
    {
        $this->amenities = in_array($amenity, $this->amenities, true)
            ? array_values(array_diff($this->amenities, [$amenity]))
            : [...$this->amenities, $amenity];

        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->types = [];
        $this->amenities = [];
        $this->max_price = 1000;
        $this->sort = 'recommended';
        $this->resetPage();
    }

    public function pageTitle(): string
    {
        return $this->destination !== ''
            ? 'Stays in '.$this->destination
            : 'All available stays';
    }

    public function propertyTypes(): array
    {
        return PropertyType::cases();
    }

    public function amenityOptions(): array
    {
        return Property::query()
            ->visible()
            ->pluck('amenities')
            ->flatten()
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->take(12)
            ->all();
    }

    #[Computed]
    public function results(): LengthAwarePaginator
    {
        $checkIn = Carbon::parse($this->check_in)->startOfDay();
        $checkOut = Carbon::parse($this->check_out)->startOfDay();

        abort_if($checkOut->lte($checkIn), 422, 'Check-out must be after check-in.');

        $query = Property::query()
            ->visible()
            ->with(['business', 'rooms' => function ($query) use ($checkIn, $checkOut) {
                $query->where('is_active', true)->with(['rates', 'blocks', 'bookings' => function ($bookings) use ($checkIn, $checkOut) {
                    $bookings->blocking()->overlapping($checkIn, $checkOut);
                }]);
            }])
            ->when($this->destination !== '', function ($query) {
                $term = '%'.$this->destination.'%';
                $query->where(fn ($inner) => $inner
                    ->where('city', 'like', $term)
                    ->orWhere('country', 'like', $term)
                    ->orWhere('name', 'like', $term));
            })
            ->when($this->types !== [], fn ($query) => $query->whereIn('type', $this->types))
            ->whereHas('rooms', function ($query) use ($checkIn, $checkOut) {
                $query->where('is_active', true)
                    ->where('max_adults', '>=', $this->guests)
                    ->whereDoesntHave('bookings', fn ($bookings) => $bookings
                        ->blocking()
                        ->overlapping($checkIn, $checkOut)
                        ->where(fn ($pending) => $pending
                            ->whereNotIn('status', [
                                BookingStatus::PendingPayment->value,
                                BookingStatus::AwaitingVerification->value,
                            ])
                            ->orWhere(fn ($hold) => $hold->whereNull('hold_expires_at')->orWhere('hold_expires_at', '>', now()))))
                    ->whereDoesntHave('blocks', fn ($blocks) => $blocks
                        ->where('starts_on', '<', $checkOut->toDateString())
                        ->where('ends_on', '>=', $checkIn->toDateString()));
            })
            ->when($this->max_price < 1000, fn ($query) => $query->whereHas('rooms', fn ($rooms) => $rooms
                ->where('is_active', true)
                ->where('price_per_night', '<=', $this->max_price)))
            ->when($this->amenities !== [], function ($query) {
                foreach ($this->amenities as $amenity) {
                    $query->whereJsonContains('amenities', $amenity);
                }
            });

        match ($this->sort) {
            'price_low' => $query->withMin('rooms', 'price_per_night')->orderBy('rooms_min_price_per_night'),
            'price_high' => $query->withMax('rooms', 'price_per_night')->orderByDesc('rooms_max_price_per_night'),
            'rating' => $query->orderByDesc('rating'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->orderByDesc('rating'),
        };

        $paginator = $query->paginate(9);

        $availability = app(AvailabilityService::class);
        $paginator->through(function (Property $property) use ($availability, $checkIn, $checkOut) {
            $available = $availability->availableRooms(
                $property->id,
                $checkIn,
                $checkOut,
                $this->guests,
                0,
            );

            $property->setAttribute('available_rooms', $available->count());
            $property->setAttribute('from_price', $available->min('price_per_night'));

            return $property;
        });

        return $paginator;
    }
};
?>

<div>
    <div class="border-b border-zinc-200 bg-white">
        <div class="shell py-4">
            <form wire:submit.prevent class="grid gap-2.5 lg:grid-cols-[1.4fr_1fr_1fr_auto_auto]">
                <div class="relative">
                    <x-ui.icon name="map-pin" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                    <input type="text" wire:model.live.debounce.400ms="destination" placeholder="City, country or property" class="field pl-9" aria-label="Destination">
                </div>
                <input type="date" wire:model.live="check_in" min="{{ now()->toDateString() }}" class="field" aria-label="Check-in">
                <input type="date" wire:model.live="check_out" min="{{ now()->addDay()->toDateString() }}" class="field" aria-label="Check-out">
                <select wire:model.live="guests" class="field lg:w-28" aria-label="Guests">
                    @foreach (range(1, 8) as $count)
                        <option value="{{ $count }}">{{ $count }} {{ Str::plural('guest', $count) }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="clearFilters" class="btn-ghost">Reset</button>
            </form>
        </div>
    </div>

    <div class="shell py-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">{{ Carbon::parse($check_in)->format('d M') }} — {{ Carbon::parse($check_out)->format('d M Y') }}</p>
                <h1 class="mt-1 font-serif text-3xl text-ink-900">{{ $this->pageTitle() }}</h1>
                <p class="mt-1 text-sm text-zinc-500">
                    {{ $this->results->total() }} {{ Str::plural('property', $this->results->total()) }} available for {{ $guests }} {{ Str::plural('guest', $guests) }}
                </p>
            </div>

            <label class="flex items-center gap-2 text-xs font-medium text-zinc-500">
                Sort by
                <select wire:model.live="sort" class="field w-auto py-2">
                    <option value="recommended">Recommended</option>
                    <option value="price_low">Price: low to high</option>
                    <option value="price_high">Price: high to low</option>
                    <option value="rating">Guest rating</option>
                    <option value="newest">Newest</option>
                </select>
            </label>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
            <aside class="space-y-4">
                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-ink-900">Filters</h2>
                        <button type="button" wire:click="clearFilters" class="text-xs font-semibold text-brand-700 hover:underline">Clear</button>
                    </div>

                    <div class="mt-5">
                        <p class="field-label">Property type</p>
                        <div class="space-y-2">
                            @foreach ($this->propertyTypes() as $type)
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-zinc-600">
                                    <input type="checkbox" wire:click="toggleType('{{ $type->value }}')" @checked(in_array($type->value, $types, true))
                                           class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                                    <span>{{ $type->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-5 border-t border-zinc-100 pt-4">
                        <div class="flex items-center justify-between">
                            <p class="field-label mb-0">Max price / night</p>
                            <span class="text-xs font-bold text-ink-900">{{ money($max_price) }}</span>
                        </div>
                        <input type="range" min="50" max="1000" step="25" wire:model.live="max_price" class="mt-2 w-full accent-brand-600">
                        <div class="mt-1 flex justify-between text-[10px] text-zinc-400"><span>$50</span><span>$1,000+</span></div>
                    </div>

                    <div class="mt-5 border-t border-zinc-100 pt-4">
                        <p class="field-label">Facilities</p>
                        <div class="space-y-2">
                            @foreach ($this->amenityOptions() as $amenity)
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-zinc-600">
                                    <input type="checkbox" wire:click="toggleAmenity('{{ $amenity }}')" @checked(in_array($amenity, $amenities, true))
                                           class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                                    <span>{{ $amenity }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-brand-900 p-5 text-white">
                    <p class="text-xs font-bold uppercase tracking-widest text-brand-200">Need a hand?</p>
                    <p class="mt-2 text-sm leading-relaxed text-white/80">Our stay specialists can help you choose the right property for your group.</p>
                    <a href="mailto:hello@bookstay.test" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-white underline underline-offset-4">
                        hello@bookstay.test
                    </a>
                </div>
            </aside>

            <div>
                <div class="space-y-4">
                    @forelse ($this->results as $property)
                        <article class="card group flex flex-col overflow-hidden sm:flex-row">
                            <a href="{{ route('properties.show', $property) }}" class="relative block shrink-0 overflow-hidden bg-zinc-100 sm:w-72">
                                <img src="{{ $property->coverImage() }}" alt="{{ $property->name }}"
                                     class="h-48 w-full object-cover transition duration-500 group-hover:scale-[1.03] sm:h-full" loading="lazy" onerror="this.style.display='none'">
                                @if ($property->is_featured)
                                    <span class="absolute left-3 top-3 rounded-full bg-sand-500 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-white">Featured</span>
                                @endif
                            </a>

                            <div class="flex flex-1 flex-col gap-3 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700">{{ $property->type->label() }}</p>
                                        <a href="{{ route('properties.show', $property) }}" class="mt-0.5 block text-lg font-semibold tracking-tight text-ink-900 hover:text-brand-700">{{ $property->name }}</a>
                                        <p class="mt-1 flex items-center gap-1 text-xs text-zinc-500">
                                            <x-ui.icon name="map-pin" class="size-3.5 text-zinc-400" />
                                            {{ $property->locationLabel() }}
                                        </p>
                                    </div>

                                    @if ($property->rating)
                                        <div class="text-right">
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-1 text-sm font-bold text-brand-800">
                                                {{ number_format((float) $property->rating, 1) }}
                                                <x-ui.icon name="star" class="size-3.5 text-sand-500" />
                                            </span>
                                            <p class="mt-1 text-[10px] text-zinc-400">{{ number_format($property->reviews_count) }} reviews</p>
                                        </div>
                                    @endif
                                </div>

                                <p class="line-clamp-2 text-xs leading-relaxed text-zinc-500">{{ Str::limit(strip_tags($property->description), 180) }}</p>

                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (array_slice($property->amenities ?? [], 0, 4) as $amenity)
                                        <span class="rounded-md bg-zinc-100 px-2 py-1 text-[11px] font-medium text-zinc-600">{{ $amenity }}</span>
                                    @endforeach
                                </div>

                                <div class="mt-auto flex flex-wrap items-end justify-between gap-3 border-t border-zinc-100 pt-3">
                                    <p class="text-xs text-emerald-700">
                                        <span class="font-semibold">{{ $property->available_rooms }}</span>
                                        {{ Str::plural('room', $property->available_rooms) }} left for your dates
                                    </p>
                                    <div class="flex items-center gap-3">
                                        <p class="text-right">
                                            <span class="block text-[10px] uppercase tracking-wide text-zinc-400">from</span>
                                            <span class="text-lg font-bold text-ink-900">{{ money($property->from_price ?? $property->nightlyRateFrom(), $property->business) }}</span>
                                            <span class="text-[11px] text-zinc-500">/ night</span>
                                        </p>
                                        <a href="{{ route('properties.show', ['property' => $property, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests]) }}" class="btn-primary btn-sm">View rooms</a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    @empty
                        <x-ui.empty title="No stays match those filters" description="Try widening your dates, increasing the price range or removing a facility filter." icon="search">
                            <button type="button" wire:click="clearFilters" class="btn-primary">Clear filters</button>
                        </x-ui.empty>
                    @endforelse
                </div>

                {{ $this->results->links('partials.pagination') }}
            </div>
        </div>
    </div>
</div>
