<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Bookings — BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'all';

    #[Url]
    public string $property_id = '';

    public string $search = '';

    public string $from = '';

    public string $to = '';

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function updated(): void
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
        $this->reset(['status', 'property_id', 'search', 'from', 'to']);
        $this->status = 'all';
        $this->resetPage();
    }

    public function bookings()
    {
        return Booking::query()
            ->where('business_id', $this->business()->id)
            ->with(['property', 'room'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('reference', 'like', $term)
                    ->orWhere('guest_name', 'like', $term)
                    ->orWhere('guest_email', 'like', $term));
            })
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->property_id !== '', fn ($query) => $query->where('property_id', $this->property_id))
            ->when($this->from !== '', fn ($query) => $query->where('check_in', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->where('check_out', '<=', $this->to))
            ->latest()
            ->paginate(12);
    }

    public function properties()
    {
        return $this->business()->properties()->orderBy('name')->get();
    }

    public function counts(): array
    {
        $base = Booking::query()->where('business_id', $this->business()->id);

        return [
            'all' => (clone $base)->count(),
            'pending_payment' => (clone $base)->where('status', BookingStatus::PendingPayment)->count(),
            'awaiting_verification' => (clone $base)->where('status', BookingStatus::AwaitingVerification)->count(),
            'confirmed' => (clone $base)->where('status', BookingStatus::Confirmed)->count(),
            'cancelled' => (clone $base)->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::Rejected])->count(),
        ];
    }
};
?>

@php
    $business = $this->business();
    $counts = $this->counts();
    $bookings = $this->bookings();
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Bookings" subtitle="Every reservation, payment status and guest detail for your business.">
        <a href="{{ route('partner.calendar') }}" class="btn-ghost"><x-ui.icon name="calendar" class="size-4" /> Calendar view</a>
    </x-ui.page-header>

    <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
        @foreach ([
            'all' => 'All',
            'pending_payment' => 'Pending payment',
            'awaiting_verification' => 'Awaiting verification',
            'confirmed' => 'Confirmed',
            'cancelled' => 'Cancelled / expired',
        ] as $key => $label)
            <button type="button" wire:click="setStatus('{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                {{ $label }}
                <span class="ml-1 rounded bg-zinc-100 px-1 text-[10px] text-zinc-500">{{ $counts[$key] ?? 0 }}</span>
            </button>
        @endforeach
    </div>

    <div class="card p-4">
        <div class="grid gap-3 lg:grid-cols-[1.4fr_1fr_1fr_1fr_auto]">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search reference, guest or email" class="field py-2">
            <select wire:model.live="property_id" class="field py-2">
                <option value="">All properties</option>
                @foreach ($this->properties() as $property)
                    <option value="{{ $property->id }}">{{ $property->name }}</option>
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
                <x-ui.empty title="No bookings match" description="Try a different status or date range." icon="calendar" />
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Guest</th>
                            <th>Property / room</th>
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
                                    <p class="font-medium text-ink-900">{{ $booking->guest_name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $booking->guest_email }}</p>
                                </td>
                                <td>
                                    <p class="text-xs font-medium">{{ $booking->property->name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $booking->room->name }}</p>
                                </td>
                                <td class="text-xs">
                                    {{ $booking->check_in->format('d M') }} → {{ $booking->check_out->format('d M Y') }}
                                    <span class="block text-[10px] text-zinc-400">{{ $booking->nightsLabel() }} · {{ $booking->adults + $booking->children }} guests</span>
                                </td>
                                <td class="text-xs font-semibold text-ink-900">{{ money($booking->total, $business) }}</td>
                                <td><x-ui.status-badge :status="$booking->status" /></td>
                                <td class="text-right">
                                    <a href="{{ route('partner.bookings.show', $booking) }}" class="btn-ghost btn-sm">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{ $bookings->links('partials.pagination') }}
</div>
