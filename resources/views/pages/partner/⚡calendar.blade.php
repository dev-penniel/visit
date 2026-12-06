<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomBlock;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Booking calendar — BookStay')] class extends Component {
    public string $view = 'month';

    public string $anchor = '';

    public string $property_id = '';

    public string $room_id = '';

    public ?int $selectedBookingId = null;

    public function mount(): void
    {
        $this->anchor = now()->toDateString();
    }

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function setView(string $view): void
    {
        $this->view = $view;
    }

    public function previous(): void
    {
        $date = Carbon::parse($this->anchor);

        $this->anchor = match ($this->view) {
            'month' => $date->subMonthNoOverflow()->startOfMonth()->toDateString(),
            'week' => $date->subWeek()->startOfWeek()->toDateString(),
            default => $date->subDay()->toDateString(),
        };
    }

    public function next(): void
    {
        $date = Carbon::parse($this->anchor);

        $this->anchor = match ($this->view) {
            'month' => $date->addMonthNoOverflow()->startOfMonth()->toDateString(),
            'week' => $date->addWeek()->startOfWeek()->toDateString(),
            default => $date->addDay()->toDateString(),
        };
    }

    public function today(): void
    {
        $this->anchor = now()->toDateString();
    }

    public function range(): array
    {
        $date = Carbon::parse($this->anchor);

        return match ($this->view) {
            'month' => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            'week' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            default => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
        };
    }

    public function days(): array
    {
        [$start, $end] = $this->range();
        $days = [];

        for ($date = $start->copy(); $date->lte($end); $date->addDay()) {
            $days[] = $date->copy();
        }

        return $days;
    }

    public function properties()
    {
        return Property::query()->where('business_id', $this->business()->id)->orderBy('name')->get();
    }

    public function rooms()
    {
        return Room::query()
            ->where('business_id', $this->business()->id)
            ->when($this->property_id !== '', fn ($query) => $query->where('property_id', $this->property_id))
            ->when($this->room_id !== '', fn ($query) => $query->whereKey($this->room_id))
            ->with('property')
            ->orderBy('property_id')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array<int, array<string, array{booking: Booking, start: bool, end: bool}>>
     */
    public function cells(): array
    {
        [$start, $end] = $this->range();
        $rooms = $this->rooms();
        $roomIds = $rooms->pluck('id');

        $bookings = Booking::query()
            ->where('business_id', $this->business()->id)
            ->whereIn('room_id', $roomIds)
            ->whereNotIn('status', [BookingStatus::Expired->value])
            ->where('check_in', '<', $end->copy()->addDay()->toDateString())
            ->where('check_out', '>', $start->toDateString())
            ->get();

        $blocks = RoomBlock::query()
            ->where('business_id', $this->business()->id)
            ->whereIn('room_id', $roomIds)
            ->where('starts_on', '<', $end->copy()->addDay()->toDateString())
            ->where('ends_on', '>=', $start->toDateString())
            ->get();

        $cells = [];

        foreach ($bookings as $booking) {
            $from = Carbon::parse($booking->check_in)->max($start);
            $to = Carbon::parse($booking->check_out)->min($end->copy()->addDay());

            for ($date = $from->copy(); $date->lt($to); $date->addDay()) {
                $key = $date->toDateString();

                if ($date->gt($end)) {
                    break;
                }

                $cells[$booking->room_id][$key] = [
                    'booking' => $booking,
                    'start' => $date->isSameDay($booking->check_in),
                    'end' => $date->copy()->addDay()->isSameDay($booking->check_out),
                ];
            }
        }

        foreach ($blocks as $block) {
            $from = Carbon::parse($block->starts_on)->max($start);
            $to = Carbon::parse($block->ends_on)->min($end);

            for ($date = $from->copy(); $date->lte($to); $date->addDay()) {
                $cells[$block->room_id][$date->toDateString()] ??= [
                    'block' => $block,
                    'start' => false,
                    'end' => false,
                ];
            }
        }

        return $cells;
    }

    public function selectedBooking(): ?Booking
    {
        return $this->selectedBookingId
            ? Booking::query()->where('business_id', $this->business()->id)->with(['room', 'property'])->find($this->selectedBookingId)
            : null;
    }

    public function statusClasses(BookingStatus $status): string
    {
        return match ($status) {
            BookingStatus::Confirmed => 'bg-brand-100 text-brand-900 border-brand-200',
            BookingStatus::CheckedIn, BookingStatus::Completed => 'bg-emerald-100 text-emerald-900 border-emerald-200',
            BookingStatus::PendingPayment => 'bg-amber-100 text-amber-900 border-amber-200',
            BookingStatus::AwaitingVerification => 'bg-sky-100 text-sky-900 border-sky-200',
            BookingStatus::Rejected => 'bg-red-100 text-red-900 border-red-200',
            default => 'bg-zinc-100 text-zinc-500 border-zinc-200',
        };
    }
};
?>

