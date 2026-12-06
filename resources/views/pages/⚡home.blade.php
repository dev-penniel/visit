<?php

use App\Models\Property;
use App\Models\SubscriptionPlan;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.public')] #[Title('BookStay — Handpicked stays, effortless booking')] class extends Component {
    public string $destination = '';
    public string $check_in = '';
    public string $check_out = '';
    public int $guests = 2;

    public function mount(): void
    {
        $this->check_in = now()->addDay()->toDateString();
        $this->check_out = now()->addDays(3)->toDateString();
    }

    #[Computed]
    public function featured()
    {
        return Property::query()
            ->visible()
            ->with(['business', 'rooms'])
            ->where('is_featured', true)
            ->latest()
            ->take(6)
            ->get();
    }

    #[Computed]
    public function latest()
    {
        return Property::query()
            ->visible()
            ->with(['business', 'rooms'])
            ->latest()
            ->take(3)
            ->get();
    }

    #[Computed]
    public function destinations()
    {
        return Property::query()
            ->visible()
            ->selectRaw('city, country, count(*) as stays, min(id) as sample_id')
            ->whereNotNull('city')
            ->groupBy('city', 'country')
            ->orderByDesc('stays')
            ->take(6)
            ->get();
    }

    #[Computed]
    public function plans()
    {
        return SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->get();
    }

    public function search()
    {
        $this->validate([
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'guests' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        return $this->redirect(route('search', array_filter([
            'destination' => $this->destination,
            'check_in' => $this->check_in,
            'check_out' => $this->check_out,
            'guests' => $this->guests,
        ])), navigate: true);
    }
};
?>

<div>
    <section class="relative overflow-hidden bg-ink-900">
        <img src="https://images.unsplash.com/photo-1571896349842-33c89424de2d?auto=format&fit=crop&w=2000&q=80"
             alt="Resort at golden hour" class="absolute inset-0 size-full object-cover opacity-60" onerror="this.style.display='none'">
        <div class="absolute inset-0 bg-gradient-to-b from-ink-900/70 via-ink-900/40 to-ink-900/80"></div>

        <div class="shell relative py-16 sm:py-24 lg:py-28">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider text-white/90 backdrop-blur">
                    <x-ui.icon name="sparkles" class="size-3.5" />
                    Curated stays across Africa & beyond
                </span>

                <h1 class="mt-5 font-serif text-4xl leading-[1.1] text-white sm:text-5xl lg:text-6xl">
                    Find a place that feels<br class="hidden sm:block"> like your kind of stay.
                </h1>

                <p class="mt-4 max-w-xl text-sm leading-relaxed text-white/80 sm:text-base">
                    Boutique hotels, family guesthouses, safari lodges and ocean-front resorts — booked direct, with honest prices and secure proof-of-payment booking.
                </p>
            </div>

            <div class="mt-8 max-w-4xl rounded-2xl bg-white p-3 shadow-[var(--shadow-float)] sm:p-4">
                <form wire:submit="search" class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_auto]">
                    <div class="relative">
                        <x-ui.icon name="map-pin" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                        <input type="text" wire:model="destination" placeholder="Where are you going?"
                               class="field pl-9" aria-label="Destination">
                    </div>

                    <div>
                        <input type="date" wire:model="check_in" min="{{ now()->toDateString() }}"
                               class="field" aria-label="Check-in date">
                    </div>

                    <div>
                        <input type="date" wire:model="check_out" min="{{ now()->addDay()->toDateString() }}"
                               class="field" aria-label="Check-out date">
                    </div>

                    <div class="flex gap-2">
                        <div class="relative flex-1 lg:w-28">
                            <x-ui.icon name="users" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                            <select wire:model="guests" class="field appearance-none pl-9" aria-label="Guests">
                                @foreach (range(1, 8) as $count)
                                    <option value="{{ $count }}">{{ $count }} {{ Str::plural('guest', $count) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn-primary shrink-0 px-5">
                            <x-ui.icon name="search" class="size-4" />
                            <span class="hidden sm:inline">Search</span>
                        </button>
                    </div>
                </form>

                @error('check_out')
                    <p class="mt-2 px-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs text-white/75">
                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="shield" class="size-4" /> Verified hosts</span>
                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="credit-card" class="size-4" /> Manual bank transfer with POP verification</span>
                <span class="inline-flex items-center gap-1.5"><x-ui.icon name="check-circle" class="size-4" /> Free cancellation options</span>
            </div>
        </div>
    </section>

    <section class="shell -mt-8 relative z-10">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $stats = [
                    ['value' => $this->featured->count().'+', 'label' => 'Curated properties', 'icon' => 'building'],
                    ['value' => $this->destinations->count(), 'label' => 'Destinations', 'icon' => 'map-pin'],
                    ['value' => '24/7', 'label' => 'Host support', 'icon' => 'clock'],
                    ['value' => '100%', 'label' => 'Verified payments', 'icon' => 'shield'],
                ];
            @endphp
            @foreach ($stats as $stat)
                <div class="card flex items-center gap-3 p-4">
                    <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                        <x-ui.icon :name="$stat['icon']" class="size-5" />
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-ink-900">{{ $stat['value'] }}</p>
                        <p class="text-xs text-zinc-500">{{ $stat['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="shell mt-16">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">Featured stays</p>
                <h2 class="mt-1 font-serif text-3xl text-ink-900 sm:text-4xl">Places our guests love</h2>
                <p class="mt-2 max-w-xl text-sm text-zinc-500">A short list of standout properties with excellent hospitality, location and value.</p>
            </div>
            <a href="{{ route('search') }}" class="btn-ghost">
                Explore all stays
                <x-ui.icon name="arrow-right" class="size-4" />
            </a>
        </div>

        <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($this->featured as $property)
                <x-property-card :property="$property" />
            @endforeach
        </div>
    </section>

    <section class="shell mt-16">
        <div class="rounded-3xl bg-ink-900 p-6 sm:p-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-widest text-brand-300">Popular destinations</p>
                    <h2 class="mt-1 font-serif text-3xl text-white sm:text-4xl">Start with a city</h2>
                </div>
                <p class="max-w-sm text-sm text-white/60">Discover stays in the destinations our travellers search for most.</p>
            </div>

            <div class="mt-7 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->destinations as $destination)
                    @php
                        $sample = \App\Models\Property::find($destination->sample_id);
                    @endphp
                    <a href="{{ route('search', ['destination' => $destination->city]) }}"
                       class="group relative flex h-32 overflow-hidden rounded-2xl border border-white/10 bg-white/5">
                        @if ($sample)
                            <img src="{{ $sample->coverImage() }}" alt="{{ $destination->city }}" class="absolute inset-0 size-full object-cover opacity-60 transition duration-500 group-hover:scale-105 group-hover:opacity-70" loading="lazy" onerror="this.style.display='none'">
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-t from-ink-900/90 to-ink-900/10"></div>
                        <div class="relative mt-auto flex w-full items-end justify-between p-4">
                            <div>
                                <p class="text-base font-semibold text-white">{{ $destination->city }}</p>
                                <p class="text-xs text-white/70">{{ $destination->country }} · {{ $destination->stays }} {{ Str::plural('stay', $destination->stays) }}</p>
                            </div>
                            <span class="flex size-8 items-center justify-center rounded-full bg-white/15 text-white transition group-hover:bg-brand-500">
                                <x-ui.icon name="arrow-right" class="size-4" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section class="shell mt-16">
        <div class="grid gap-6 lg:grid-cols-[1.1fr_0.9fr]">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700">New on BookStay</p>
                <h2 class="mt-1 font-serif text-3xl text-ink-900">Freshly listed</h2>
                <p class="mt-2 text-sm text-zinc-500">The newest properties to join the marketplace, hand-reviewed before going live.</p>

                <div class="mt-6 space-y-3">
                    @foreach ($this->latest as $property)
                        <a href="{{ route('properties.show', $property) }}" class="card flex gap-4 overflow-hidden p-3 transition hover:shadow-[var(--shadow-float)]">
                            <img src="{{ $property->coverImage() }}" alt="{{ $property->name }}" class="size-24 shrink-0 rounded-xl object-cover" loading="lazy" onerror="this.style.display='none'">
                            <div class="min-w-0 flex-1 py-1">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700">{{ $property->type->label() }} · {{ $property->locationLabel() }}</p>
                                <h3 class="mt-0.5 line-clamp-1 text-sm font-semibold text-ink-900">{{ $property->name }}</h3>
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-zinc-500">{{ Str::limit(strip_tags($property->description), 110) }}</p>
                                @if ($property->nightlyRateFrom())
                                    <p class="mt-1.5 text-sm font-bold text-ink-900">{{ money($property->nightlyRateFrom(), $property->business) }} <span class="text-xs font-normal text-zinc-400">/ night</span></p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="relative h-40 bg-ink-900">
                    <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=1200&q=80" alt="Hotel partner" class="absolute inset-0 size-full object-cover opacity-60" onerror="this.style.display='none'">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink-900/80 to-transparent"></div>
                    <div class="absolute bottom-4 left-5">
                        <p class="text-xs font-bold uppercase tracking-widest text-brand-300">For accommodation owners</p>
                        <h2 class="mt-1 text-2xl font-semibold text-white">Grow direct bookings</h2>
                    </div>
                </div>

                <div class="p-5">
                    <p class="text-sm leading-relaxed text-zinc-600">Join a marketplace built for independent hospitality. Manage properties, rooms and proof-of-payment bookings from one elegant workspace.</p>

                    <ul class="mt-4 space-y-2.5 text-sm text-zinc-600">
                        <li class="flex items-start gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 text-brand-600" /> Multi-property and multi-room management</li>
                        <li class="flex items-start gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 text-brand-600" /> Live availability calendar with double-booking protection</li>
                        <li class="flex items-start gap-2"><x-ui.icon name="check" class="mt-0.5 size-4 text-brand-600" /> POP verification and subscription billing</li>
                    </ul>

                    <div class="mt-5 flex flex-wrap items-center gap-2">
                        <a href="{{ route('partner.register') }}" class="btn-primary">List your property</a>
                        <a href="{{ route('login') }}" class="btn-ghost">Partner sign in</a>
                    </div>

                    <div class="mt-5 grid grid-cols-3 gap-2 border-t border-zinc-100 pt-4">
                        @foreach ($this->plans->take(3) as $plan)
                            <div class="rounded-xl bg-zinc-50 p-2.5 text-center">
                                <p class="text-[10px] font-bold uppercase tracking-wide text-zinc-500">{{ $plan->name }}</p>
                                <p class="mt-1 text-sm font-bold text-ink-900">{{ money($plan->monthly_price) }}</p>
                                <p class="text-[10px] text-zinc-400">per month</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="shell mt-16">
        <div class="card grid gap-6 p-6 sm:grid-cols-3 sm:p-8">
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><x-ui.icon name="search" class="size-5" /></span>
                <div>
                    <h3 class="text-sm font-semibold text-ink-900">Search with confidence</h3>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500">Real-time availability checked on our servers — no double bookings.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sand-100 text-sand-700"><x-ui.icon name="receipt" class="size-5" /></span>
                <div>
                    <h3 class="text-sm font-semibold text-ink-900">Pay by bank transfer</h3>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500">Upload proof of payment securely. Hosts verify every transaction.</p>
                </div>
            </div>
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><x-ui.icon name="shield" class="size-5" /></span>
                <div>
                    <h3 class="text-sm font-semibold text-ink-900">Stay protected</h3>
                    <p class="mt-1 text-xs leading-relaxed text-zinc-500">Private documents, audit trails and verified hosts at every step.</p>
                </div>
            </div>
        </div>
    </section>
</div>
