<?php

use App\Enums\BookingStatus;
use App\Enums\BusinessStatus;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Notifications\BusinessStatusChanged;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Business details — BookStay')] class extends Component {
    public Business $business;

    public string $rejection_reason = '';

    public bool $showRejectForm = false;

    public function mount(Business $business): void
    {
        Gate::authorize('view', $business);

        $this->business = $business->load(['owner', 'users']);
    }

    #[Computed]
    public function subscription()
    {
        return $this->business->activeSubscription();
    }

    #[Computed]
    public function subscriptions()
    {
        return $this->business->subscriptions()->with('plan')->latest()->get();
    }

    #[Computed]
    public function properties()
    {
        return $this->business->properties()->withCount('rooms')->orderBy('name')->get();
    }

    #[Computed]
    public function bookings()
    {
        return $this->business->bookings()
            ->with(['property', 'room'])
            ->latest()
            ->take(8)
            ->get();
    }

    #[Computed]
    public function payments()
    {
        return $this->business->subscriptionPayments()
            ->with(['subscription.plan', 'reviewer'])
            ->latest()
            ->take(8)
            ->get();
    }

    #[Computed]
    public function stats(): array
    {
        $confirmed = [BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed];

        return [
            'properties' => $this->business->properties()->count(),
            'rooms' => $this->business->rooms()->count(),
            'users' => $this->business->users()->count(),
            'bookings' => $this->business->bookings()->count(),
            'revenue' => (float) $this->business->bookings()->whereIn('status', $confirmed)->sum('total'),
            'pending_proofs' => \App\Models\PaymentProof::query()
                ->where('business_id', $this->business->id)
                ->where('status', \App\Enums\PaymentStatus::Pending)
                ->count(),
        ];
    }

    public function approve(): void
    {
        Gate::authorize('approve', $this->business);

        $this->business->update([
            'status' => BusinessStatus::Approved,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
            'rejection_reason' => null,
        ]);

        Notification::send($this->business->users, new BusinessStatusChanged($this->business, BusinessStatus::Approved));

        ActivityLog::record('business.approved', 'Business '.$this->business->name.' approved', $this->business, [], $this->business);

        $this->business->refresh();

        \Flux\Flux::toast(variant: 'success', text: $this->business->name.' is now approved.');
    }

    public function reject(): void
    {
        $this->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);

        Gate::authorize('reject', $this->business);

        $this->business->update([
            'status' => BusinessStatus::Rejected,
            'rejection_reason' => $this->rejection_reason,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        Notification::send($this->business->users, new BusinessStatusChanged($this->business, BusinessStatus::Rejected));

        ActivityLog::record('business.rejected', 'Business '.$this->business->name.' rejected', $this->business, [
            'reason' => $this->rejection_reason,
        ], $this->business);

        $this->showRejectForm = false;
        $this->rejection_reason = '';
        $this->business->refresh();

        \Flux\Flux::toast(variant: 'success', text: $this->business->name.' has been rejected.');
    }

    public function suspend(): void
    {
        Gate::authorize('suspend', $this->business);

        $this->business->update(['status' => BusinessStatus::Suspended]);

        Notification::send($this->business->users, new BusinessStatusChanged($this->business, BusinessStatus::Suspended));

        ActivityLog::record('business.suspended', 'Business '.$this->business->name.' suspended', $this->business, [], $this->business);

        $this->business->refresh();

        \Flux\Flux::toast(variant: 'success', text: $this->business->name.' has been suspended.');
    }

    public function reactivate(): void
    {
        Gate::authorize('reactivate', $this->business);

        $this->business->update([
            'status' => BusinessStatus::Approved,
            'approved_at' => $this->business->approved_at ?? now(),
            'approved_by' => $this->business->approved_by ?? auth()->id(),
        ]);

        Notification::send($this->business->users, new BusinessStatusChanged($this->business, BusinessStatus::Approved));

        ActivityLog::record('business.reactivated', 'Business '.$this->business->name.' reactivated', $this->business, [], $this->business);

        $this->business->refresh();

        \Flux\Flux::toast(variant: 'success', text: $this->business->name.' has been reactivated.');
    }
};
?>

@php
    $stats = $this->stats;
    $subscription = $this->subscription;
    $bank = $this->business->bankDetails();
@endphp

