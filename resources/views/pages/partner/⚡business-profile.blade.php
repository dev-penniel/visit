<?php

use App\Enums\PropertyType;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Business profile — BookStay')] class extends Component {
    public string $name = '';

    public string $type = 'guesthouse';

    public string $description = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $city = '';

    public string $country = '';

    public string $website = '';

    public string $currency = 'USD';

    public string $check_in_time = '14:00';

    public string $check_out_time = '10:00';

    public string $bank_name = '';

    public string $bank_account_name = '';

    public string $bank_account_number = '';

    public string $payment_instructions = '';

    public array $amenities = [];

    public array $amenityOptions = [
        'Free WiFi', 'Breakfast', 'Swimming pool', 'Free parking', 'Restaurant',
        'Bar', 'Spa', 'Fitness centre', 'Airport shuttle', 'Pet friendly',
        'Room service', 'Laundry service', '24-hour reception', 'Conference rooms',
    ];

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function mount(): void
    {
        $business = $this->business();

        Gate::authorize('update', $business);

        $this->name = $business->name;
        $this->type = $business->type ?: 'guesthouse';
        $this->description = $business->description ?? '';
        $this->email = $business->email ?? '';
        $this->phone = $business->phone ?? '';
        $this->address = $business->address ?? '';
        $this->city = $business->city ?? '';
        $this->country = $business->country ?? '';
        $this->website = $business->website ?? '';
        $this->currency = $business->currency ?: 'USD';
        $this->check_in_time = substr((string) $business->check_in_time, 0, 5) ?: '14:00';
        $this->check_out_time = substr((string) $business->check_out_time, 0, 5) ?: '10:00';
        $this->bank_name = $business->bank_name ?? '';
        $this->bank_account_name = $business->bank_account_name ?? '';
        $this->bank_account_number = $business->bank_account_number ?? '';
        $this->payment_instructions = $business->payment_instructions ?? '';
        $this->amenities = $business->amenities ?? [];
    }

    public function save(): void
    {
        $business = $this->business();

        Gate::authorize('update', $business);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:hotel,guesthouse,lodge,bed_and_breakfast,resort,apartment'],
            'description' => ['nullable', 'string', 'max:5000'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'url', 'max:190'],
            'currency' => ['required', 'in:USD,ZAR,KES,GBP,EUR,NGN,GHS,TZS'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_account_name' => ['nullable', 'string', 'max:160'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'amenities' => ['array'],
        ]);

        $business->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'country' => $validated['country'] ?? null,
            'website' => $validated['website'] ?? null,
            'currency' => $validated['currency'],
            'check_in_time' => $validated['check_in_time'],
            'check_out_time' => $validated['check_out_time'],
            'bank_name' => $validated['bank_name'] ?? null,
            'bank_account_name' => $validated['bank_account_name'] ?? null,
            'bank_account_number' => $validated['bank_account_number'] ?? null,
            'payment_instructions' => $validated['payment_instructions'] ?? null,
            'amenities' => array_values($validated['amenities']),
        ]);

        ActivityLog::record('business.updated', 'Business profile updated for '.$business->name, $business, [], $business);

        \Flux\Flux::toast(variant: 'success', text: 'Business profile saved.');
    }
};
?>

@php
    $business = $this->business();
    $subscription = $business->activeSubscription();
@endphp

