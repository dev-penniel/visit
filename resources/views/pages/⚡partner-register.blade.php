<?php

use App\Enums\BusinessStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Business;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\BusinessRegistered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.public')] #[Title('Become a BookStay partner')] class extends Component {
    public string $business_name = '';

    public string $type = 'guesthouse';

    public string $contact_name = '';

    public string $email = '';

    public string $phone = '';

    public string $city = '';

    public string $country = '';

    public string $description = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register()
    {
        $validated = $this->validate([
            'business_name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:hotel,guesthouse,lodge,bed_and_breakfast,resort,apartment'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $business = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['contact_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => UserRole::BusinessAdmin,
                'email_verified_at' => now(),
            ]);

            $business = Business::create([
                'owner_id' => $user->id,
                'name' => $validated['business_name'],
                'slug' => Business::query()->where('name', $validated['business_name'])->exists()
                    ? Str::slug($validated['business_name']).'-'.Str::lower(Str::random(4))
                    : Str::slug($validated['business_name']),
                'type' => $validated['type'],
                'description' => $validated['description'] ?? null,
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'city' => $validated['city'],
                'country' => $validated['country'],
                'status' => BusinessStatus::Pending,
                'check_in_time' => '14:00',
                'check_out_time' => '10:00',
            ]);

            $business->users()->attach($user->id, ['role' => 'owner']);

            $plan = SubscriptionPlan::query()->where('slug', 'starter')->first();

            if ($plan) {
                Subscription::create([
                    'business_id' => $business->id,
                    'subscription_plan_id' => $plan->id,
                    'billing_cycle' => 'monthly',
                    'status' => SubscriptionStatus::Pending,
                    'amount' => $plan->monthly_price,
                ]);
            }

            return $business;
        });

        $platformAdmins = User::query()->where('role', UserRole::PlatformAdmin)->get();
        Notification::send($platformAdmins, new BusinessRegistered($business));

        Auth::login($business->owner);

        session(['current_business_id' => $business->id]);

        return $this->redirect(route('partner.pending'), navigate: true);
    }
};
?>

<div class="relative overflow-hidden">
    <div class="absolute inset-0 -z-10 bg-gradient-to-br from-brand-950 via-brand-900 to-ink-900"></div>

    <div class="shell grid gap-10 py-12 lg:grid-cols-[1fr_460px] lg:py-16">
        <div class="text-white">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider backdrop-blur">
                <x-ui.icon name="sparkles" class="size-3.5" /> Partner programme
            </span>
            <h1 class="mt-5 max-w-lg font-serif text-4xl leading-tight sm:text-5xl">Turn your property into a direct-booking business.</h1>
            <p class="mt-4 max-w-lg text-sm leading-relaxed text-white/75">
                Join BookStay to publish your rooms, manage availability and verify proof-of-payment bookings from one workspace. No booking commissions on the Starter plan.
            </p>

            <div class="mt-8 grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['icon' => 'building', 'title' => 'Multi-property', 'text' => 'Add every hotel, lodge or guesthouse you manage.'],
                    ['icon' => 'calendar', 'title' => 'Live calendar', 'text' => 'Month, week and day views with no double bookings.'],
                    ['icon' => 'receipt', 'title' => 'POP verification', 'text' => 'Review bank transfer proofs with a full audit trail.'],
                    ['icon' => 'chart', 'title' => 'Revenue reports', 'text' => 'Occupancy, bookings and monthly performance.'],
                ] as $feature)
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur">
                        <span class="flex size-9 items-center justify-center rounded-xl bg-brand-500/20 text-brand-200">
                            <x-ui.icon :name="$feature['icon']" class="size-5" />
                        </span>
                        <p class="mt-3 text-sm font-semibold">{{ $feature['title'] }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-white/60">{{ $feature['text'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-8 flex items-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-4">
                <div class="flex -space-x-2">
                    <span class="flex size-8 items-center justify-center rounded-full bg-brand-500 text-[10px] font-bold ring-2 ring-brand-900">AS</span>
                    <span class="flex size-8 items-center justify-center rounded-full bg-sand-500 text-[10px] font-bold ring-2 ring-brand-900">AC</span>
                    <span class="flex size-8 items-center justify-center rounded-full bg-sky-500 text-[10px] font-bold ring-2 ring-brand-900">UG</span>
                </div>
                <p class="text-xs leading-relaxed text-white/70">Trusted by independent hosts across Cape Town, Nairobi, Zanzibar and beyond.</p>
            </div>
        </div>

        <div class="card p-6 sm:p-7">
            <h2 class="text-xl font-semibold tracking-tight text-ink-900">Create your partner account</h2>
            <p class="mt-1 text-xs text-zinc-500">Applications are reviewed by our platform team, usually within one business day.</p>

            <form wire:submit="register" class="mt-5 space-y-3.5">
                <div class="grid gap-3.5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="field-label" for="business_name">Business name</label>
                        <input id="business_name" type="text" wire:model="business_name" required class="field" placeholder="Azure Sands Resort">
                        @error('business_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="type">Accommodation type</label>
                        <select id="type" wire:model="type" class="field">
                            @foreach (\App\Enums\PropertyType::cases() as $propertyType)
                                <option value="{{ $propertyType->value }}">{{ $propertyType->label() }}</option>
                            @endforeach
                        </select>
                        @error('type') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="city">City</label>
                        <input id="city" type="text" wire:model="city" required class="field" placeholder="Cape Town">
                        @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="country">Country</label>
                        <input id="country" type="text" wire:model="country" required class="field" placeholder="South Africa">
                        @error('country') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="phone">Business phone</label>
                        <input id="phone" type="tel" wire:model="phone" required class="field" placeholder="+27 21 000 0000">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="contact_name">Your full name</label>
                        <input id="contact_name" type="text" wire:model="contact_name" required class="field" placeholder="Zara Okafor">
                        @error('contact_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="email">Work email</label>
                        <input id="email" type="email" wire:model="email" required class="field" placeholder="you@property.com">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="password">Password</label>
                        <input id="password" type="password" wire:model="password" required class="field">
                        @error('password') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="password_confirmation">Confirm password</label>
                        <input id="password_confirmation" type="password" wire:model="password_confirmation" required class="field">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="description">Tell us about your property <span class="normal-case text-zinc-400">(optional)</span></label>
                        <textarea id="description" wire:model="description" rows="3" class="field" placeholder="Rooms, setting, what makes guests love staying with you..."></textarea>
                        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="register">Submit application</span>
                    <span wire:loading wire:target="register">Submitting…</span>
                    <x-ui.icon name="arrow-right" class="size-4" />
                </button>

                <p class="text-center text-[11px] text-zinc-500">
                    @if (\App\Models\PlatformSetting::isLaunched())
                        Already have an account?
                        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Sign in</a>
                    @else
                        Want launch updates instead?
                        <a href="{{ route('home') }}" class="font-semibold text-brand-700 hover:underline">Join the list</a>
                    @endif
                </p>
            </form>
        </div>
    </div>
</div>