@php
    $business = $this->business();
    $days = $this->days();
    $cells = $this->cells();
    $rooms = $this->rooms();
    [$rangeStart, $rangeEnd] = $this->range();
    $periodLabel = match ($view) {
        'month' => $rangeStart->format('F Y'),
        'week' => $rangeStart->format('d M').' — '.$rangeEnd->format('d M Y'),
        default => $rangeStart->format('l, d F Y'),
    };
    $selected = $this->selectedBooking();
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Booking calendar" subtitle="Availability, arrivals and departures across every room.">
        <a href="{{ route('partner.bookings.index') }}" class="btn-ghost"><x-ui.icon name="calendar" class="size-4" /> Booking list</a>
    </x-ui.page-header>

    <div class="card p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button" wire:click="previous" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 hover:border-brand-300 hover:text-brand-700">
                    <x-ui.icon name="chevron-left" class="size-4" />
                </button>
                <button type="button" wire:click="today" class="btn-ghost btn-sm">Today</button>
                <button type="button" wire:click="next" class="flex size-9 items-center justify-center rounded-lg border border-zinc-200 text-zinc-600 hover:border-brand-300 hover:text-brand-700">
                    <x-ui.icon name="chevron-right" class="size-4" />
                </button>
                <p class="ml-2 text-sm font-semibold text-ink-900">{{ $periodLabel }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="property_id" class="field w-auto py-2 text-xs">
                    <option value="">All properties</option>
                    @foreach ($this->properties() as $property)
                        <option value="{{ $property->id }}">{{ $property->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="room_id" class="field w-auto py-2 text-xs">
                    <option value="">All rooms</option>
                    @foreach ($this->rooms() as $room)
                        <option value="{{ $room->id }}">{{ $room->name }}</option>
                    @endforeach
                </select>

                <div class="flex rounded-lg bg-zinc-100 p-1">
                    @foreach (['month' => 'Month', 'week' => 'Week', 'day' => 'Day'] as $key => $label)
                        <button type="button" wire:click="setView('{{ $key }}')"
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $view === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-4 text-[11px] text-zinc-500">
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-brand-400"></span> Confirmed</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-amber-400"></span> Pending payment</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-sky-400"></span> Awaiting verification</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-emerald-400"></span> Checked in</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-zinc-300"></span> Blocked / cancelled</span>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 min-w-44 border-b border-r border-zinc-200 bg-white px-3 py-2 text-[10px] font-bold uppercase tracking-wider text-zinc-500">Room</th>
                        @foreach ($days as $day)
                            <th class="min-w-[86px] border-b border-zinc-200 px-1 py-2 text-center {{ $day->isToday() ? 'bg-brand-50' : 'bg-white' }}">
                                <p class="text-[9px] font-semibold uppercase tracking-wide text-zinc-400">{{ $day->format('D') }}</p>
                                <p class="text-sm font-bold {{ $day->isToday() ? 'text-brand-700' : 'text-ink-900' }}">{{ $day->format('d') }}</p>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rooms as $room)
                        <tr class="group">
                            <td class="sticky left-0 z-10 border-b border-r border-zinc-200 bg-white px-3 py-2 group-hover:bg-zinc-50">
                                <p class="text-xs font-semibold text-ink-900">{{ $room->name }}</p>
                                <p class="text-[10px] text-zinc-400">{{ $room->property->name }}{{ $room->room_number ? ' · '.$room->room_number : '' }}</p>
                            </td>

                            @foreach ($days as $day)
                                @php $cell = $cells[$room->id][$day->toDateString()] ?? null; @endphp
                                <td class="border-b border-r border-zinc-100 p-0.5 align-top {{ $day->isToday() ? 'bg-brand-50/40' : '' }}">
                                    @if ($cell && isset($cell['booking']))
                                        @php $booking = $cell['booking']; @endphp
                                        <button type="button" wire:click="$set('selectedBookingId', {{ $booking->id }})"
                                                class="w-full rounded-md border px-1 py-1 text-left transition hover:shadow-sm {{ $this->statusClasses($booking->status) }}">
                                            <span class="block truncate text-[9px] font-bold leading-tight">{{ $booking->guest_name }}</span>
                                            <span class="block truncate text-[8px] leading-tight opacity-80">{{ $booking->reference }}</span>
                                            @if ($cell['start'])
                                                <span class="mt-0.5 block text-[8px] font-semibold uppercase tracking-wide opacity-70">Check-in</span>
                                            @endif
                                        </button>
                                    @elseif ($cell && isset($cell['block']))
                                        <div class="w-full rounded-md border border-zinc-200 bg-zinc-100 px-1 py-1 text-left">
                                            <span class="block truncate text-[9px] font-semibold text-zinc-500">Blocked</span>
                                            <span class="block truncate text-[8px] text-zinc-400">{{ $cell['block']->reason }}</span>
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($days) + 1 }}" class="px-4 py-12 text-center text-sm text-zinc-500">
                                No rooms match the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($selected)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink-900/40 p-4 sm:items-center" wire:key="booking-{{ $selected->id }}">
            <div class="card w-full max-w-md p-5" @click.outside="$wire.set('selectedBookingId', null)">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <x-ui.status-badge :status="$selected->status" />
                        <h2 class="mt-2 text-lg font-semibold text-ink-900">{{ $selected->guest_name }}</h2>
                        <p class="text-xs text-zinc-500">{{ $selected->reference }} · {{ $selected->room->name }}</p>
                    </div>
                    <button type="button" wire:click="$set('selectedBookingId', null)" class="text-zinc-400 hover:text-zinc-700"><x-ui.icon name="x" class="size-5" /></button>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div class="rounded-lg bg-zinc-50 p-2.5"><p class="text-zinc-400">Check-in</p><p class="mt-0.5 font-semibold text-ink-900">{{ $selected->check_in->format('d M Y') }}</p></div>
                    <div class="rounded-lg bg-zinc-50 p-2.5"><p class="text-zinc-400">Check-out</p><p class="mt-0.5 font-semibold text-ink-900">{{ $selected->check_out->format('d M Y') }}</p></div>
                    <div class="rounded-lg bg-zinc-50 p-2.5"><p class="text-zinc-400">Guests</p><p class="mt-0.5 font-semibold text-ink-900">{{ $selected->adults + $selected->children }}</p></div>
                    <div class="rounded-lg bg-zinc-50 p-2.5"><p class="text-zinc-400">Total</p><p class="mt-0.5 font-semibold text-ink-900">{{ money($selected->total, $business) }}</p></div>
                </div>

                <p class="mt-3 text-[11px] text-zinc-500">{{ $selected->guest_email }} · {{ $selected->guest_phone }}</p>

                <div class="mt-4 flex gap-2">
                    <a href="{{ route('partner.bookings.show', $selected) }}" class="btn-primary btn-sm flex-1">Open booking</a>
                    <button type="button" wire:click="$set('selectedBookingId', null)" class="btn-ghost btn-sm">Close</button>
                </div>
            </div>
        </div>
    @endif
</div>
