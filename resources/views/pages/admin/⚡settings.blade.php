<?php

use App\Models\ActivityLog;
use App\Models\PlatformSetting;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Platform settings - BookStay')] class extends Component {
    public string $currency = 'USD';

    public string $bank_name = '';

    public string $bank_account_name = '';

    public string $bank_account_number = '';

    public string $payment_instructions = '';

    public string $support_email = '';

    public string $support_phone = '';

    public function mount(): void
    {
        $this->currency = PlatformSetting::get('currency', 'USD') ?: 'USD';
        $this->bank_name = PlatformSetting::get('bank_name', 'First National Bank') ?? '';
        $this->bank_account_name = PlatformSetting::get('bank_account_name', 'BookStay Escrow') ?? '';
        $this->bank_account_number = PlatformSetting::get('bank_account_number', '6201 4455 8890') ?? '';
        $this->payment_instructions = PlatformSetting::get(
            'payment_instructions',
            'Use your booking reference as the payment reference. Upload proof of payment after transferring.',
        ) ?? '';
        $this->support_email = PlatformSetting::get('support_email', config('mail.from.address', '')) ?? '';
        $this->support_phone = PlatformSetting::get('support_phone', '') ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'currency' => ['required', 'in:USD,ZAR,KES,GBP,EUR,NGN,GHS,TZS'],
            'bank_name' => ['required', 'string', 'max:120'],
            'bank_account_name' => ['required', 'string', 'max:160'],
            'bank_account_number' => ['required', 'string', 'max:60'],
            'payment_instructions' => ['required', 'string', 'max:2000'],
            'support_email' => ['nullable', 'email', 'max:190'],
            'support_phone' => ['nullable', 'string', 'max:40'],
        ]);

        foreach ($validated as $key => $value) {
            PlatformSetting::set($key, $value);
        }

        ActivityLog::record('settings.updated', 'Platform settings updated by '.auth()->user()->name);

        \Flux\Flux::toast(variant: 'success', text: 'Platform settings saved.');
    }
};
?>

@php
    $policy = [
        ['label' => 'Booking hold', 'value' => config('booking.hold_minutes').' minutes'],
        ['label' => 'Proof review window', 'value' => config('booking.proof_review_hours').' hours'],
        ['label' => 'Minimum stay', 'value' => config('booking.min_nights').' night(s)'],
        ['label' => 'Maximum stay', 'value' => config('booking.max_nights').' nights'],
        ['label' => 'Booking window', 'value' => config('booking.max_advance_days').' days ahead'],
    ];
@endphp

<div class="mx-auto max-w-5xl space-y-5">
    <x-ui.page-header title="Platform settings" subtitle="Payment details guests see and the defaults used across every business." />

    <form wire:submit="save" class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <div class="space-y-5">
            <section class="card p-6">
                <h2 class="section-title">Payment account</h2>
                <p class="mt-1 text-xs text-zinc-500">
                    Businesses without their own bank details fall back to this account. Guests see it on the booking status page.
                </p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="bank_name">Bank name</label>
                        <input id="bank_name" type="text" wire:model="bank_name" required class="field">
                        @error('bank_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="bank_account_name">Account name</label>
                        <input id="bank_account_name" type="text" wire:model="bank_account_name" required class="field">
                        @error('bank_account_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="bank_account_number">Account number</label>
                        <input id="bank_account_number" type="text" wire:model="bank_account_number" required class="field font-mono">
                        @error('bank_account_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="currency">Default currency</label>
                        <select id="currency" wire:model="currency" class="field">
                            @foreach (['USD', 'ZAR', 'KES', 'GBP', 'EUR', 'NGN', 'GHS', 'TZS'] as $code)
                                <option value="{{ $code }}">{{ $code }}</option>
                            @endforeach
                        </select>
                        @error('currency') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="payment_instructions">Payment instructions</label>
                        <textarea id="payment_instructions" wire:model="payment_instructions" rows="4" required class="field"></textarea>
                        @error('payment_instructions') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Support contact</h2>
                <p class="mt-1 text-xs text-zinc-500">Shown to partners and guests who need help with a booking.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="support_email">Support email</label>
                        <input id="support_email" type="email" wire:model="support_email" class="field" placeholder="support@bookstay.test">
                        @error('support_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="support_phone">Support phone</label>
                        <input id="support_phone" type="text" wire:model="support_phone" class="field" placeholder="+27 21 000 0000">
                        @error('support_phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Booking policy</h2>
                <p class="mt-1 text-xs text-zinc-500">
                    These values come from <span class="font-mono text-[11px]">config/booking.php</span> and can be overridden with environment variables.
                </p>

                <dl class="mt-4 grid gap-2 sm:grid-cols-2">
                    @foreach ($policy as $row)
                        <div class="flex items-center justify-between rounded-xl bg-zinc-50 px-3 py-2 text-xs">
                            <dt class="text-zinc-500">{{ $row['label'] }}</dt>
                            <dd class="font-semibold text-ink-900">{{ $row['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Current environment</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Environment</dt><dd class="font-semibold text-ink-900">{{ app()->environment() }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Timezone</dt><dd class="font-semibold text-ink-900">{{ config('app.timezone') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Mailer</dt><dd class="font-semibold text-ink-900">{{ config('mail.default') }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Queue</dt><dd class="font-semibold text-ink-900">{{ config('queue.default') }}</dd></div>
                </dl>
            </div>

            <div class="card p-5">
                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">Save settings</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <p class="mt-2 text-[11px] leading-relaxed text-zinc-500">
                    Changes to payment details take effect immediately for every business without its own account.
                </p>
            </div>
        </aside>
    </form>
</div>
