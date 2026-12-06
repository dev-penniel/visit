<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Property;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('My account — BookStay')] class extends Component {
    #[Computed]
    public function upcoming()
    {
        return auth()->user()->bookings()
            ->with(['property.business', 'room'])
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::AwaitingVerification, BookingStatus::PendingPayment])
            ->where('check_out', '>=', now())
            ->orderBy('check_in')
            ->get();
    }

    #[Computed]
    public function recent()
    {
        return auth()->user()->bookings()
            ->with(['property.business', 'room'])
            ->latest()
            ->take(5)
            ->get();
    }

    #[Computed]
    public function stats(): array
    {
        $bookings = auth()->user()->bookings();

        return [
            'upcoming' => (clone $bookings)->where('check_in', '>=', now())->count(),
            'pending' => (clone $bookings)->whereIn('status', [BookingStatus::PendingPayment, BookingStatus::AwaitingVerification])->count(),
            'nights' => (clone $bookings)->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])->sum('nights'),
            'spent' => (clone $bookings)->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])->sum('total'),
        ];
    }

    #[Computed]
    public function recommendations()
    {
        return Property::query()->visible()->with('business')->orderByDesc('rating')->take(3)->get();
    }
};
?>

<div class="space-y-6">
    <x-ui.page-header title="Welcome back, {{ auth()->user()->name }}" subtitle="Track upcoming stays, payments and booking history in one place.">
        <a href="{{ route('search') }}" class="btn-primary">
            <x-ui.icon name="search" class="size-4" /> Find a stay
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Upcoming stays" :value="$this->stats['upcoming']" icon="calendar" hint="Confirmed and pending reservations" />
        <x-ui.stat label="Awaiting payment" :value="$this->stats['pending']" icon="receipt" tone="sand" hint="Upload POP to secure your room" />
        <x-ui.stat label="Nights booked" :value="$this->stats['nights']" icon="clock" tone="emerald" hint="Across all confirmed stays" />
        <x-ui.stat label="Total spent" :value="money($this->stats['spent'])" icon="credit-card" tone="sky" hint="Confirmed and completed bookings" />
    </div>

    @if ($this->upcoming->isNotEmpty())
        @php $next = $this->upcoming->first(); @endphp
        <div class="card overflow-hidden">
            <div class="grid gap-0 md:grid-cols-[1.2fr_1fr]">
                <div class="relative min-h-52 bg-zinc-100">
                    <img src="{{ $next->property->coverImage() }}" alt="{{ $next->property->name }}" class="absolute inset-0 size-full object-cover" onerror="this.style.display='none'">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink-900/80 via-transparent to-transparent"></div>
                    <div class="absolute bottom-4 left-5 right-5">
                        <span class="badge bg-white/90 text-ink-900">Your next stay</span>
                        <h2 class="mt-2 text-xl font-semibold text-white">{{ $next->property->name }}</h2>
                        <p class="text-xs text-white/75">{{ $next->property->locationLabel() }} · {{ $next->room->name }}</p>
                    </div>
                </div>

                <div class="flex flex-col justify-between p-5">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="stat-label">Check-in</p>
                                <p class="mt-1 text-lg font-semibold text-ink-900">{{ $next->check_in->format('D, d M Y') }}</p>
                                <p class="text-xs text-zinc-500">from {{ $next->property->check_in_time }}</p>
                            </div>
                            <x-ui.status-badge :status="$next->status" />
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-xl bg-zinc-50 p-3 text-xs">
                            <div>
                                <p class="text-zinc-500">Check-out</p>
                                <p class="mt-0.5 font-semibold text-ink-900">{{ $next->check_out->format('D, d M') }}</p>
                            </div>
                            <div>
                                <p class="text-zinc-500">Guests</p>
                                <p class="mt-0.5 font-semibold text-ink-900">{{ $next->adults + $next->children }}</p>
                            </div>
                        </div>

                        <p class="mt-3 text-xs text-zinc-500">Booking reference <span class="font-mono font-semibold text-ink-900">{{ $next->reference }}</span> · Total {{ money($next->total, $next->business) }}</p>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ $next->statusPageUrl() }}" class="btn-primary btn-sm">Manage booking</a>
                        <a href="{{ route('properties.show', $next->property) }}" class="btn-ghost btn-sm">View property</a>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                <h2 class="section-title">Recent bookings</h2>
                <a href="{{ route('account.bookings.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">View all</a>
            </div>

            @if ($this->recent->isEmpty())
                <div class="p-6">
                    <x-ui.empty title="No bookings yet" description="Explore handpicked stays and book your first trip." icon="calendar">
                        <a href="{{ route('search') }}" class="btn-primary">Explore stays</a>
                    </x-ui.empty>
                </div>
            @else
                <div class="divide-y divide-zinc-100">
                    @foreach ($this->recent as $booking)
                        <a href="{{ $booking->statusPageUrl() }}" class="flex items-center gap-4 px-5 py-4 transition hover:bg-zinc-50/70">
                            <img src="{{ $booking->property->coverImage() }}" alt="" class="size-12 rounded-xl object-cover" loading="lazy" onerror="this.style.display='none'">
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-1 text-sm font-semibold text-ink-900">{{ $booking->property->name }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500">{{ $booking->check_in->format('d M') }} — {{ $booking->check_out->format('d M Y') }} · {{ $booking->nightsLabel() }}</p>
                            </div>
                            <div class="text-right">
                                <x-ui.status-badge :status="$booking->status" />
                                <p class="mt-1 text-xs font-semibold text-ink-900">{{ money($booking->total, $booking->business) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="space-y-4">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Profile</h2>
                <div class="mt-3 flex items-center gap-3">
                    <span class="flex size-11 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">{{ initials(auth()->user()->name) }}</span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-ink-900">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('profile.edit') }}" class="btn-ghost btn-sm">Edit profile</a>
                    <a href="{{ route('security.edit') }}" class="btn-ghost btn-sm">Security</a>
                </div>
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Recommended for you</h2>
                <div class="mt-3 space-y-3">
                    @foreach ($this->recommendations as $property)
                        <a href="{{ route('properties.show', $property) }}" class="flex gap-3 rounded-xl p-2 transition hover:bg-zinc-50">
                            <img src="{{ $property->coverImage() }}" alt="" class="size-14 shrink-0 rounded-lg object-cover" loading="lazy" onerror="this.style.display='none'">
                            <div class="min-w-0">
                                <p class="line-clamp-1 text-xs font-semibold text-ink-900">{{ $property->name }}</p>
                                <p class="text-[11px] text-zinc-500">{{ $property->city }}</p>
                                @if ($property->nightlyRateFrom())
                                    <p class="mt-0.5 text-[11px] font-bold text-brand-700">{{ money($property->nightlyRateFrom(), $property->business) }} / night</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </aside>
    </div>
</div>
