<?php

use App\Enums\BookingStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Customers - BookStay')] class extends Component {
    use WithPagination;

    public string $search = '';

    public string $segment = 'all';

    public ?int $selectedCustomerId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setSegment(string $segment): void
    {
        $this->segment = $segment;
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        $confirmed = [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed];

        return [
            'customers' => User::query()->where('role', UserRole::Customer)->count(),
            'new_this_month' => User::query()
                ->where('role', UserRole::Customer)
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'with_bookings' => User::query()
                ->where('role', UserRole::Customer)
                ->whereHas('bookings')
                ->count(),
            'lifetime_value' => (float) Booking::query()
                ->whereIn('status', $confirmed)
                ->whereNotNull('customer_id')
                ->sum('total'),
        ];
    }

    #[Computed]
    public function customers()
    {
        $confirmed = [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed];

        return User::query()
            ->where('role', UserRole::Customer)
            ->withCount('bookings')
            ->withSum(['bookings as spend' => fn ($query) => $query->whereIn('status', $confirmed)], 'total')
            ->withMax('bookings as last_stay', 'check_in')
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term));
            })
            ->when($this->segment === 'active', fn ($query) => $query->whereHas('bookings'))
            ->when($this->segment === 'new', fn ($query) => $query->where('created_at', '>=', now()->startOfMonth()))
            ->when($this->segment === 'dormant', fn ($query) => $query->whereDoesntHave('bookings'))
            ->latest()
            ->paginate(14);
    }

    #[Computed]
    public function selectedCustomer(): ?User
    {
        if (! $this->selectedCustomerId) {
            return null;
        }

        return User::query()
            ->where('role', UserRole::Customer)
            ->with(['bookings' => fn ($query) => $query->with(['business', 'property', 'room'])->latest()->take(10)])
            ->find($this->selectedCustomerId);
    }

    public function openCustomer(int $customerId): void
    {
        $this->selectedCustomerId = $customerId;
        unset($this->selectedCustomer);
    }
};
?>

@php
    $stats = $this->stats;
    $customers = $this->customers;
    $selected = $this->selectedCustomer;
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Customers" subtitle="Every guest account on the marketplace and their booking history.">
        <a href="{{ route('admin.bookings.index') }}" class="btn-ghost">
            <x-ui.icon name="calendar" class="size-4" /> Bookings
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Customers" :value="$stats['customers']" icon="users" />
        <x-ui.stat label="New this month" :value="$stats['new_this_month']" icon="sparkles" tone="sky" />
        <x-ui.stat label="Have booked" :value="$stats['with_bookings']" icon="calendar" tone="sand" :hint="'of '.$stats['customers'].' total accounts'" />
        <x-ui.stat label="Lifetime value" :value="money($stats['lifetime_value'])" icon="chart" tone="emerald" hint="Confirmed booking value from registered guests" />
    </div>

    <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
        @foreach (['all' => 'All customers', 'active' => 'Have booked', 'new' => 'New this month', 'dormant' => 'Never booked'] as $key => $label)
            <button type="button" wire:click="setSegment('{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $segment === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="card p-4">
        <div class="relative max-w-md">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, email or phone" class="field py-2 pl-9">
        </div>
    </div>

    @if ($customers->isEmpty())
        <x-ui.empty title="No customers match" description="Try a different search term or segment." icon="users" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Contact</th>
                            <th>Joined</th>
                            <th>Bookings</th>
                            <th>Lifetime spend</th>
                            <th>Last stay</th>
                            <th class="text-right"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-[11px] font-bold text-white">
                                            {{ initials($customer->name) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="line-clamp-1 text-sm font-semibold text-ink-900">{{ $customer->name }}</p>
                                            <p class="text-[11px] text-zinc-500">{{ $customer->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-xs">{{ $customer->phone ?: '—' }}</td>
                                <td class="text-xs text-zinc-500">{{ $customer->created_at->format('d M Y') }}</td>
                                <td class="text-xs font-semibold text-ink-900">{{ $customer->bookings_count }}</td>
                                <td class="text-xs font-semibold text-ink-900">{{ money($customer->spend ?? 0) }}</td>
                                <td class="text-xs text-zinc-500">
                                    {{ $customer->last_stay ? \Illuminate\Support\Carbon::parse($customer->last_stay)->format('d M Y') : 'Never' }}
                                </td>
                                <td class="text-right">
                                    <button type="button" wire:click="openCustomer({{ $customer->id }})" class="btn-ghost btn-sm">View</button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{ $customers->links('partials.pagination') }}
    @endif

    @if ($selected)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink-900/40 p-4 sm:items-center" wire:key="customer-{{ $selected->id }}">
            <div class="card max-h-[90vh] w-full max-w-2xl overflow-y-auto p-5" @click.outside="$wire.set('selectedCustomerId', null)">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">
                            {{ initials($selected->name) }}
                        </span>
                        <div>
                            <h2 class="text-lg font-semibold text-ink-900">{{ $selected->name }}</h2>
                            <p class="text-xs text-zinc-500">{{ $selected->email }} · {{ $selected->phone ?: 'No phone' }}</p>
                        </div>
                    </div>
                    <button type="button" wire:click="$set('selectedCustomerId', null)" class="text-zinc-400 hover:text-zinc-700">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-2 text-xs">
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Bookings</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ $selected->bookings->count() }}</p>
                    </div>
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Joined</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ $selected->created_at->format('d M Y') }}</p>
                    </div>
                    <div class="rounded-lg bg-zinc-50 p-2.5">
                        <p class="text-zinc-400">Verified</p>
                        <p class="mt-0.5 font-semibold text-ink-900">{{ $selected->email_verified_at ? 'Yes' : 'No' }}</p>
                    </div>
                </div>

                <h3 class="mt-5 text-sm font-semibold text-ink-900">Booking history</h3>

                @if ($selected->bookings->isEmpty())
                    <p class="mt-2 text-xs text-zinc-500">This customer has not booked yet.</p>
                @else
                    <div class="mt-2 space-y-2">
                        @foreach ($selected->bookings as $booking)
                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-zinc-200 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-900">{{ $booking->property->name }} · {{ $booking->room->name }}</p>
                                    <p class="text-[11px] text-zinc-500">
                                        {{ $booking->business->name }} ·
                                        {{ $booking->check_in->format('d M') }} → {{ $booking->check_out->format('d M Y') }} ·
                                        <span class="font-mono">{{ $booking->reference }}</span>
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-semibold text-ink-900">{{ money($booking->total, $booking->business) }}</span>
                                    <x-ui.status-badge :status="$booking->status" />
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 flex justify-end">
                    <button type="button" wire:click="$set('selectedCustomerId', null)" class="btn-primary btn-sm">Close</button>
                </div>
            </div>
        </div>
    @endif
</div>