<div class="space-y-5">
    <x-ui.page-header :title="$business->name" subtitle="Business identity, contact details and the bank account guests pay into.">
        <x-ui.status-badge :status="$business->status" />
    </x-ui.page-header>

    @if ($business->status === \App\Enums\BusinessStatus::Rejected && $business->rejection_reason)
        <div class="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
            <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" />
            <p>Application feedback: {{ $business->rejection_reason }}</p>
        </div>
    @endif

    <form wire:submit="save" class="grid gap-6 xl:grid-cols-[1fr_320px]">
        <div class="space-y-5">
            <section class="card p-6">
                <h2 class="section-title">Business identity</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="field-label" for="name">Business name</label>
                        <input id="name" type="text" wire:model="name" required class="field">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="type">Accommodation type</label>
                        <select id="type" wire:model="type" class="field">
                            @foreach (PropertyType::cases() as $propertyType)
                                <option value="{{ $propertyType->value }}">{{ $propertyType->label() }}</option>
                            @endforeach
                        </select>
                        @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="website">Website</label>
                        <input id="website" type="url" wire:model="website" class="field" placeholder="https://yourproperty.com">
                        @error('website') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="description">About the business</label>
                        <textarea id="description" wire:model="description" rows="4" class="field" placeholder="A short introduction shown to guests where relevant."></textarea>
                        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Contact & location</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="email">Business email</label>
                        <input id="email" type="email" wire:model="email" class="field">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="phone">Business phone</label>
                        <input id="phone" type="tel" wire:model="phone" class="field">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label" for="address">Street address</label>
                        <input id="address" type="text" wire:model="address" class="field">
                        @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="city">City</label>
                        <input id="city" type="text" wire:model="city" class="field">
                        @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="country">Country</label>
                        <input id="country" type="text" wire:model="country" class="field">
                        @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="section-title">Payment account</h2>
                        <p class="mt-1 text-xs text-zinc-500">Guests see these details when paying for a confirmed booking.</p>
                    </div>
                    <span class="badge-info">{{ $business->currency }}</span>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="bank_name">Bank name</label>
                        <input id="bank_name" type="text" wire:model="bank_name" class="field" placeholder="First National Bank">
                        @error('bank_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="bank_account_name">Account name</label>
                        <input id="bank_account_name" type="text" wire:model="bank_account_name" class="field">
                        @error('bank_account_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="bank_account_number">Account number</label>
                        <input id="bank_account_number" type="text" wire:model="bank_account_number" class="field" placeholder="6201 4455 8890">
                        @error('bank_account_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="currency">Currency</label>
                        <select id="currency" wire:model="currency" class="field">
                            @foreach (['USD', 'ZAR', 'KES', 'GBP', 'EUR', 'NGN', 'GHS', 'TZS'] as $code)
                                <option value="{{ $code }}">{{ $code }}</option>
                            @endforeach
                        </select>
                        @error('currency') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label" for="payment_instructions">Payment instructions</label>
                        <textarea id="payment_instructions" wire:model="payment_instructions" rows="3" class="field" placeholder="Use your booking reference when transferring. Upload proof of payment afterwards."></textarea>
                        @error('payment_instructions') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Business facilities</h2>
                <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($amenityOptions as $amenity)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-600 transition hover:border-brand-200">
                            <input type="checkbox" wire:model="amenities" value="{{ $amenity }}" class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                            {{ $amenity }}
                        </label>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Default check-in times</h2>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    <div>
                        <label class="field-label" for="check_in_time">Check-in</label>
                        <input id="check_in_time" type="time" wire:model="check_in_time" class="field">
                        @error('check_in_time') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="check_out_time">Check-out</label>
                        <input id="check_out_time" type="time" wire:model="check_out_time" class="field">
                        @error('check_out_time') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="mt-2 text-[11px] leading-relaxed text-zinc-500">Individual properties can override these times.</p>
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Subscription</h2>
                @if ($subscription)
                    <p class="mt-2 text-sm font-semibold text-ink-900">{{ $subscription->plan->name }}</p>
                    <p class="text-xs text-zinc-500">Active until {{ $subscription->ends_at?->format('d M Y') ?? 'cancelled' }}</p>
                @else
                    <p class="mt-2 text-xs text-zinc-500">No active plan. Management features are locked until payment is verified.</p>
                    <a href="{{ route('partner.subscription.index') }}" class="btn-primary btn-sm mt-3 w-full">Choose a plan</a>
                @endif
            </div>

            <div class="card p-5">
                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">Save business profile</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </aside>
    </form>
</div>
