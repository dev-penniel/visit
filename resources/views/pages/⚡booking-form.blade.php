<?php

use App\Models\Property;
use App\Models\Room;
use App\Services\AvailabilityService;
use App\Services\BookingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.public')] #[Title('Complete your booking — BookStay')] class extends Component {
    public Property $property;

    public Room $room;

    #[Url]
    public string $check_in = '';

    #[Url]
    public string $check_out = '';

    public int $adults = 2;

    public int $children = 0;

    public string $guest_name = '';

    public string $guest_email = '';

    public string $guest_phone = '';

    public string $special_requests = '';

    public function mount(Property $property, Room $room): void
    {
        abort_unless($room->property_id === $property->id, 404);
        abort_unless($property->is_active && $room->is_active && $property->business?->isApproved(), 404);

        $this->property = $property->load('business');
        $this->room = $room->load(['rates', 'category']);

        $user = auth()->user();
        $this->guest_name = $user->name;
        $this->guest_email = $user->email;
        $this->guest_phone = $user->phone ?? '';

        $this->check_in = $this->check_in ?: now()->addDay()->toDateString();
        $this->check_out = $this->check_out ?: now()->addDays(3)->toDateString();
        $this->adults = min(max($this->adults, 1), max(1, $room->max_adults));
    }

    #[Computed]
    public function nights(): int
    {
        return max(0, (int) Carbon::parse($this->check_in)->diffInDays(Carbon::parse($this->check_out)));
    }

    #[Computed]
    public function pricing(): array
    {
        return app(AvailabilityService::class)->priceStay(
            $this->room,
            Carbon::parse($this->check_in),
            Carbon::parse($this->check_out),
        );
    }

    #[Computed]
    public function isAvailable(): bool
    {
        if ($this->nights < 1) {
            return false;
        }

        return app(AvailabilityService::class)->isRoomAvailable(
            $this->room,
            Carbon::parse($this->check_in),
            Carbon::parse($this->check_out),
        );
    }

    public function updatedCheckIn(): void
    {
        if ($this->check_out && $this->check_out <= $this->check_in) {
            $this->check_out = Carbon::parse($this->check_in)->addDay()->toDateString();
        }

        unset($this->nights, $this->pricing, $this->isAvailable);
    }

    public function updatedCheckOut(): void
    {
        unset($this->nights, $this->pricing, $this->isAvailable);
    }

    public function submit(BookingService $bookings)
    {
        $validated = $this->validate([
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:'.$this->room->max_adults],
            'children' => ['required', 'integer', 'min:0', 'max:'.$this->room->max_children],
            'guest_name' => ['required', 'string', 'max:120'],
            'guest_email' => ['required', 'email', 'max:190'],
            'guest_phone' => ['required', 'string', 'max:40'],
            'special_requests' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $this->isAvailable) {
            $this->addError('room', 'This room is no longer available for those dates. Please adjust your dates.');

            return;
        }

        $booking = $bookings->create([
            'room_id' => $this->room->id,
            'check_in' => $validated['check_in'],
            'check_out' => $validated['check_out'],
            'adults' => $validated['adults'],
            'children' => $validated['children'],
            'guest_name' => $validated['guest_name'],
            'guest_email' => $validated['guest_email'],
            'guest_phone' => $validated['guest_phone'],
            'special_requests' => $validated['special_requests'] ?? null,
        ], auth()->user());

        return $this->redirect($booking->statusPageUrl(), navigate: true);
    }
};
?>

