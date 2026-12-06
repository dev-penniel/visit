<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Business;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Platform bookings — BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $business = '';

    public string $search = '';

    public string $from = '';

    public string $to = '';

    public ?int $selectedBookingId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['status', 'business', 'search', 'from', 'to']);
        $this->status = 'all';
        $this->resetPage();
    }

    public function counts(): array
    {
        return [
            'all' => Booking::query()->count(),
            'pending_payment' => Booking::query()->where('status', BookingStatus::PendingPayment)->count(),
            'awaiting_verification' => Booking::query()->where('status', BookingStatus::AwaitingVerification)->count(),
            'confirmed' => Booking::query()->whereIn('status', [BookingStatus::Confirmed, BookingStatus::CheckedIn])->count(),
            'completed' => Booking::query()->where('status', BookingStatus::Completed)->count(),
            'closed' => Booking::query()->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::Rejected])->count(),
        ];
    }

    public function bookings()
    {
        return Booking::query()
            ->with(['business', 'property', 'room', 'customer'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('reference', 'like', $term)
                    ->orWhere('guest_name', 'like', $term)
                    ->orWhere('guest_email', 'like', $term)
                    ->orWhereHas('property', fn ($property) => $property->where('name', 'like', $term))
                    ->orWhereHas('business', fn ($business) => $business->where('name', 'like', $term)));
            })
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->business !== '', fn ($query) => $query->where('business_id', $this->business))
            ->when($this->from !== '', fn ($query) => $query->where('check_in', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->where('check_out', '<=', $this->to))
            ->latest()
            ->paginate(14);
    }

    public function businesses()
    {
        return Business::query()->orderBy('name')->get(['id', 'name']);
    }

    public function openBooking(int $bookingId): void
    {
        $booking = Booking::query()->with(['business', 'property', 'room', 'customer', 'paymentProofs.reviewer'])->findOrFail($bookingId);

        Gate::authorize('view', $booking);

        $this->selectedBookingId = $booking->id;
    }

    public function selectedBooking(): ?Booking
    {
        return $this->selectedBookingId
            ? Booking::query()
                ->with(['business', 'property', 'room', 'customer', 'paymentProofs.reviewer'])
                ->find($this->selectedBookingId)
            : null;
    }
};
?>

