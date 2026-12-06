<?php

use App\Enums\BookingStatus;
use App\Enums\BusinessStatus;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Business;
use App\Models\Property;
use App\Models\Room;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Platform overview — BookStay')] class extends Component {
    #[Computed]
    public function stats(): array
    {
        $confirmed = [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed];

        return [
            'businesses' => Business::query()->count(),
            'approved_businesses' => Business::query()->approved()->count(),
            'pending_businesses' => Business::query()->where('status', BusinessStatus::Pending)->count(),
            'properties' => Property::query()->count(),
            'rooms' => Room::query()->count(),
            'customers' => User::query()->where('role', UserRole::Customer)->count(),
            'bookings' => Booking::query()->count(),
            'booking_revenue' => (float) Booking::query()->whereIn('status', $confirmed)->sum('total'),
            'gross_bookings' => (float) Booking::query()->whereNotIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])->sum('total'),
            'subscription_revenue' => (float) SubscriptionPayment::query()->where('status', PaymentStatus::Approved)->sum('amount'),
            'pending_subscription_payments' => SubscriptionPayment::query()->where('status', PaymentStatus::Pending)->count(),
            'pending_proofs' => \App\Models\PaymentProof::query()->where('status', PaymentStatus::Pending)->count(),
            'active_subscriptions' => Subscription::query()->where('status', SubscriptionStatus::Active)->count(),
            'month_revenue' => (float) Booking::query()
                ->whereIn('status', $confirmed)
                ->whereBetween('check_in', [now()->startOfMonth(), now()->endOfMonth()])
                ->sum('total'),
        ];
    }

    #[Computed]
    public function revenueChart(): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset) => now()->startOfMonth()->subMonths($offset));

        $points = $months->map(function (\Carbon\CarbonInterface $month) {
            $bookings = (float) Booking::query()
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])
                ->whereBetween('check_in', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('total');

            $subscriptions = (float) SubscriptionPayment::query()
                ->where('status', PaymentStatus::Approved)
                ->whereBetween('reviewed_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('amount');

            return [
                'label' => $month->format('M'),
                'bookings' => $bookings,
                'subscriptions' => $subscriptions,
                'value' => $bookings + $subscriptions,
            ];
        });

        $max = max(1, $points->max('value'));

        return [
            'points' => $points->map(fn (array $point) => [
                ...$point,
                'height' => (int) round(($point['value'] / $max) * 100),
            ])->all(),
            'max' => $max,
        ];
    }

    #[Computed]
    public function pendingBusinesses()
    {
        return Business::query()
            ->where('status', BusinessStatus::Pending)
            ->with('owner')
            ->latest()
            ->take(5)
            ->get();
    }

    #[Computed]
    public function pendingPayments()
    {
        return SubscriptionPayment::query()
            ->where('status', PaymentStatus::Pending)
            ->with(['business', 'subscription.plan'])
            ->latest()
            ->take(5)
            ->get();
    }

    #[Computed]
    public function recentBookings()
    {
        return Booking::query()
            ->with(['business', 'property', 'room'])
            ->latest()
            ->take(6)
            ->get();
    }

    #[Computed]
    public function topBusinesses(): array
    {
        $rows = Booking::query()
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])
            ->selectRaw('business_id, count(*) as bookings, coalesce(sum(total), 0) as revenue')
            ->groupBy('business_id')
            ->orderByDesc('revenue')
            ->take(5)
            ->get();

        $businesses = Business::query()->whereIn('id', $rows->pluck('business_id'))->get()->keyBy('id');

        return $rows->map(fn ($row) => [
            'business' => $businesses[$row->business_id] ?? null,
            'bookings' => (int) $row->bookings,
            'revenue' => (float) $row->revenue,
        ])->all();
    }

    #[Computed]
    public function recentActivity()
    {
        return ActivityLog::query()->with(['user', 'business'])->latest()->take(8)->get();
    }
};
?>

@php
    $stats = $this->stats;
@endphp

