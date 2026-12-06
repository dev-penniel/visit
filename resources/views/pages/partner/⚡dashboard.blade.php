<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Business dashboard — BookStay')] class extends Component {
    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    #[Computed]
    public function stats(): array
    {
        $business = $this->business();
        $today = now()->startOfDay();

        $rooms = Room::query()->where('business_id', $business->id)->where('is_active', true);
        $totalRooms = (clone $rooms)->count();

        $occupied = Booking::query()
            ->where('business_id', $business->id)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])
            ->where('check_in', '<=', $today)
            ->where('check_out', '>', $today)
            ->distinct('room_id')
            ->count('room_id');

        $blockedToday = DB::table('room_blocks')
            ->join('rooms', 'rooms.id', '=', 'room_blocks.room_id')
            ->where('rooms.business_id', $business->id)
            ->where('starts_on', '<=', $today->toDateString())
            ->where('ends_on', '>=', $today->toDateString())
            ->count();

        $bookingBase = Booking::query()->where('business_id', $business->id);

        return [
            'properties' => Property::query()->where('business_id', $business->id)->count(),
            'rooms' => $totalRooms,
            'occupied' => $occupied,
            'available' => max(0, $totalRooms - $occupied - $blockedToday),
            'pending' => (clone $bookingBase)->where('status', BookingStatus::PendingPayment)->count(),
            'confirmed' => (clone $bookingBase)->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])->count(),
            'pending_pops' => \App\Models\PaymentProof::query()->where('business_id', $business->id)->where('status', PaymentStatus::Pending)->count(),
            'check_ins' => (clone $bookingBase)->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])->whereDate('check_in', $today)->count(),
            'check_outs' => (clone $bookingBase)->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])->whereDate('check_out', $today)->count(),
            'revenue' => (clone $bookingBase)
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])
                ->whereBetween('check_in', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
            'occupancy' => $totalRooms > 0 ? (int) round(($occupied / $totalRooms) * 100) : 0,
        ];
    }

    #[Computed]
    public function recentBookings()
    {
        return Booking::query()
            ->where('business_id', $this->business()->id)
            ->with(['property', 'room', 'customer'])
            ->latest()
            ->take(6)
            ->get();
    }

    #[Computed]
    public function arrivals()
    {
        return Booking::query()
            ->where('business_id', $this->business()->id)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])
            ->whereBetween('check_in', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->with(['property', 'room'])
            ->orderBy('check_in')
            ->take(5)
            ->get();
    }

    #[Computed]
    public function revenueChart(): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));

        $data = $months->map(function (\Carbon\CarbonInterface $month) {
            $total = Booking::query()
                ->where('business_id', $this->business()->id)
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])
                ->whereBetween('check_in', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('total');

            return [
                'label' => $month->format('M'),
                'value' => (float) $total,
            ];
        });

        $max = max(1, $data->max('value'));

        return [
            'points' => $data->map(fn (array $point) => [
                ...$point,
                'height' => (int) round(($point['value'] / $max) * 100),
            ])->all(),
            'max' => $max,
        ];
    }
};
?>

@php
    $business = $this->business();
    $subscription = $business->activeSubscription();
    $stats = $this->stats;
@endphp

