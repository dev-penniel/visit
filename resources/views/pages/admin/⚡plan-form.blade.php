<?php

use App\Models\ActivityLog;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Plan details - BookStay')] class extends Component {
    public ?SubscriptionPlan $subscriptionPlan = null;

    public string $name = '';

    public string $slug = '';

    public string $description = '';

    public string $monthly_price = '0';

    public string $annual_price = '0';

    public string $property_limit = '';

    public string $room_limit = '';

    public string $staff_limit = '';

    public string $features = '';

    public int $sort_order = 0;

    public bool $is_active = true;

    public bool $is_featured = false;

    public function mount(?SubscriptionPlan $subscriptionPlan = null): void
    {
        if ($subscriptionPlan && $subscriptionPlan->exists) {
            $this->subscriptionPlan = $subscriptionPlan;
            $this->name = $subscriptionPlan->name;
            $this->slug = $subscriptionPlan->slug;
            $this->description = $subscriptionPlan->description ?? '';
            $this->monthly_price = (string) $subscriptionPlan->monthly_price;
            $this->annual_price = (string) $subscriptionPlan->annual_price;
            $this->property_limit = $subscriptionPlan->property_limit === null ? '' : (string) $subscriptionPlan->property_limit;
            $this->room_limit = $subscriptionPlan->room_limit === null ? '' : (string) $subscriptionPlan->room_limit;
            $this->staff_limit = $subscriptionPlan->staff_limit === null ? '' : (string) $subscriptionPlan->staff_limit;
            $this->features = implode("\n", $subscriptionPlan->features ?? []);
            $this->sort_order = $subscriptionPlan->sort_order;
            $this->is_active = $subscriptionPlan->is_active;
            $this->is_featured = $subscriptionPlan->is_featured;
        }
    }

    public function updatedName(string $value): void
    {
        if (! $this->subscriptionPlan) {
            $this->slug = Str::slug($value);
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'alpha_dash', 'unique:subscription_plans,slug,'.($this->subscriptionPlan?->id ?? 'NULL')],
            'description' => ['nullable', 'string', 'max:1000'],
            'monthly_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'annual_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'property_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'room_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'staff_limit' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'features' => ['nullable', 'string', 'max:4000'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
        ]);

        $features = collect(preg_split('/\r\n|\r|\n/', (string) $validated['features']))
            ->map(fn (string $feature) => trim($feature))
            ->filter()
            ->values()
            ->all();

        $payload = [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?: null,
            'monthly_price' => $validated['monthly_price'],
            'annual_price' => $validated['annual_price'],
            'property_limit' => $validated['property_limit'] !== '' ? (int) $validated['property_limit'] : null,
            'room_limit' => $validated['room_limit'] !== '' ? (int) $validated['room_limit'] : null,
            'staff_limit' => $validated['staff_limit'] !== '' ? (int) $validated['staff_limit'] : null,
            'features' => $features ?: null,
            'sort_order' => (int) $validated['sort_order'],
            'is_active' => (bool) $validated['is_active'],
            'is_featured' => (bool) $validated['is_featured'],
        ];

        if ($this->subscriptionPlan) {
            $this->subscriptionPlan->update($payload);
            $plan = $this->subscriptionPlan;

            ActivityLog::record('plan.updated', 'Subscription plan '.$plan->name.' updated', $plan);

            \Flux\Flux::toast(variant: 'success', text: $plan->name.' updated.');
        } else {
            $plan = SubscriptionPlan::create($payload);

            ActivityLog::record('plan.created', 'Subscription plan '.$plan->name.' created', $plan);

            \Flux\Flux::toast(variant: 'success', text: $plan->name.' created.');
        }

        $this->redirectRoute('admin.plans.index', navigate: true);
    }
};
?>

@php
    $isEditing = (bool) $this->subscriptionPlan;
@endphp