<div class="space-y-6">
    <x-ui.page-header title="Platform overview" subtitle="Marketplace health, revenue and items that need your attention.">
        <a href="{{ route('admin.businesses.index', ['status' => 'pending']) }}" class="btn-ghost">
            <x-ui.icon name="building" class="size-4" /> Review businesses
        </a>
        <a href="{{ route('admin.subscription-payments.index') }}" class="btn-primary">
            <x-ui.icon name="credit-card" class="size-4" /> Subscription payments
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Booking revenue" :value="money($stats['booking_revenue'])" icon="chart" tone="emerald" :hint="$stats['bookings'].' total bookings on the platform'" />
        <x-ui.stat label="Subscription revenue" :value="money($stats['subscription_revenue'])" icon="credit-card" tone="sky" :hint="$stats['active_subscriptions'].' active subscriptions'" />
        <x-ui.stat label="Businesses" :value="$stats['businesses']" icon="building" :hint="$stats['approved_businesses'].' approved · '.$stats['pending_businesses'].' pending'" />
        <x-ui.stat label="This month" :value="money($stats['month_revenue'])" icon="calendar" tone="sand" hint="Confirmed stays checking in this month" />
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Properties" :value="$stats['properties']" icon="building" :hint="$stats['rooms'].' bookable rooms'" />
        <x-ui.stat label="Customers" :value="$stats['customers']" icon="users" tone="sand" hint="Registered guest accounts" />
        <x-ui.stat label="Pending payments" :value="$stats['pending_subscription_payments']" icon="credit-card" tone="rose" hint="Subscription proofs awaiting review" />
        <x-ui.stat label="Guest proofs" :value="$stats['pending_proofs']" icon="receipt" tone="emerald" hint="Booking proofs awaiting host review" />
    </div>

    @if ($stats['pending_businesses'] > 0 || $stats['pending_subscription_payments'] > 0)
        <div class="grid gap-4 lg:grid-cols-2">
            @if ($stats['pending_businesses'] > 0)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
                    <div class="flex items-start gap-3">
                        <x-ui.icon name="clock" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                        <div>
                            <p class="text-sm font-semibold text-amber-900">{{ $stats['pending_businesses'] }} business {{ Str::plural('application', $stats['pending_businesses']) }} waiting</p>
                            <p class="text-xs text-amber-800">Approve or reject new partners to keep the marketplace moving.</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.businesses.index', ['status' => 'pending']) }}" class="btn-primary btn-sm">Review</a>
                </div>
            @endif

            @if ($stats['pending_subscription_payments'] > 0)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-5 py-4">
                    <div class="flex items-start gap-3">
                        <x-ui.icon name="credit-card" class="mt-0.5 size-5 shrink-0 text-sky-600" />
                        <div>
                            <p class="text-sm font-semibold text-sky-900">{{ $stats['pending_subscription_payments'] }} subscription {{ Str::plural('payment', $stats['pending_subscription_payments']) }} pending</p>
                            <p class="text-xs text-sky-800">Verify proof of payment to activate partner plans.</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.subscription-payments.index') }}" class="btn-primary btn-sm">Verify</a>
                </div>
            @endif
        </div>
    @endif

    <div class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <div class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="section-title">Platform revenue</h2>
                    <p class="text-xs text-zinc-500">Booking value plus verified subscription payments</p>
                </div>
                <span class="badge bg-brand-50 text-brand-700">Peak {{ money($this->revenueChart['max']) }}</span>
            </div>

            <div class="mt-6 flex h-52 items-end gap-3">
                @foreach ($this->revenueChart['points'] as $point)
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <div class="relative flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-lg bg-gradient-to-t from-ink-900 to-brand-500 transition-all duration-300 group-hover:from-brand-900 group-hover:to-brand-400"
                                 style="height: {{ max(4, $point['height']) }}%"
                                 title="Bookings {{ money($point['bookings']) }} + subscriptions {{ money($point['subscriptions']) }}"></div>
                        </div>
                        <span class="text-[10px] font-semibold uppercase tracking-wide text-zinc-400">{{ $point['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card p-5">
            <h2 class="section-title">Top businesses</h2>
            @if ($this->topBusinesses === [])
                <p class="mt-3 text-xs text-zinc-500">No confirmed bookings yet.</p>
            @else
                <div class="mt-3 space-y-3">
                    @foreach ($this->topBusinesses as $row)
                        @if ($row['business'])
                            <a href="{{ route('admin.businesses.show', $row['business']) }}" class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-zinc-50">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-xs font-bold text-brand-700">
                                    {{ $row['business']->initials() }}
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-1 text-xs font-semibold text-ink-900">{{ $row['business']->name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $row['bookings'] }} {{ Str::plural('booking', $row['bookings']) }}</p>
                                </div>
                                <span class="text-xs font-bold text-ink-900">{{ money($row['revenue'], $row['business']) }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                <h2 class="section-title">Pending business applications</h2>
                <a href="{{ route('admin.businesses.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">All businesses</a>
            </div>

            @if ($this->pendingBusinesses->isEmpty())
                <div class="p-6">
                    <x-ui.empty title="No pending applications" description="New partner applications will appear here." icon="building" />
                </div>
            @else
                <div class="divide-y divide-zinc-100">
                    @foreach ($this->pendingBusinesses as $business)
                        <a href="{{ route('admin.businesses.show', $business) }}" class="flex items-center gap-3 px-5 py-4 transition hover:bg-zinc-50/70">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-xs font-bold text-amber-700">{{ $business->initials() }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-1 text-sm font-semibold text-ink-900">{{ $business->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $business->city }}, {{ $business->country }} · {{ $business->owner?->name }}</p>
                            </div>
                            <span class="text-[11px] text-zinc-400">{{ $business->created_at->diffForHumans() }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                <h2 class="section-title">Pending subscription payments</h2>
                <a href="{{ route('admin.subscription-payments.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Review queue</a>
            </div>

            @if ($this->pendingPayments->isEmpty())
                <div class="p-6">
                    <x-ui.empty title="Payment queue is clear" description="New subscription proofs will show up here." icon="credit-card" />
                </div>
            @else
                <div class="divide-y divide-zinc-100">
                    @foreach ($this->pendingPayments as $payment)
                        <div class="flex items-center gap-3 px-5 py-4">
                            <div class="min-w-0 flex-1">
                                <p class="line-clamp-1 text-sm font-semibold text-ink-900">{{ $payment->business->name }}</p>
                                <p class="text-xs text-zinc-500">{{ $payment->subscription->plan->name }} · {{ $payment->reference }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-bold text-ink-900">{{ money($payment->amount) }}</p>
                                <p class="text-[10px] text-zinc-400">{{ $payment->created_at->diffForHumans() }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
            <h2 class="section-title">Latest bookings</h2>
            <a href="{{ route('admin.bookings.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">All bookings</a>
        </div>

        @if ($this->recentBookings->isEmpty())
            <div class="p-6">
                <x-ui.empty title="No bookings yet" description="Marketplace reservations will appear here." icon="calendar" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Guest</th>
                            <th>Business</th>
                            <th>Stay</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->recentBookings as $booking)
                            <tr>
                                <td class="font-mono text-[11px] font-semibold text-ink-900">{{ $booking->reference }}</td>
                                <td>
                                    <p class="text-xs font-medium text-ink-900">{{ $booking->guest_name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $booking->guest_email }}</p>
                                </td>
                                <td class="text-xs">{{ $booking->business->name }}</td>
                                <td class="text-xs">{{ $booking->check_in->format('d M') }} → {{ $booking->check_out->format('d M Y') }}</td>
                                <td class="text-xs font-semibold">{{ money($booking->total, $booking->business) }}</td>
                                <td><x-ui.status-badge :status="$booking->status" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
            <h2 class="section-title">Recent activity</h2>
            <a href="{{ route('admin.activity.index') }}" class="text-xs font-semibold text-brand-700 hover:underline">Full log</a>
        </div>

        @if ($this->recentActivity->isEmpty())
            <div class="p-6">
                <p class="text-xs text-zinc-500">No activity recorded yet.</p>
            </div>
        @else
            <div class="divide-y divide-zinc-100">
                @foreach ($this->recentActivity as $log)
                    <div class="flex items-start gap-3 px-5 py-3">
                        <span class="timeline-dot"></span>
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-medium text-ink-900">{{ $log->description }}</p>
                            <p class="text-[11px] text-zinc-500">
                                {{ $log->user?->name ?? 'System' }}
                                @if ($log->business)
                                    · {{ $log->business->name }}
                                @endif
                                · {{ $log->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <span class="badge-neutral">{{ $log->action }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