@php
    $counts = $this->counts();
    $bookings = $this->bookings();
    $selected = $this->selectedBooking();
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Platform bookings" subtitle="Every reservation across all partners, with live payment status.">
        <a href="{{ route('admin.businesses.index') }}" class="btn-ghost"><x-ui.icon name="building" class="size-4" /> Businesses</a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Total bookings" :value="$counts['all']" icon="calendar" />
        <x-ui.stat label="Awaiting payment" :value="$counts['pending_payment']" icon="clock" tone="sand" />
        <x-ui.stat label="Awaiting verification" :value="$counts['awaiting_verification']" icon="receipt" tone="sky" />
        <x-ui.stat label="Closed" :value="$counts['closed']" icon="x-circle" tone="rose" hint="Cancelled, expired or rejected" />
    </div>

    <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
        @foreach ([
            'all' => 'All',
            'pending_payment' => 'Pending payment',
            'awaiting_verification' => 'Awaiting verification',
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
            'closed' => 'Closed',
        ] as $key => $label)
            <button type="button" wire:click="setStatus('{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                {{ $label }} <span class="ml-1 rounded bg-zinc-100 px-1 text-[10px] text-zinc-500">{{ $counts[$key] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <div class="card p-4">
        <div class="grid gap-3 lg:grid-cols-[1.4fr_1fr_1fr_1fr_auto]">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search reference, guest, property or business" class="field py-2">
            <select wire:model.live="business" class="field py-2">
                <option value="">All businesses</option>
                @foreach ($this->businesses() as $businessOption)
                    <option value="{{ $businessOption->id }}">{{ $businessOption->name }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="from" class="field py-2" aria-label="From date">
            <input type="date" wire:model.live="to" class="field py-2" aria-label="To date">
            <button type="button" wire:click="clearFilters" class="btn-ghost">Reset</button>
        </div>
    </div>

    <div class="card overflow-hidden">
        @if ($bookings->isEmpty())
            <div class="p-6">
                <x-ui.empty title="No bookings match" description="Try a different status, business or date range." icon="calendar" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Guest</th>
                            <th>Business / property</th>
                            <th>Stay</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bookings as $booking)
                            <tr>
                                <td>
                                    <p class="font-mono text-[11px] font-semibold text-ink-900">{{ $booking->reference }}</p>
                                    <p class="text-[10px] text-zinc-400">{{ $booking->created_at->format('d M Y') }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-medium text-ink-900">{{ $booking->guest_name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $booking->guest_email }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-medium text-ink-900">{{ $booking->business->name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $booking->property->name }} · {{ $booking->room->name }}</p>
                                </td>
                                <td class="text-xs">
                                    {{ $booking->check_in->format('d M') }} → {{ $booking->check_out->format('d M Y') }}
                                    <span class="block text-[10px] text-zinc-400">{{ $booking->nightsLabel() }} · {{ $booking->guests() }} guests</span>
                                </td>
                                <td class="text-xs font-semibold text-ink-900">{{ money($booking->total, $booking->business) }}</td>
                                <td><x-ui.status-badge :status="$booking->status" /></td>
                                <td class="text-right">
                                    <button type="button" wire:click="openBooking({{ $booking->id }})" class="btn-ghost btn-sm">Inspect</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{ $bookings->links('partials.pagination') }}

    @if ($selected)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink-900/40 p-4 sm:items-center" wire:key="admin-booking-{{ $selected->id }}">
            <div class="card max-h-[90vh] w-full max-w-2xl overflow-y-auto p-5" @click.outside="$wire.set('selectedBookingId', null)">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <x-ui.status-badge :status="$selected->status" />
                        <h2 class="mt-2 text-lg font-semibold text-ink-900">{{ $selected->guest_name }}</h2>
                        <p class="text-xs text-zinc-500">{{ $selected->reference }} · {{ $selected->business->name }}</p>
                    </div>
                    <button type="button" wire:click="$set('selectedBookingId', null)" class="text-zinc-400 hover:text-zinc-700">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Check-in</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ $selected->check_in->format('d M Y') }}</p>
                    </div>
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Check-out</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ $selected->check_out->format('d M Y') }}</p>
                    </div>
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Guests</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ $selected->guests() }}</p>
                    </div>
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Total</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ money($selected->total, $selected->business) }}</p>
                    </div>
                </div>

                <dl class="mt-4 space-y-2 rounded-xl bg-zinc-50 p-3 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Property</dt><dd class="text-right font-medium text-ink-900">{{ $selected->property->name }} · {{ $selected->room->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Guest contact</dt><dd class="text-right font-medium text-ink-900">{{ $selected->guest_email }} · {{ $selected->guest_phone }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Customer account</dt><dd class="text-right font-medium text-ink-900">{{ $selected->customer?->name ?? 'Guest checkout' }}</dd></div>
                    @if ($selected->special_requests)
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Special requests</dt><dd class="text-right font-medium text-ink-900">{{ $selected->special_requests }}</dd></div>
                    @endif
                    @if ($selected->cancellation_reason)
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Cancellation</dt><dd class="text-right font-medium text-red-600">{{ $selected->cancellation_reason }}</dd></div>
                    @endif
                </dl>

                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-ink-900">Payment proofs</h3>
                    @if ($selected->paymentProofs->isEmpty())
                        <p class="mt-1 text-xs text-zinc-500">No proof of payment uploaded.</p>
                    @else
                        <div class="mt-2 space-y-2">
                            @foreach ($selected->paymentProofs as $proof)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-200 px-3 py-2">
                                    <div>
                                        <p class="text-xs font-semibold text-ink-900">{{ money($proof->amount ?? 0, $selected->business) }} · {{ $proof->reference ?: 'No reference' }}</p>
                                        <p class="text-[11px] text-zinc-500">
                                            {{ $proof->original_name }} · {{ $proof->created_at->format('d M Y H:i') }}
                                            @if ($proof->reviewer)
                                                · reviewed by {{ $proof->reviewer->name }}
                                            @endif
                                        </p>
                                        @if ($proof->rejection_reason)
                                            <p class="text-[11px] text-red-600">{{ $proof->rejection_reason }}</p>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <x-ui.status-badge :status="$proof->status" />
                                        <a href="{{ $proof->downloadUrl() }}" data-no-spa class="btn-ghost btn-sm">Download</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <a href="{{ route('admin.businesses.show', $selected->business) }}" class="btn-ghost btn-sm">Open business</a>
                    <button type="button" wire:click="$set('selectedBookingId', null)" class="btn-primary btn-sm">Close</button>
                </div>
            </div>
        </div>
    @endif
</div>
