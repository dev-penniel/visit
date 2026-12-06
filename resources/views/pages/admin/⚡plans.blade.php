<?php

use App\Models\SubscriptionPlan;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Subscription plans — BookStay')] class extends Component {
    public function plans()
    {
        return SubscriptionPlan::query()
            ->withCount(['subscriptions', 'subscriptions as active_subscriptions_count' => fn ($query) => $query->where('status', 'active')])
            ->orderBy('sort_order')
            ->orderBy('monthly_price')
            ->get();
    }

    public function toggleActive(int $planId): void
    {
        $plan = SubscriptionPlan::query()->findOrFail($planId);
        $plan->update(['is_active' => ! $plan->is_active]);

        \Flux\Flux::toast(variant: 'success', text: $plan->is_active ? $plan->name.' is published.' : $plan->name.' is hidden from partners.');
    }

    public function toggleFeatured(int $planId): void
    {
        $plan = SubscriptionPlan::query()->findOrFail($planId);
        $plan->update(['is_featured' => ! $plan->is_featured]);

        \Flux\Flux::toast(variant: 'success', text: 'Plan highlight updated.');
    }

    public function delete(int $planId): void
    {
        $plan = SubscriptionPlan::query()->withCount('subscriptions')->findOrFail($planId);

        if ($plan->subscriptions_count > 0) {
            \Flux\Flux::toast(variant: 'danger', text: 'This plan has subscriptions on record. Deactivate it instead of deleting.');

            return;
        }

        $plan->delete();

        \Flux\Flux::toast(variant: 'success', text: $plan->name.' deleted.');
    }
};
?>

@php
    $plans = $this->plans();
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Subscription plans" subtitle="Define the plans, limits and pricing offered to partners.">
        <a href="{{ route('admin.plans.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> New plan</a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Plans" :value="$plans->count()" icon="sparkles" />
        <x-ui.stat label="Published" :value="$plans->where('is_active', true)->count()" icon="check-circle" tone="emerald" />
        <x-ui.stat label="Active subscriptions" :value="$plans->sum('active_subscriptions_count')" icon="users" tone="sky" />
    </div>

    @if ($plans->isEmpty())
        <x-ui.empty title="No subscription plans yet" description="Create a plan so partners can activate their workspace." icon="sparkles">
            <a href="{{ route('admin.plans.create') }}" class="btn-primary">Create your first plan</a>
        </x-ui.empty>
    @else
        <div class="grid gap-5 lg:grid-cols-2 xl:grid-cols-3">
            @foreach ($plans as $plan)
                <article class="card flex flex-col p-5 {{ $plan->is_featured ? 'ring-2 ring-brand-200' : '' }}">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <h2 class="text-base font-semibold text-ink-900">{{ $plan->name }}</h2>
                                @if ($plan->is_featured)
                                    <span class="badge bg-brand-50 text-brand-700">Featured</span>
                                @endif
                                @if ($plan->is_active)
                                    <span class="badge-success">Published</span>
                                @else
                                    <span class="badge-neutral">Hidden</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-zinc-500">{{ $plan->description ?: 'No description' }}</p>
                        </div>
                        <div class="text-right">
                            <p class="text-lg font-bold text-ink-900">{{ money($plan->monthly_price) }}</p>
                            <p class="text-[10px] uppercase tracking-wide text-zinc-400">per month</p>
                        </div>
                    </div>

                    <dl class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-zinc-50 p-3 text-center text-[11px]">
                        <div>
                            <dt class="text-zinc-400">Properties</dt>
                            <dd class="mt-0.5 text-sm font-bold text-ink-900">{{ $plan->limitLabel($plan->property_limit) }}</dd>
                        </div>
                        <div>
                            <dt class="text-zinc-400">Rooms</dt>
                            <dd class="mt-0.5 text-sm font-bold text-ink-900">{{ $plan->limitLabel($plan->room_limit) }}</dd>
                        </div>
                        <div>
                            <dt class="text-zinc-400">Staff</dt>
                            <dd class="mt-0.5 text-sm font-bold text-ink-900">{{ $plan->limitLabel($plan->staff_limit) }}</dd>
                        </div>
                    </dl>

                    <div class="mt-3 flex items-center justify-between text-[11px] text-zinc-500">
                        <span>Annual {{ money($plan->annual_price) }}</span>
                        @if ($plan->savingsPercentage() > 0)
                            <span class="font-semibold text-emerald-700">Save {{ $plan->savingsPercentage() }}%</span>
                        @endif
                    </div>

                    <div class="mt-3 rounded-xl bg-white text-[11px] text-zinc-500">
                        {{ $plan->subscriptions_count }} {{ Str::plural('subscription', $plan->subscriptions_count) }} ·
                        {{ $plan->active_subscriptions_count }} active
                    </div>

                    @if ($plan->features)
                        <ul class="mt-3 space-y-1 text-[11px] text-zinc-600">
                            @foreach (array_slice($plan->features, 0, 4) as $feature)
                                <li class="flex items-start gap-1.5"><x-ui.icon name="check" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> {{ $feature }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="mt-auto flex flex-wrap gap-1.5 border-t border-zinc-100 pt-4">
                        <a href="{{ route('admin.plans.edit', $plan) }}" class="btn-primary btn-sm">Edit</a>
                        <button type="button" wire:click="toggleActive({{ $plan->id }})" class="btn-ghost btn-sm">
                            {{ $plan->is_active ? 'Hide' : 'Publish' }}
                        </button>
                        <button type="button" wire:click="toggleFeatured({{ $plan->id }})" class="btn-ghost btn-sm">
                            {{ $plan->is_featured ? 'Unfeature' : 'Feature' }}
                        </button>
                        <button type="button" onclick="if (! confirm('Delete this plan? This cannot be undone.')) return;" wire:click="delete({{ $plan->id }})" class="btn-ghost btn-sm ml-auto text-red-600 hover:border-red-200 hover:bg-red-50">
                            Delete
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