<div class="space-y-5">
    <x-ui.page-header :title="$business->name" :subtitle="$business->city.', '.$business->country.' · '.$business->type">
        <a href="{{ route('admin.businesses.index') }}" class="btn-ghost"><x-ui.icon name="arrow-left" class="size-4" /> All businesses</a>
        <x-ui.status-badge :status="$business->status" />

        @if ($business->status === BusinessStatus::Pending || $business->status === BusinessStatus::Rejected)
            <button type="button" wire:click="approve" class="btn-primary">Approve business</button>
            <button type="button" wire:click="$set('showRejectForm', true)" class="btn-ghost text-red-600 hover:border-red-200 hover:bg-red-50">Reject</button>
        @elseif ($business->status === BusinessStatus::Approved)
            <button type="button" onclick="if (! confirm('Suspend this business?')) return;" wire:click="suspend" class="btn-ghost text-red-600 hover:border-red-200 hover:bg-red-50">Suspend</button>
        @elseif ($business->status === BusinessStatus::Suspended)
            <button type="button" wire:click="reactivate" class="btn-primary">Reactivate business</button>
        @endif
    </x-ui.page-header>

    @if ($showRejectForm)
        <form wire:submit="reject" class="card border-red-200 p-5">
            <h2 class="text-sm font-semibold text-red-700">Reject application</h2>
            <p class="mt-1 text-xs text-zinc-500">The partner receives this reason by email and in-app notification.</p>
            <textarea wire:model="rejection_reason" rows="2" class="field mt-3" placeholder="Explain what the partner needs to correct."></textarea>
            @error('rejection_reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            <div class="mt-3 flex justify-end gap-2">
                <button type="button" wire:click="$set('showRejectForm', false)" class="btn-ghost btn-sm">Cancel</button>
                <button type="submit" class="btn-danger btn-sm">Reject business</button>
            </div>
        </form>
    @endif

    @if ($business->rejection_reason && $business->status === BusinessStatus::Rejected)
        <div class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" />
            <p>Rejection reason on file: {{ $business->rejection_reason }}</p>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Revenue" :value="money($stats['revenue'], $business)" icon="chart" tone="emerald" />
        <x-ui.stat label="Bookings" :value="$stats['bookings']" icon="calendar" :hint="$stats['pending_proofs'].' proofs awaiting verification'" />
        <x-ui.stat label="Portfolio" :value="$stats['properties'].' properties'" icon="building" tone="sand" :hint="$stats['rooms'].' rooms'" />
        <x-ui.stat label="Team" :value="$stats['users']" icon="users" tone="sky" :hint="$business->owner?->name" />
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_360px]">
        <div class="space-y-5">
            <div class="card p-6">
                <h2 class="section-title">Business profile</h2>
                <p class="mt-3 text-sm leading-relaxed text-zinc-600">{{ $business->description ?: 'No description provided.' }}</p>

                <dl class="mt-5 grid gap-3 text-xs sm:grid-cols-2">
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Owner</dt>
                        <dd class="mt-1 font-semibold text-ink-900">{{ $business->owner?->name ?? '—' }}</dd>
                        <dd class="text-zinc-500">{{ $business->owner?->email }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Contact</dt>
                        <dd class="mt-1 font-semibold text-ink-900">{{ $business->email ?: '—' }}</dd>
                        <dd class="text-zinc-500">{{ $business->phone ?: 'No phone' }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Location</dt>
                        <dd class="mt-1 font-semibold text-ink-900">{{ $business->address ?: 'No street address' }}</dd>
                        <dd class="text-zinc-500">{{ $business->city }}, {{ $business->country }}</dd>
                    </div>
                    <div class="rounded-xl bg-zinc-50 p-3">
                        <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Application</dt>
                        <dd class="mt-1 font-semibold text-ink-900">Submitted {{ $business->created_at->format('d M Y') }}</dd>
                        <dd class="text-zinc-500">{{ $business->approved_at ? 'Approved '.$business->approved_at->format('d M Y') : 'Not approved' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                    <h2 class="section-title">Properties</h2>
                    <span class="text-xs text-zinc-500">{{ $this->properties->count() }} total</span>
                </div>

                @if ($this->properties->isEmpty())
                    <div class="p-6">
                        <x-ui.empty title="No properties yet" description="This partner has not published any accommodation." icon="building" />
                    </div>
                @else
                    <div class="divide-y divide-zinc-100">
                        @foreach ($this->properties as $property)
                            <div class="flex flex-wrap items-center gap-3 px-5 py-3">
                                <img src="{{ $property->coverImage() }}" alt="" class="size-12 rounded-lg object-cover" loading="lazy" onerror="this.style.display='none'">
                                <div class="min-w-0 flex-1">
                                    <p class="line-clamp-1 text-sm font-semibold text-ink-900">{{ $property->name }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $property->type->label() }} · {{ $property->rooms_count }} rooms · {{ $property->city }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($property->is_active)
                                        <span class="badge-success">Live</span>
                                    @else
                                        <span class="badge-neutral">Hidden</span>
                                    @endif
                                    <a href="{{ route('properties.show', $property) }}" target="_blank" class="btn-ghost btn-sm">View</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                    <h2 class="section-title">Recent bookings</h2>
                    <a href="{{ route('admin.bookings.index', ['business' => $business->id]) }}" class="text-xs font-semibold text-brand-700 hover:underline">All bookings</a>
                </div>

                @if ($this->bookings->isEmpty())
                    <div class="p-6">
                        <x-ui.empty title="No bookings yet" description="Reservations for this business will appear here." icon="calendar" />
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Guest</th>
                                    <th>Property</th>
                                    <th>Stay</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($this->bookings as $booking)
                                    <tr>
                                        <td class="font-mono text-[11px] font-semibold text-ink-900">{{ $booking->reference }}</td>
                                        <td class="text-xs">{{ $booking->guest_name }}</td>
                                        <td class="text-xs">{{ $booking->property->name }}</td>
                                        <td class="text-xs">{{ $booking->check_in->format('d M') }} → {{ $booking->check_out->format('d M') }}</td>
                                        <td class="text-xs font-semibold">{{ money($booking->total, $business) }}</td>
                                        <td><x-ui.status-badge :status="$booking->status" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <aside class="space-y-4">
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-ink-900">Subscription</h2>
                    @if ($subscription)
                        <span class="badge-success">Active</span>
                    @else
                        <span class="badge-danger">Inactive</span>
                    @endif
                </div>

                @if ($subscription)
                    <p class="mt-3 text-base font-semibold text-ink-900">{{ $subscription->plan->name }}</p>
                    <p class="text-xs text-zinc-500">
                        {{ $subscription->billing_cycle->label() }} · {{ money($subscription->amount) }}
                        · ends {{ $subscription->ends_at?->format('d M Y') ?? 'never' }}
                    </p>
                    <dl class="mt-3 space-y-1 border-t border-zinc-100 pt-3 text-[11px] text-zinc-500">
                        <div class="flex justify-between"><dt>Properties</dt><dd>{{ $subscription->plan->limitLabel($subscription->plan->property_limit) }}</dd></div>
                        <div class="flex justify-between"><dt>Rooms</dt><dd>{{ $subscription->plan->limitLabel($subscription->plan->room_limit) }}</dd></div>
                        <div class="flex justify-between"><dt>Staff</dt><dd>{{ $subscription->plan->limitLabel($subscription->plan->staff_limit) }}</dd></div>
                    </dl>
                @else
                    <p class="mt-3 text-xs text-zinc-500">No active subscription. The partner cannot manage properties until a plan is activated.</p>
                @endif

                @if ($this->subscriptions->count() > 1)
                    <p class="mt-3 text-[11px] text-zinc-400">{{ $this->subscriptions->count() }} subscriptions on record</p>
                @endif
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Bank account</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Bank</dt><dd class="text-right font-medium text-ink-900">{{ $bank['bank_name'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Account</dt><dd class="text-right font-medium text-ink-900">{{ $bank['account_name'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Number</dt><dd class="text-right font-mono font-medium text-ink-900">{{ $bank['account_number'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Currency</dt><dd class="text-right font-medium text-ink-900">{{ $business->currency }}</dd></div>
                </dl>
            </div>

            <div class="card overflow-hidden">
                <div class="border-b border-zinc-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-ink-900">Subscription payments</h2>
                </div>

                @if ($this->payments->isEmpty())
                    <p class="px-5 py-4 text-xs text-zinc-500">No subscription payments submitted.</p>
                @else
                    <div class="divide-y divide-zinc-100">
                        @foreach ($this->payments as $payment)
                            <div class="flex items-center justify-between gap-2 px-5 py-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-ink-900">{{ money($payment->amount) }}</p>
                                    <p class="text-[10px] text-zinc-500">{{ $payment->reference }} · {{ $payment->created_at->format('d M Y') }}</p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.status-badge :status="$payment->status" />
                                    <a href="{{ route('admin.subscription-payments.proof', $payment) }}" data-no-spa class="text-zinc-400 hover:text-brand-700" title="Download proof">
                                        <x-ui.icon name="download" class="size-4" />
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Team members</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($business->users as $member)
                        <li class="flex items-center gap-2">
                            <span class="flex size-7 items-center justify-center rounded-full bg-zinc-100 text-[10px] font-bold text-zinc-600">{{ initials($member->name) }}</span>
                            <div class="min-w-0">
                                <p class="truncate text-xs font-medium text-ink-900">{{ $member->name }}</p>
                                <p class="truncate text-[10px] text-zinc-500">{{ ucfirst($member->pivot->role) }} · {{ $member->email }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
</div>
