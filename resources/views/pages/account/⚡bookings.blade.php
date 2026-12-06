<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('My bookings — BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $tab = 'upcoming';

    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function bookings()
    {
        return auth()->user()->bookings()
            ->with(['property.business', 'room'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('reference', 'like', $term)
                    ->orWhereHas('property', fn ($property) => $property->where('name', 'like', $term)));
            })
            ->when($this->tab === 'upcoming', fn ($query) => $query
                ->whereIn('status', [BookingStatus::PendingPayment, BookingStatus::AwaitingVerification, BookingStatus::Confirmed, BookingStatus::CheckedIn])
                ->where('check_out', '>=', now())
                ->orderBy('check_in'))
            ->when($this->tab === 'past', fn ($query) => $query
                ->where(fn ($inner) => $inner->where('check_out', '<', now())->orWhereIn('status', [BookingStatus::Completed])))
            ->when($this->tab === 'cancelled', fn ($query) => $query
                ->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::Rejected]))
            ->when($this->tab === 'all', fn ($query) => $query->latest())
            ->paginate(8);
    }
};
?>

<div class="space-y-5">
    <x-ui.page-header title="My bookings" subtitle="Every reservation, payment status and confirmation in one place.">
        <a href="{{ route('search') }}" class="btn-primary"><x-ui.icon name="search" class="size-4" /> Find a stay</a>
    </x-ui.page-header>

    <div class="card p-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
                @foreach (['upcoming' => 'Upcoming', 'past' => 'Past stays', 'cancelled' => 'Cancelled', 'all' => 'All'] as $key => $label)
                    <button type="button" wire:click="setTab('{{ $key }}')"
                            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $tab === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="relative w-full sm:w-64">
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search reference or property" class="field pl-9 py-2">
            </div>
        </div>
    </div>

    @php $bookings = $this->bookings(); @endphp

    <div class="space-y-3">
        @forelse ($bookings as $booking)
            <article class="card overflow-hidden">
                <div class="flex flex-col sm:flex-row">
                    <div class="relative h-36 shrink-0 bg-zinc-100 sm:h-auto sm:w-48">
                        <img src="{{ $booking->property->coverImage() }}" alt="{{ $booking->property->name }}" class="absolute inset-0 size-full object-cover" loading="lazy" onerror="this.style.display='none'">
                    </div>

                    <div class="flex flex-1 flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :status="$booking->status" />
                                <span class="font-mono text-[11px] font-semibold text-zinc-400">{{ $booking->reference }}</span>
                            </div>
                            <h2 class="mt-1.5 text-base font-semibold text-ink-900">{{ $booking->property->name }}</h2>
                            <p class="text-xs text-zinc-500">{{ $booking->property->locationLabel() }} · {{ $booking->room->name }}</p>
                            <p class="mt-1 text-xs text-zinc-600">
                                {{ $booking->check_in->format('D, d M Y') }} → {{ $booking->check_out->format('D, d M Y') }}
                                · {{ $booking->nightsLabel() }} · {{ $booking->adults + $booking->children }} guests
                            </p>
                        </div>

                        <div class="shrink-0 text-left sm:text-right">
                            <p class="text-lg font-bold text-ink-900">{{ money($booking->total, $booking->business) }}</p>
                            <div class="mt-2 flex gap-2 sm:justify-end">
                                <a href="{{ $booking->statusPageUrl() }}" class="btn-ghost btn-sm">Details</a>
                                @if ($booking->canUploadProof() && $booking->customer_id === auth()->id())
                                    <a href="{{ $booking->statusPageUrl() }}" class="btn-primary btn-sm">Upload POP</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </article>
        @empty
            <x-ui.empty title="Nothing here yet" description="When you make a booking it will appear in this list." icon="calendar">
                <a href="{{ route('search') }}" class="btn-primary">Explore stays</a>
            </x-ui.empty>
        @endforelse
    </div>

    {{ $bookings->links('partials.pagination') }}
</div>