<div class="mx-auto max-w-4xl space-y-5">
    <x-ui.page-header
        :title="$isEditing ? 'Edit plan' : 'New plan'"
        :subtitle="$isEditing ? 'Update pricing, limits and features for this plan.' : 'Create a subscription plan partners can activate.'"
    >
        <a href="{{ route('admin.plans.index') }}" class="btn-ghost">
            <x-ui.icon name="arrow-left" class="size-4" /> All plans
        </a>
    </x-ui.page-header>

    <form wire:submit="save" class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="space-y-5">
            <section class="card p-6">
                <h2 class="section-title">Plan identity</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="name">Plan name</label>
                        <input id="name" type="text" wire:model.live.debounce.400ms="name" required class="field" placeholder="Growth">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="slug">Slug</label>
                        <input id="slug" type="text" wire:model="slug" required class="field font-mono text-xs" placeholder="growth">
                        @error('slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="description">Short description</label>
                        <input id="description" type="text" wire:model="description" class="field" placeholder="For growing portfolios with multiple properties.">
                        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Pricing</h2>
                <p class="mt-1 text-xs text-zinc-500">Prices are charged in the platform currency.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="monthly_price">Monthly price</label>
                        <input id="monthly_price" type="number" step="0.01" min="0" wire:model.live="monthly_price" required class="field">
                        @error('monthly_price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="annual_price">Annual price</label>
                        <input id="annual_price" type="number" step="0.01" min="0" wire:model.live="annual_price" required class="field">
                        @error('annual_price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                @php
                    $monthlyYear = (float) $monthly_price * 12;
                    $savings = $monthlyYear > 0 && (float) $annual_price < $monthlyYear
                        ? (int) round((($monthlyYear - (float) $annual_price) / $monthlyYear) * 100)
                        : 0;
                @endphp
                <p class="mt-3 text-[11px] font-semibold {{ $savings > 0 ? 'text-emerald-700' : 'text-zinc-500' }}">
                    @if ($savings > 0)
                        Annual billing saves partners {{ $savings }}% compared to paying monthly.
                    @else
                        Set an annual price below {{ money($monthlyYear) }} to show a savings badge.
                    @endif
                </p>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Plan limits</h2>
                <p class="mt-1 text-xs text-zinc-500">Leave a limit empty for unlimited. Limits are enforced when partners create resources.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="field-label" for="property_limit">Properties</label>
                        <input id="property_limit" type="number" min="1" wire:model="property_limit" class="field" placeholder="Unlimited">
                        @error('property_limit') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="room_limit">Rooms</label>
                        <input id="room_limit" type="number" min="1" wire:model="room_limit" class="field" placeholder="Unlimited">
                        @error('room_limit') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="staff_limit">Staff accounts</label>
                        <input id="staff_limit" type="number" min="1" wire:model="staff_limit" class="field" placeholder="Unlimited">
                        @error('staff_limit') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Features</h2>
                <p class="mt-1 text-xs text-zinc-500">One feature per line. These appear as a checklist on the partner subscription page.</p>
                <textarea id="features" wire:model="features" rows="6" class="field mt-3 font-mono text-xs" placeholder="Up to 3 properties
Priority email support
Advanced reporting
Channel manager"></textarea>
                @error('features') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </section>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Visibility</h2>

                <div class="mt-3 space-y-3">
                    <label class="flex items-start gap-3">
                        <input type="checkbox" wire:model="is_active" class="mt-0.5 size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                        <span>
                            <span class="block text-sm font-medium text-ink-900">Published</span>
                            <span class="block text-[11px] text-zinc-500">Partners can select and pay for this plan.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3">
                        <input type="checkbox" wire:model="is_featured" class="mt-0.5 size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                        <span>
                            <span class="block text-sm font-medium text-ink-900">Featured plan</span>
                            <span class="block text-[11px] text-zinc-500">Highlighted as the most popular option.</span>
                        </span>
                    </label>
                </div>

                <div class="mt-4">
                    <label class="field-label" for="sort_order">Display order</label>
                    <input id="sort_order" type="number" min="0" wire:model="sort_order" class="field">
                    @error('sort_order') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Preview</h2>
                <p class="mt-2 text-lg font-bold text-ink-900">{{ $name ?: 'Plan name' }}</p>
                <p class="text-xs text-zinc-500">{{ money($monthly_price) }} / month</p>
                <dl class="mt-3 space-y-1 border-t border-zinc-100 pt-3 text-[11px] text-zinc-500">
                    <div class="flex justify-between"><dt>Properties</dt><dd class="font-semibold text-ink-900">{{ $property_limit !== '' ? $property_limit : 'Unlimited' }}</dd></div>
                    <div class="flex justify-between"><dt>Rooms</dt><dd class="font-semibold text-ink-900">{{ $room_limit !== '' ? $room_limit : 'Unlimited' }}</dd></div>
                    <div class="flex justify-between"><dt>Staff</dt><dd class="font-semibold text-ink-900">{{ $staff_limit !== '' ? $staff_limit : 'Unlimited' }}</dd></div>
                </dl>
            </div>

            <div class="card p-5">
                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $isEditing ? 'Save changes' : 'Create plan' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <a href="{{ route('admin.plans.index') }}" class="btn-ghost mt-2 w-full justify-center">Cancel</a>
            </div>
        </aside>
    </form>
</div>
