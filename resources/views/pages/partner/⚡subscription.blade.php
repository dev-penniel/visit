<?php

use App\Enums\BillingCycle;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionPaymentSubmitted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.portal')] #[Title('Subscription — BookStay')] class extends Component {
    use WithFileUploads;

    public string $billing_cycle = 'monthly';

    public ?int $selected_plan_id = null;

    public $proof = null;

    public bool $showPaymentForm = false;

    public function mount(): void
    {
        $business = $this->business();

        $this->billing_cycle = $business->latestSubscription()?->billing_cycle?->value ?? 'monthly';
    }

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    #[Computed]
    public function plans()
    {
        return SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();
    }

    #[Computed]
    public function subscription(): ?Subscription
    {
        return $this->business()->activeSubscription();
    }

    #[Computed]
    public function latestSubscription(): ?Subscription
    {
        return $this->business()->latestSubscription();
    }

    #[Computed]
    public function payments()
    {
        return SubscriptionPayment::query()
            ->where('business_id', $this->business()->id)
            ->with(['subscription.plan', 'reviewer'])
            ->latest()
            ->get();
    }

    public function setCycle(string $cycle): void
    {
        $this->billing_cycle = $cycle === 'annual' ? 'annual' : 'monthly';
    }

    public function choosePlan(int $planId): void
    {
        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($planId);

        $this->selected_plan_id = $plan->id;
        $this->showPaymentForm = true;
        $this->proof = null;
    }

    public function cancelPaymentForm(): void
    {
        $this->showPaymentForm = false;
        $this->selected_plan_id = null;
        $this->proof = null;
        $this->resetValidation();
    }

    public function submitPayment(): void
    {
        $business = $this->business();

        $validated = $this->validate([
            'selected_plan_id' => ['required', 'exists:subscription_plans,id'],
            'billing_cycle' => ['required', 'in:monthly,annual'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($validated['selected_plan_id']);
        $amount = $plan->priceFor($validated['billing_cycle']);
        $path = $this->proof->store('subscription-proofs/'.$business->id, 'local');
        $originalName = $this->proof->getClientOriginalName();
        $mimeType = $this->proof->getMimeType();
        $size = $this->proof->getSize();

        $payment = DB::transaction(function () use ($business, $plan, $amount, $path, $originalName, $mimeType, $size, $validated) {
            $subscription = Subscription::query()
                ->where('business_id', $business->id)
                ->where('subscription_plan_id', $plan->id)
                ->where('status', SubscriptionStatus::Pending)
                ->latest()
                ->first();

            if (! $subscription) {
                $subscription = Subscription::create([
                    'business_id' => $business->id,
                    'subscription_plan_id' => $plan->id,
                    'billing_cycle' => $validated['billing_cycle'],
                    'status' => SubscriptionStatus::Pending,
                    'amount' => $amount,
                ]);
            } else {
                $subscription->update([
                    'billing_cycle' => $validated['billing_cycle'],
                    'amount' => $amount,
                ]);
            }

            $payment = SubscriptionPayment::create([
                'subscription_id' => $subscription->id,
                'business_id' => $business->id,
                'reference' => SubscriptionPayment::generateReference(),
                'amount' => $amount,
                'method' => 'bank_transfer',
                'proof_path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'size' => $size,
                'status' => PaymentStatus::Pending,
            ]);

            ActivityLog::record(
                'subscription.submitted',
                'Subscription payment submitted for '.$plan->name.' ('.$payment->reference.')',
                $payment,
                ['amount' => $amount],
                $business,
            );

            return $payment;
        });

        $platformAdmins = User::query()->where('role', UserRole::PlatformAdmin)->get();
        Notification::send($platformAdmins, new SubscriptionPaymentSubmitted($payment));

        $this->proof = null;
        $this->selected_plan_id = null;
        $this->showPaymentForm = false;
        unset($this->payments, $this->latestSubscription, $this->subscription);

        \Flux\Flux::toast(variant: 'success', text: 'Payment proof submitted. Platform admins will activate your plan after verification.');
    }

    public function withdrawPayment(int $paymentId): void
    {
        $payment = SubscriptionPayment::query()
            ->where('business_id', $this->business()->id)
            ->where('status', PaymentStatus::Pending)
            ->findOrFail($paymentId);

        Gate::authorize('update', $payment->subscription);

        $payment->delete();

        unset($this->payments);

        \Flux\Flux::toast(variant: 'success', text: 'Pending payment submission withdrawn.');
    }
};
?>

@php
    $business = $this->business();
    $subscription = $this->subscription;
    $latest = $this->latestSubscription;
    $bank = $business->bankDetails();
    $selectedPlan = $this->selected_plan_id
        ? $this->plans->firstWhere('id', $this->selected_plan_id)
        : null;
    $amountDue = $selectedPlan ? $selectedPlan->priceFor($billing_cycle) : null;
@endphp

<div class="space-y-6">
    <x-ui.page-header title="Subscription" subtitle="Choose a plan, submit payment and keep your workspace live.">
        @if ($latest)
            <x-ui.status-badge :status="$latest->status" />
        @endif
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="stat-label">Current plan</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">{{ $subscription?->plan->name ?? 'No active plan' }}</p>
            <p class="mt-1 text-xs text-zinc-500">
                @if ($subscription?->ends_at)
                    {{ $subscription->isActive() ? 'Renews' : 'Ended' }} {{ $subscription->ends_at->format('d M Y') }}
                @elseif ($latest)
                    {{ $latest->status->label() }}
                @else
                    Select a plan to unlock management features
                @endif
            </p>
        </div>

        <div class="card p-5">
            <p class="stat-label">Plan limits</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">
                {{ $subscription?->plan->property_limit ?? '—' }} properties
            </p>
            <p class="mt-1 text-xs text-zinc-500">
                {{ $subscription?->plan->room_limit ?? '—' }} rooms · {{ $subscription?->plan->staff_limit ?? '—' }} staff
            </p>
        </div>

        <div class="card p-5">
            <p class="stat-label">Pending payments</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">
                {{ $this->payments->where('status', PaymentStatus::Pending)->count() }}
            </p>
            <p class="mt-1 text-xs text-zinc-500">Awaiting platform verification</p>
        </div>
    </div>

    @if ($latest && $latest->status === SubscriptionStatus::Pending && ! $this->payments->where('status', PaymentStatus::Pending)->count())
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4">
            <div class="flex items-start gap-3">
                <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                <div>
                    <p class="text-sm font-semibold text-amber-900">Your plan is awaiting payment</p>
                    <p class="text-xs text-amber-800">Submit proof of payment below to activate {{ $latest->plan->name }}.</p>
                </div>
            </div>
            <button type="button" wire:click="choosePlan({{ $latest->plan->id }})" class="btn-primary btn-sm">Submit payment</button>
        </div>
    @endif

    <div class="card p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="section-title">Available plans</h2>
                <p class="text-xs text-zinc-500">Annual billing saves you two months on most plans.</p>
            </div>

            <div class="flex rounded-lg bg-zinc-100 p-1">
                @foreach (['monthly' => 'Monthly', 'annual' => 'Annual'] as $key => $label)
                    <button type="button" wire:click="setCycle('{{ $key }}')"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $billing_cycle === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-5 grid gap-4 lg:grid-cols-3">
            @forelse ($this->plans as $plan)
                @php
                    $price = $plan->priceFor($billing_cycle);
                    $isCurrent = $subscription?->plan->id === $plan->id;
                @endphp
                <article class="relative flex flex-col rounded-2xl border {{ $plan->is_featured ? 'border-brand-300 ring-2 ring-brand-100' : 'border-zinc-200' }} bg-white p-5">
                    @if ($plan->is_featured)
                        <span class="absolute -top-2.5 left-4 rounded-full bg-brand-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">Most popular</span>
                    @endif

                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-ink-900">{{ $plan->name }}</h3>
                            <p class="mt-0.5 text-xs text-zinc-500">{{ $plan->description }}</p>
                        </div>
                        @if ($isCurrent)
                            <span class="badge-success">Current</span>
                        @endif
                    </div>

                    <p class="mt-4">
                        <span class="text-3xl font-bold tracking-tight text-ink-900">{{ money($price) }}</span>
                        <span class="text-xs text-zinc-500">/ {{ $billing_cycle === 'annual' ? 'year' : 'month' }}</span>
                    </p>
                    @if ($billing_cycle === 'annual' && $plan->savingsPercentage() > 0)
                        <p class="mt-1 text-[11px] font-semibold text-emerald-700">Save {{ $plan->savingsPercentage() }}% vs monthly</p>
                    @endif

                    <dl class="mt-4 space-y-1.5 border-t border-zinc-100 pt-4 text-xs text-zinc-600">
                        <div class="flex justify-between"><dt>Properties</dt><dd class="font-semibold text-ink-900">{{ $plan->limitLabel($plan->property_limit) }}</dd></div>
                        <div class="flex justify-between"><dt>Rooms</dt><dd class="font-semibold text-ink-900">{{ $plan->limitLabel($plan->room_limit) }}</dd></div>
                        <div class="flex justify-between"><dt>Staff accounts</dt><dd class="font-semibold text-ink-900">{{ $plan->limitLabel($plan->staff_limit) }}</dd></div>
                    </dl>

                    @if ($plan->features)
                        <ul class="mt-4 space-y-1.5 text-[11px] leading-relaxed text-zinc-600">
                            @foreach ($plan->features as $feature)
                                <li class="flex items-start gap-1.5">
                                    <x-ui.icon name="check" class="mt-0.5 size-3.5 shrink-0 text-brand-600" />
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-auto pt-5">
                        <button type="button" wire:click="choosePlan({{ $plan->id }})" class="btn-primary w-full">
                            {{ $isCurrent ? 'Renew plan' : 'Select plan' }}
                        </button>
                    </div>
                </article>
            @empty
                <div class="lg:col-span-3">
                    <x-ui.empty title="No plans published" description="Platform administrators have not published subscription plans yet." icon="sparkles" />
                </div>
            @endforelse
        </div>
    </div>

    @if ($showPaymentForm && $selectedPlan)
        <form wire:submit="submitPayment" class="card overflow-hidden">
            <div class="border-b border-zinc-100 bg-zinc-50/70 px-5 py-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="section-title">Pay for {{ $selectedPlan->name }}</h2>
                        <p class="text-xs text-zinc-500">{{ BillingCycle::from($billing_cycle)->label() }} billing · {{ money($amountDue) }} payable by bank transfer</p>
                    </div>
                    <button type="button" wire:click="cancelPaymentForm" class="text-xs font-semibold text-zinc-500 hover:text-red-600">Cancel</button>
                </div>
            </div>

            <div class="grid gap-6 p-5 lg:grid-cols-2">
                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-ink-900">Bank transfer details</h3>
                    <dl class="space-y-2 rounded-xl bg-zinc-50 p-4 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Bank</dt><dd class="text-right font-medium text-ink-900">{{ $bank['bank_name'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Account name</dt><dd class="text-right font-medium text-ink-900">{{ $bank['account_name'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Account number</dt><dd class="text-right font-mono font-medium text-ink-900">{{ $bank['account_number'] }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Amount</dt><dd class="text-right font-semibold text-brand-700">{{ money($amountDue) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-zinc-500">Reference</dt><dd class="text-right font-mono font-semibold text-ink-900">{{ $business->slug }}-{{ $billing_cycle }}</dd></div>
                    </dl>
                    <p class="rounded-xl bg-sand-50 p-3 text-[11px] leading-relaxed text-sand-800">{{ $bank['instructions'] }}</p>
                </div>

                <div class="space-y-3">
                    <h3 class="text-sm font-semibold text-ink-900">Upload proof of payment</h3>
                    <div class="rounded-xl border-2 border-dashed border-zinc-300 p-5 text-center">
                        <input id="proof" type="file" wire:model="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mx-auto block text-xs text-zinc-500">
                        <p class="mt-2 text-[11px] text-zinc-400" wire:loading wire:target="proof">Uploading…</p>
                        @if ($proof && ! $errors->has('proof'))
                            <p class="mt-2 text-[11px] font-medium text-brand-700">{{ is_string($proof) ? $proof : $proof->getClientOriginalName() }}</p>
                        @endif
                        @error('proof') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <p class="text-[11px] leading-relaxed text-zinc-500">
                        Accepted formats: JPG, PNG, WEBP or PDF up to 4 MB. Documents are stored privately and only visible to platform administrators.
                    </p>
                    <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                        <x-ui.icon name="upload" class="size-4" />
                        Submit {{ money($amountDue) }} payment
                    </button>
                </div>
            </div>
        </form>
    @endif

    <div class="card overflow-hidden">
        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
            <h2 class="section-title">Payment history</h2>
            <span class="text-xs text-zinc-500">{{ $this->payments->count() }} submissions</span>
        </div>

        @if ($this->payments->isEmpty())
            <div class="p-6">
                <x-ui.empty title="No subscription payments yet" description="Choose a plan above and submit your first proof of payment." icon="credit-card" />
            </div>
        @else
            <div class="divide-y divide-zinc-100">
                @foreach ($this->payments as $payment)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
                        <div class="flex min-w-0 items-start gap-3">
                            <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-zinc-500">
                                <x-ui.icon name="receipt" class="size-5" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-ink-900">
                                    {{ money($payment->amount) }}
                                    <span class="text-xs font-normal text-zinc-400">· {{ $payment->subscription->plan->name }}</span>
                                </p>
                                <p class="text-[11px] text-zinc-500">
                                    {{ $payment->reference }} · submitted {{ $payment->created_at->format('d M Y H:i') }}
                                    @if ($payment->reviewer)
                                        · reviewed by {{ $payment->reviewer->name }}
                                    @endif
                                </p>
                                @if ($payment->rejection_reason)
                                    <p class="mt-0.5 text-[11px] text-red-600">Reason: {{ $payment->rejection_reason }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.status-badge :status="$payment->status" />
                            <a href="{{ $payment->downloadUrl() }}" data-no-spa class="btn-ghost btn-sm">
                                <x-ui.icon name="download" class="size-3.5" /> Proof
                            </a>
                            @if ($payment->status === PaymentStatus::Pending)
                                <button type="button" onclick="if (! confirm('Withdraw this pending payment submission?')) return;" wire:click="withdrawPayment({{ $payment->id }})" class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">
                                    Withdraw
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