<div class="shell py-8">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('properties.show', ['property' => $property, 'check_in' => $check_in, 'check_out' => $check_out]) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline">
                <x-ui.icon name="arrow-left" class="size-3.5" /> Back to property
            </a>
            <h1 class="mt-2 font-serif text-3xl text-ink-900">Complete your reservation</h1>
            <p class="mt-1 text-sm text-zinc-500">{{ $property->name }} · {{ $property->locationLabel() }}</p>
        </div>

        <div class="hidden items-center gap-2 text-xs font-semibold text-zinc-400 sm:flex">
            <span class="rounded-full bg-brand-600 px-3 py-1 text-white">1 · Your stay</span>
            <span class="rounded-full bg-ink-900 px-3 py-1 text-white">2 · Payment</span>
            <span class="rounded-full bg-zinc-100 px-3 py-1">3 · Confirmation</span>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <form wire:submit="submit" class="space-y-5">
            <section class="card p-6">
                <h2 class="section-title">Your stay</h2>
                <p class="mt-1 text-xs text-zinc-500">Availability is re-checked on the server when you submit.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="check_in">Check-in</label>
                        <input id="check_in" type="date" wire:model.live="check_in" min="{{ now()->toDateString() }}" class="field">
                        @error('check_in') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="check_out">Check-out</label>
                        <input id="check_out" type="date" wire:model.live="check_out" min="{{ now()->addDay()->toDateString() }}" class="field">
                        @error('check_out') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="adults">Adults</label>
                        <select id="adults" wire:model.live="adults" class="field">
                            @foreach (range(1, max(1, $room->max_adults)) as $count)
                                <option value="{{ $count }}">{{ $count }} {{ Str::plural('adult', $count) }}</option>
                            @endforeach
                        </select>
                        @error('adults') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="children">Children</label>
                        <select id="children" wire:model.live="children" class="field" @disabled($room->max_children === 0)>
                            @foreach (range(0, max(0, $room->max_children)) as $count)
                                <option value="{{ $count }}">{{ $count }} {{ Str::plural('child', $count) }}</option>
                            @endforeach
                        </select>
                        @error('children') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @if (! $this->isAvailable)
                    <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-3 text-xs text-amber-800">
                        <x-ui.icon name="alert" class="mt-0.5 size-4 shrink-0" />
                        <p>This room isn't available for the selected dates. Choose different dates or go back and pick another room.</p>
                    </div>
                @endif

                @error('room') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </section>

            <section class="card p-6">
                <h2 class="section-title">Guest details</h2>
                <p class="mt-1 text-xs text-zinc-500">We'll send your booking confirmation and payment updates here.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="field-label" for="guest_name">Full name</label>
                        <input id="guest_name" type="text" wire:model="guest_name" required autocomplete="name" class="field">
                        @error('guest_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="guest_email">Email address</label>
                        <input id="guest_email" type="email" wire:model="guest_email" required autocomplete="email" class="field">
                        @error('guest_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="guest_phone">Phone number</label>
                        <input id="guest_phone" type="tel" wire:model="guest_phone" required autocomplete="tel" class="field" placeholder="+27 82 000 0000">
                        @error('guest_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label" for="special_requests">Special requests <span class="normal-case text-zinc-400">(optional)</span></label>
                        <textarea id="special_requests" wire:model="special_requests" rows="3" class="field" placeholder="Late check-in, high floor, dietary needs..."></textarea>
                        @error('special_requests') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">How payment works</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="text-xs font-bold text-brand-700">1. Book now</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">We hold your room for a limited time while you pay.</p>
                    </div>
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="text-xs font-bold text-brand-700">2. Bank transfer</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">Transfer the total using your booking reference.</p>
                    </div>
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <p class="text-xs font-bold text-brand-700">3. Upload POP</p>
                        <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">The host verifies your proof of payment and confirms.</p>
                    </div>
                </div>
            </section>

            <div class="flex flex-col-reverse items-center justify-between gap-3 sm:flex-row">
                <p class="max-w-md text-[11px] leading-relaxed text-zinc-500">
                    By reserving you agree to the property's house rules and cancellation policy. No payment is taken automatically.
                </p>
                <button type="submit" class="btn-primary w-full sm:w-auto" wire:loading.attr="disabled" @disabled(! $this->isAvailable)>
                    <span wire:loading.remove wire:target="submit">Reserve now</span>
                    <span wire:loading wire:target="submit">Reserving…</span>
                    <x-ui.icon name="arrow-right" class="size-4" />
                </button>
            </div>
        </form>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card overflow-hidden">
                <div class="relative h-40 bg-zinc-100">
                    @if ($room->coverImage())
                        <img src="{{ $room->coverImage() }}" alt="{{ $room->name }}" class="size-full object-cover" onerror="this.style.display='none'">
                    @else
                        <img src="{{ $property->coverImage() }}" alt="{{ $property->name }}" class="size-full object-cover" onerror="this.style.display='none'">
                    @endif
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink-900/80 to-transparent p-4">
                        <p class="text-sm font-semibold text-white">{{ $room->name }}</p>
                        <p class="text-[11px] text-white/70">{{ $property->name }} · {{ $property->locationLabel() }}</p>
                    </div>
                </div>

                <div class="p-5">
                    <h3 class="text-sm font-semibold text-ink-900">Price summary</h3>

                    <dl class="mt-3 space-y-2 text-xs text-zinc-600">
                        <div class="flex justify-between">
                            <dt>{{ $this->nights }} {{ Str::plural('night', $this->nights) }} stay</dt>
                            <dd class="font-medium text-ink-900">{{ money($this->pricing['subtotal'], $property->business) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Average nightly rate</dt>
                            <dd>{{ money($this->pricing['average'], $property->business) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Guests</dt>
                            <dd>{{ $adults + $children }} {{ Str::plural('guest', $adults + $children) }}</dd>
                        </div>
                        <div class="flex justify-between border-t border-zinc-100 pt-2">
                            <dt>Check-in</dt>
                            <dd>{{ $property->check_in_time }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt>Check-out</dt>
                            <dd>{{ $property->check_out_time }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex items-end justify-between border-t border-zinc-100 pt-4">
                        <span class="text-sm font-semibold text-ink-900">Total due</span>
                        <span class="text-xl font-bold text-ink-900">{{ money($this->pricing['subtotal'], $property->business) }}</span>
                    </div>
                    <p class="mt-1 text-[10px] text-zinc-400">Taxes and fees included. Payment by bank transfer.</p>

                    @if ($this->nights > 0)
                        <div class="mt-4 rounded-xl bg-brand-50 p-3 text-[11px] leading-relaxed text-brand-800">
                            <strong>{{ Carbon::parse($check_in)->format('D, d M') }}</strong> → <strong>{{ Carbon::parse($check_out)->format('D, d M Y') }}</strong>
                            <br>{{ $this->nights }} {{ Str::plural('night', $this->nights) }} · {{ $room->beds }} {{ Str::plural('bed', $room->beds) }}
                        </div>
                    @endif
                </div>
            </div>

            <div class="card p-5">
                <div class="flex items-center gap-2 text-xs font-semibold text-ink-900">
                    <x-ui.icon name="shield" class="size-4 text-brand-600" />
                    Cancellation policy
                </div>
                <p class="mt-2 text-[11px] leading-relaxed text-zinc-500">
                    {{ $property->cancellation_policy ?: 'Free cancellation up to '.$property->free_cancellation_days.' days before check-in. After that the first night is non-refundable.' }}
                </p>
            </div>
        </aside>
    </div>
</div>
