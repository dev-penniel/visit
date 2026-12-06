<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Reports — BookStay')] class extends Component {
    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    #[Url]
    public string $property_id = '';

    public function mount(): void
    {
        $this->from = $this->from ?: now()->subMonths(5)->startOfMonth()->toDateString();
        $this->to = $this->to ?: now()->endOfMonth()->toDateString();
    }

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function properties()
    {
        return Property::query()->where('business_id', $this->business()->id)->orderBy('name')->get();
    }

    public function resetFilters(): void
    {
        $this->from = now()->subMonths(5)->startOfMonth()->toDateString();
        $this->to = now()->endOfMonth()->toDateString();
        $this->property_id = '';
    }

    /**
     * @return array{start: Carbon, end: Carbon, days: int}
     */
    #[Computed]
    public function window(): array
    {
        $start = Carbon::parse($this->from)->startOfDay();
        $end = Carbon::parse($this->to)->endOfDay();

        if ($end->lt($start)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [
            'start' => $start,
            'end' => $end,
            'days' => max(1, (int) $start->diffInDays($end) + 1),
        ];
    }

    private function bookingQuery()
    {
        $window = $this->window;

        return Booking::query()
            ->where('business_id', $this->business()->id)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed])
            ->whereBetween('check_in', [$window['start']->toDateString(), $window['end']->toDateString()])
            ->when($this->property_id !== '', fn ($query) => $query->where('property_id', $this->property_id));
    }

    #[Computed]
    public function summary(): array
    {
        $window = $this->window;
        $base = $this->bookingQuery();

        $revenue = (float) (clone $base)->sum('total');
        $nights = (int) (clone $base)->sum('nights');
        $bookings = (clone $base)->count();

        $roomCount = Room::query()
            ->where('business_id', $this->business()->id)
            ->where('is_active', true)
            ->when($this->property_id !== '', fn ($query) => $query->where('property_id', $this->property_id))
            ->count();

        $availableRoomNights = max(1, $roomCount * $window['days']);

        $cancelled = Booking::query()
            ->where('business_id', $this->business()->id)
            ->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::Rejected])
            ->whereBetween('check_in', [$window['start']->toDateString(), $window['end']->toDateString()])
            ->when($this->property_id !== '', fn ($query) => $query->where('property_id', $this->property_id))
            ->count();

        return [
            'bookings' => $bookings,
            'revenue' => $revenue,
            'nights' => $nights,
            'adr' => $nights > 0 ? $revenue / $nights : 0.0,
            'revpar' => $revenue / $availableRoomNights,
            'occupancy' => min(100, (int) round(($nights / $availableRoomNights) * 100)),
            'average_stay' => $bookings > 0 ? round($nights / $bookings, 1) : 0,
            'cancelled' => $cancelled,
            'cancellation_rate' => ($bookings + $cancelled) > 0 ? (int) round(($cancelled / ($bookings + $cancelled)) * 100) : 0,
            'rooms' => $roomCount,
        ];
    }

    #[Computed]
    public function monthly(): array
    {
        $window = $this->window;
        $start = $window['start']->copy()->startOfMonth();
        $end = $window['end']->copy()->endOfMonth();

        $months = [];
        $cursor = $start->copy();

        while ($cursor->lte($end) && count($months) < 24) {
            $sum = (float) $this->bookingQuery()
                ->whereBetween('check_in', [$cursor->copy()->startOfMonth()->toDateString(), $cursor->copy()->endOfMonth()->toDateString()])
                ->sum('total');

            $months[] = [
                'label' => $cursor->format('M Y'),
                'short' => $cursor->format('M'),
                'value' => $sum,
            ];

            $cursor->addMonthNoOverflow();
        }

        $max = max(1, collect($months)->max('value') ?? 1);

        return [
            'points' => collect($months)->map(fn (array $month) => [
                ...$month,
                'height' => (int) round(($month['value'] / $max) * 100),
            ])->all(),
            'total' => collect($months)->sum('value'),
        ];
    }

    #[Computed]
    public function topProperties(): array
    {
        $rows = $this->bookingQuery()
            ->selectRaw('property_id, count(*) as bookings, coalesce(sum(total), 0) as revenue, coalesce(sum(nights), 0) as nights')
            ->groupBy('property_id')
            ->orderByDesc('revenue')
            ->take(6)
            ->get();

        $properties = Property::query()
            ->whereIn('id', $rows->pluck('property_id'))
            ->get()
            ->keyBy('id');

        return $rows->map(fn ($row) => [
            'name' => $properties[$row->property_id]?->name ?? 'Archived property',
            'bookings' => (int) $row->bookings,
            'revenue' => (float) $row->revenue,
            'nights' => (int) $row->nights,
        ])->all();
    }

    #[Computed]
    public function statusBreakdown(): array
    {
        $window = $this->window;

        $counts = Booking::query()
            ->where('business_id', $this->business()->id)
            ->whereBetween('check_in', [$window['start']->toDateString(), $window['end']->toDateString()])
            ->when($this->property_id !== '', fn ($query) => $query->where('property_id', $this->property_id))
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(BookingStatus::cases())
            ->map(fn (BookingStatus $status) => [
                'status' => $status,
                'count' => (int) ($counts[$status->value] ?? 0),
            ])
            ->filter(fn (array $row) => $row['count'] > 0)
            ->values()
            ->all();
    }
};
?>

