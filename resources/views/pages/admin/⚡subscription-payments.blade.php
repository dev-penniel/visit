<?php

use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Services\PaymentVerificationService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Subscription payments - BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'pending';

    #[Url]
    public string $business = '';

    public string $search = '';

    public ?int $rejectingPaymentId = null;

    public string $rejection_reason = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBusiness(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    #[Computed]
    public function counts(): array
    {
        return [
            'all' => SubscriptionPayment::query()->count(),
            'pending' => SubscriptionPayment::query()->where('status', PaymentStatus::Pending)->count(),
            'approved' => SubscriptionPayment::query()->where('status', PaymentStatus::Approved)->count(),
            'rejected' => SubscriptionPayment::query()->where('status', PaymentStatus::Rejected)->count(),
        ];
    }

    #[Computed]
    public function totals(): array
    {
        return [
            'approved' => (float) SubscriptionPayment::query()->where('status', PaymentStatus::Approved)->sum('amount'),
            'pending' => (float) SubscriptionPayment::query()->where('status', PaymentStatus::Pending)->sum('amount'),
            'active_subscriptions' => Subscription::query()->where('status', 'active')->count(),
        ];
    }

    #[Computed]
    public function businesses()
    {
        return Business::query()->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function payments()
    {
        return SubscriptionPayment::query()
            ->with(['business', 'subscription.plan', 'reviewer'])
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->business !== '', fn ($query) => $query->where('business_id', $this->business))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('reference', 'like', $term)
                    ->orWhereHas('business', fn ($business) => $business
                        ->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term)));
            })
            ->latest()
            ->paginate(12);
    }

    public function approve(int $paymentId): void
    {
        Gate::authorize('manage', Subscription::class);

        $payment = SubscriptionPayment::query()
            ->where('status', PaymentStatus::Pending)
            ->with(['business', 'subscription.plan'])
            ->findOrFail($paymentId);

        app(PaymentVerificationService::class)->approveSubscriptionPayment($payment, auth()->user());

        unset($this->payments, $this->counts, $this->totals);

        \Flux\Flux::toast(variant: 'success', text: $payment->business->name.' subscription activated.');
    }

    public function startReject(int $paymentId): void
    {
        $this->rejectingPaymentId = $paymentId;
        $this->rejection_reason = '';
    }

    public function reject(): void
    {
        Gate::authorize('manage', Subscription::class);

        $validated = $this->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $payment = SubscriptionPayment::query()
            ->where('status', PaymentStatus::Pending)
            ->with(['business', 'subscription.plan'])
            ->findOrFail($this->rejectingPaymentId);

        app(PaymentVerificationService::class)->rejectSubscriptionPayment(
            $payment,
            auth()->user(),
            $validated['rejection_reason'],
        );

        $this->rejectingPaymentId = null;
        $this->rejection_reason = '';
        unset($this->payments, $this->counts);

        \Flux\Flux::toast(variant: 'success', text: 'Payment rejected and the partner notified.');
    }
};
?>

@php
    $counts = $this->counts;
    $totals = $this->totals;
    $payments = $this->payments;
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Subscription payments" subtitle="Verify proof of payment and activate partner subscriptions.">
        <a href="{{ route('admin.plans.index') }}" class="btn-ghost">
            <x-ui.icon name="sparkles" class="size-4" /> Plans
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Approved revenue" :value="money($totals['approved'])" icon="credit-card" tone="emerald" :hint="$totals['active_subscriptions'].' active subscriptions'" />
        <x-ui.stat label="Pending value" :value="money($totals['pending'])" icon="clock" tone="sand" :hint="$counts['pending'].' payments awaiting review'" />
        <x-ui.stat label="Submissions" :value="$counts['all']" icon="receipt" hint="All subscription payment records" />
    </div>

    <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
        @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
            <button type="button" wire:click="setStatus('{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                {{ $label }} <span class="ml-1 rounded bg-zinc-100 px-1 text-[10px] text-zinc-500">{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <div class="card p-4">
        <div class="grid gap-3 sm:grid-cols-[1.6fr_1fr]">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search reference, business or email" class="field py-2">
            <select wire:model.live="business" class="field py-2">
                <option value="">All businesses</option>
                @foreach ($this->businesses as $businessOption)
                    <option value="{{ $businessOption->id }}">{{ $businessOption->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if ($payments->isEmpty())
        <x-ui.empty title="Nothing in this queue" description="Subscription payment submissions will appear here as partners submit proof." icon="credit-card" />
    @else
        <div class="space-y-3">
            @foreach ($payments as $payment)
                <article class="card p-5" wire:key="subscription-payment-{{ $payment->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                                <x-ui.icon name="credit-card" class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('admin.businesses.show', $payment->business) }}" class="text-sm font-semibold text-ink-900 hover:text-brand-700">
                                        {{ $payment->business->name }}
                                    </a>
                                    <x-ui.status-badge :status="$payment->status" />
                                </div>
                                <p class="mt-0.5 text-xs text-zinc-500">
                                    {{ $payment->subscription->plan->name }} ·
                                    {{ $payment->subscription->billing_cycle->label() }} ·
                                    <span class="font-mono">{{ $payment->reference }}</span>
                                </p>
                                <p class="text-[11px] text-zinc-400">
                                    Submitted {{ $payment->created_at->format('d M Y H:i') }}
                                    @if ($payment->reviewer)
                                        · reviewed by {{ $payment->reviewer->name }} {{ $payment->reviewed_at?->format('d M Y') }}
                                    @endif
                                </p>
                                @if ($payment->rejection_reason)
                                    <p class="mt-1 text-[11px] text-red-600">Reason: {{ $payment->rejection_reason }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="text-right">
                            <p class="text-lg font-bold text-ink-900">{{ money($payment->amount) }}</p>
                            <p class="text-[10px] uppercase tracking-wide text-zinc-400">Bank transfer</p>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.subscription-payments.proof', $payment) }}" data-no-spa class="btn-ghost btn-sm">
                                <x-ui.icon name="download" class="size-3.5" /> Proof of payment
                            </a>
                            <a href="{{ route('admin.businesses.show', $payment->business) }}" class="btn-ghost btn-sm">
                                Business profile
                            </a>
                        </div>

                        @if ($payment->status === PaymentStatus::Pending)
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" wire:click="startReject({{ $payment->id }})" class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">
                                    Reject
                                </button>
                                <button type="button" wire:click="approve({{ $payment->id }})" class="btn-primary btn-sm" wire:loading.attr="disabled">
                                    Approve &amp; activate
                                </button>
                            </div>
                        @endif
                    </div>

                    @if ($rejectingPaymentId === $payment->id)
                        <form wire:submit="reject" class="mt-3 rounded-xl bg-red-50 p-4">
                            <label class="field-label text-red-700" for="rejection_reason">Reason for rejection</label>
                            <textarea id="rejection_reason" wire:model="rejection_reason" rows="2" class="field" placeholder="Explain what the partner needs to correct."></textarea>
                            @error('rejection_reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            <div class="mt-2 flex justify-end gap-2">
                                <button type="button" wire:click="$set('rejectingPaymentId', null)" class="btn-ghost btn-sm">Cancel</button>
                                <button type="submit" class="btn-danger btn-sm">Reject payment</button>
                            </div>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $payments->links('partials.pagination') }}
    @endif
</div>