<div class="space-y-6">
    <x-ui.page-header :title="$business->name" subtitle="Your workspace at a glance — bookings, occupancy and revenue.">
        <a href="{{ route('partner.properties.create') }}" class="btn-ghost"><x-ui.icon name="plus" class="size-4" /> Add property</a>
        <a href="{{ route('partner.calendar') }}" class="btn-primary"><x-ui.icon name="calendar" class="size-4" /> Booking calendar</a>
    </x-ui.page-header>

    @if (! $subscription)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
            <div class="flex items-start gap-3">
                <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                <div>
                    <p class="text-sm font-semibold text-amber-900">Your subscription is not active</p>
                    <p class="text-xs text-amber-800">Choose a plan and submit payment to unlock property, room and staff management.</p>
                </div>
            </div>
            <a href="{{ route('partner.subscription.index') }}" class="btn-primary btn-sm">Manage subscription</a>
        </div>
    @elseif ($subscription->daysRemaining() !== null && $subscription->daysRemaining() <= 14)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
            <div class="flex items-start gap-3">
                <x-ui.icon name="clock" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                <div>
                    <p class="text-sm font-semibold text-amber-900">Subscription expires in {{ $subscription->daysRemaining() }} days</p>
                    <p class="text-xs text-amber-800">Renew early to avoid losing access to management features.</p>
                </div>
            </div>
            <a href="{{ route('partner.subscription.index') }}" class="btn-primary btn-sm">Renew plan</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Properties" :value="$stats['properties']" icon="building" :hint="$stats['rooms'].' rooms · '.$subscription?->plan->name ?? 'No plan'" />
        <x-ui.stat label="Occupancy today" :value="$stats['occupancy'].'%'" icon="bed" tone="sand" :hint="$stats['occupied'].' occupied · '.$stats['available'].' available'" />
        <x-ui.stat label="Pending bookings" :value="$stats['pending']" icon="clock" tone="sky" :hint="$stats['confirmed'].' confirmed bookings'" />
        <x-ui.stat label="Revenue this month" :value="money($stats['revenue'], $business)" icon="chart" tone="emerald" hint="Confirmed stays checking in this month" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Today's check-ins" :value="$stats['check_ins']" icon="arrow-right" />
        <x-ui.stat label="Today's check-outs" :value="$stats['check_outs']" icon="arrow-left" tone="sky" />
        <x-ui.stat label="Pending payments" :value="$stats['pending_pops']" icon="receipt" tone="rose" hint="Proofs awaiting verification" />
        <x-ui.stat label="Available rooms" :value="$stats['available']" icon="check-circle" tone="emerald" />
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <div class="card p-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="section-title">Revenue trend</h2>
                    <p class="text-xs text-zinc-500">Last 6 months of confirmed booking value</p>
                </div>
                <span class="badge bg-brand-50 text-brand-700">Peak {{ money($this->revenueChart['max'], $business) }}</span>
            </div>

            <div class="mt-6 flex h-48 items-end gap-3">
                @foreach ($this->revenueChart['points'] as $point)
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <div class="relative flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400 transition-all duration-300 group-hover:from-brand-700 group-hover:to-brand-500"
                                 style="height: {{ max(4, $point['height']) }}%"
                                 title="{{ money($point['value'], $business) }}"></div>
                        </div>
                        <span class="text-[10px] font-semibold uppercase tracking-wide text-zinc-400">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card p-5">
            <div class="flex items-center justify-between">
                <h2 class="section-title">Upcoming arrivals</h2>
                <a href="{{ route('partner.bookings.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">All bookings</a>
            </div>

            @if ($this->arrivals->isEmpty())
                <div class="mt-4">
                    <x-ui.empty title="No arrivals this week" description="New confirmed stays will show up here." icon="calendar" />
                </div>
            @else
                <div class="mt-3 divide-y divide-zinc-100">
                    @foreach ($this->arrivals as $arrival)
                        <a href="{{ route('partner.bookings.show', $arrival) }}" class="flex items-center gap-3 py-3">
                            <div class="flex size-10 flex-col items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                                <span class="text-[10px] font-bold uppercase">{{ $arrival->check_in->format('M') }}</span>
                                <span class="text-sm font-bold leading-none">{{ $arrival->check_in->format('d') }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-1 text-xs font-semibold text-ink-900">{{ $arrival->guest_name }}</p>
                                <p class="line-clamp-1 text-[11px] text-zinc-500">{{ $arrival->room->name }} · {{ $arrival->nightsLabel() }}</p>
                            </div>
                            <x-ui.status-badge :status="$arrival->status" />
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
            <h2 class="section-title">Recent bookings</h2>
            <a href="{{ route('partner.bookings.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">View all</a>
        </div>

        @if ($this->recentBookings->isEmpty())
            <div class="p-6">
                <x-ui.empty title="No bookings yet" description="Once your properties are live, reservations will appear here." icon="calendar" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Guest</th>
                            <th>Property / room</th>
                            <th>Dates</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->recentBookings as $booking)
                            <tr>
                                <td>
                                    <p class="font-medium text-ink-900">{{ $booking->guest_name }}</p>
                                    <p class="font-mono text-[11px] text-zinc-400">{{ $booking->reference }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-medium">{{ $booking->property->name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $booking->room->name }}</p>
                                </td>
                                <td class="text-xs">{{ $booking->check_in->format('d M') }} — {{ $booking->check_out->format('d M') }}</td>
                                <td class="text-xs font-semibold">{{ money($booking->total, $business) }}</td>
                                <td><x-ui.status-badge :status="$booking->status" /></td>
                                <td class="text-right"><a href="{{ route('partner.bookings.show', $booking) }}" class="text-xs font-semibold text-brand-700 hover:underline">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