@php
    $business = $this->business();
    $summary = $this->summary;
    [$fromDate, $toDate] = [$this->window['start'], $this->window['end']];
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Reports" subtitle="Revenue, occupancy and property performance for the selected period.">
        <a href="{{ route('partner.bookings.index') }}" class="btn-ghost"><x-ui.icon name="calendar" class="size-4" /> Bookings</a>
    </x-ui.page-header>

    <div class="card p-4">
        <div class="grid gap-3 lg:grid-cols-[1fr_1fr_1.2fr_auto]">
            <div>
                <label class="field-label" for="from">From</label>
                <input id="from" type="date" wire:model.live="from" class="field py-2">
            </div>
            <div>
                <label class="field-label" for="to">To</label>
                <input id="to" type="date" wire:model.live="to" class="field py-2">
            </div>
            <div>
                <label class="field-label" for="property_id">Property</label>
                <select id="property_id" wire:model.live="property_id" class="field py-2">
                    <option value="">All properties</option>
                    @foreach ($this->properties() as $property)
                        <option value="{{ $property->id }}">{{ $property->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="button" wire:click="resetFilters" class="btn-ghost">Reset</button>
            </div>
        </div>
        <p class="mt-2 text-[11px] text-zinc-500">
            Reporting {{ $fromDate->format('d M Y') }} → {{ $toDate->format('d M Y') }} · {{ $this->window['days'] }} days · {{ $summary['rooms'] }} active rooms
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Revenue" :value="money($summary['revenue'], $business)" icon="chart" tone="emerald" hint="Confirmed, checked-in and completed stays" />
        <x-ui.stat label="Bookings" :value="$summary['bookings']" icon="calendar" hint="$summary['nights'] nights sold" />
        <x-ui.stat label="Occupancy" :value="$summary['occupancy'].'%'" icon="bed" tone="sand" :hint="$summary['rooms'].' active rooms · '.$summary['average_stay'].' night avg stay'" />
        <x-ui.stat label="RevPAR" :value="money($summary['revpar'], $business)" icon="receipt" tone="sky" :hint="'ADR '.money($summary['adr'], $business)" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <div class="card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="section-title">Revenue by month</h2>
                    <p class="text-xs text-zinc-500">Bookings checking in during each month</p>
                </div>
                <span class="badge bg-brand-50 text-brand-700">{{ money($this->monthly['total'], $business) }} total</span>
            </div>

            <div class="mt-6 flex h-52 items-end gap-2">
                @foreach ($this->monthly['points'] as $point)
                    <div class="group flex flex-1 flex-col items-center gap-2">
                        <div class="relative flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-lg bg-gradient-to-t from-brand-600 to-brand-400 transition-all duration-300 group-hover:from-brand-700 group-hover:to-brand-500"
                                 style="height: {{ max(4, $point['height']) }}%"
                                 title="{{ $point['label'] }}: {{ money($point['value'], $business) }}"></div>
                        </div>
                        <span class="text-[10px] font-semibold uppercase tracking-wide text-zinc-400">{{ $point['short'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card p-5">
            <h2 class="section-title">Booking health</h2>
            <dl class="mt-4 space-y-3 text-xs">
                <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                    <dt class="text-zinc-500">Average nightly rate</dt>
                    <dd class="font-semibold text-ink-900">{{ money($summary['adr'], $business) }}</dd>
                </div>
                <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                    <dt class="text-zinc-500">Average stay</dt>
                    <dd class="font-semibold text-ink-900">{{ $summary['average_stay'] }} nights</dd>
                </div>
                <div class="flex items-center justify-between border-b border-zinc-100 pb-2">
                    <dt class="text-zinc-500">Cancelled / expired</dt>
                    <dd class="font-semibold text-ink-900">{{ $summary['cancelled'] }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-zinc-500">Cancellation rate</dt>
                    <dd class="font-semibold text-ink-900">{{ $summary['cancellation_rate'] }}%</dd>
                </div>
            </dl>

            <div class="mt-4 rounded-xl bg-zinc-50 p-3">
                <p class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Occupancy</p>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-white">
                    <div class="h-full rounded-full bg-brand-500" style="width: {{ $summary['occupancy'] }}%"></div>
                </div>
                <p class="mt-1 text-[11px] text-zinc-500">{{ $summary['nights'] }} of {{ $summary['rooms'] * $this->window['days'] }} room-nights sold</p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.4fr_1fr]">
        <div class="card overflow-hidden">
            <div class="border-b border-zinc-100 px-5 py-4">
                <h2 class="section-title">Top performing properties</h2>
            </div>

            @if ($this->topProperties === [])
                <div class="p-6">
                    <x-ui.empty title="No revenue in this period" description="Try a wider date range or remove the property filter." icon="chart" />
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Property</th>
                                <th>Bookings</th>
                                <th>Nights</th>
                                <th class="text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->topProperties as $row)
                                <tr>
                                    <td class="font-medium text-ink-900">{{ $row['name'] }}</td>
                                    <td>{{ $row['bookings'] }}</td>
                                    <td>{{ $row['nights'] }}</td>
                                    <td class="text-right font-semibold text-ink-900">{{ money($row['revenue'], $business) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card p-5">
            <h2 class="section-title">Status mix</h2>
            @if ($this->statusBreakdown === [])
                <p class="mt-3 text-xs text-zinc-500">No bookings fall inside this reporting window.</p>
            @else
                <ul class="mt-4 space-y-2.5">
                    @foreach ($this->statusBreakdown as $row)
                        <li class="flex items-center justify-between gap-3">
                            <x-ui.status-badge :status="$row['status']" />
                            <span class="text-sm font-semibold text-ink-900">{{ $row['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
