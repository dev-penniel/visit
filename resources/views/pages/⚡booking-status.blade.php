<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\PaymentProof;
use App\Services\BookingService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.public')] #[Title('Booking status — BookStay')] class extends Component {
    use WithFileUploads;

    public Booking $booking;

    public $proof = null;

    public string $payment_reference = '';

    public string $amount_paid = '';

    public function mount(Booking $booking): void
    {
        Gate::authorize('view', $booking);

        $this->booking = $booking->load(['property.business', 'room', 'paymentProofs.reviewer', 'customer']);
        $this->amount_paid = (string) $booking->total;
    }

    public function uploadProof(BookingService $bookings): void
    {
        Gate::authorize('uploadProof', $this->booking);

        $this->validate([
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'payment_reference' => ['nullable', 'string', 'max:190'],
            'amount_paid' => ['required', 'numeric', 'min:1'],
        ]);

        $path = $this->proof->store('payment-proofs/'.$this->booking->business_id, 'local');

        $proof = PaymentProof::create([
            'booking_id' => $this->booking->id,
            'business_id' => $this->booking->business_id,
            'uploaded_by' => auth()->id(),
            'path' => $path,
            'original_name' => $this->proof->getClientOriginalName(),
            'mime_type' => $this->proof->getMimeType(),
            'size' => $this->proof->getSize(),
            'amount' => $this->amount_paid,
            'reference' => $this->payment_reference ?: null,
            'status' => \App\Enums\PaymentStatus::Pending,
        ]);

        $bookings->attachProof($this->booking, $proof);

        $this->proof = null;
        $this->payment_reference = '';
        $this->booking->refresh()->load(['paymentProofs', 'property.business', 'room']);

        \Flux\Flux::toast(variant: 'success', text: 'Proof of payment uploaded. The host will verify it shortly.');
    }

    public function cancel(BookingService $bookings): void
    {
        Gate::authorize('cancel', $this->booking);

        $bookings->cancel(
            $this->booking,
            auth()->user(),
            $this->booking->customer_id === auth()->id() ? 'Cancelled by guest.' : 'Cancelled by property.',
        );

        $this->booking->refresh()->load(['paymentProofs', 'property.business', 'room']);

        \Flux\Flux::toast(variant: 'success', text: 'Booking cancelled.');
    }

    public function statusMessage(): string
    {
        return match ($this->booking->status) {
            BookingStatus::PendingPayment => $this->booking->holdExpired()
                ? 'Your payment window has closed. This booking will be released shortly.'
                : 'Your room is held. Complete the bank transfer and upload proof of payment before the hold expires.',
            BookingStatus::AwaitingVerification => 'Proof of payment received. The property is verifying your payment.',
            BookingStatus::Confirmed => 'Your stay is confirmed. Present your booking reference on arrival.',
            BookingStatus::CheckedIn => 'You are checked in. Enjoy your stay!',
            BookingStatus::Completed => 'Thank you for staying with us.',
            BookingStatus::Rejected => 'Your proof of payment could not be verified. Please review the reason and upload a new proof.',
            BookingStatus::Cancelled => 'This booking has been cancelled. The room has been released.',
            BookingStatus::Expired => 'This booking expired because payment was not received in time.',
        };
    }
};
?>

@php
    $business = $this->booking->business;
    $bank = $business->bankDetails();
    $proofs = $this->booking->paymentProofs;
    $latest = $proofs->first();
@endphp

<div class="shell py-8">
    <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
        <div class="space-y-5">
            <div class="card overflow-hidden">
                <div class="relative bg-ink-900 p-6 text-white sm:p-8">
                    <div class="absolute inset-0 opacity-20">
                        <div class="absolute -right-20 -top-20 size-64 rounded-full bg-brand-500 blur-3xl"></div>
                        <div class="absolute -bottom-24 left-10 size-64 rounded-full bg-sand-500 blur-3xl"></div>
                    </div>
                    <div class="relative flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-widest text-brand-300">Booking reference</p>
                            <p class="mt-1 font-mono text-2xl font-bold tracking-wider">{{ $this->booking->reference }}</p>
                            <p class="mt-3 text-sm text-white/70">{{ $this->booking->property->name }} · {{ $this->booking->room->name }}</p>
                        </div>
                        <x-ui.status-badge :status="$this->booking->status" class="!bg-white/15 !text-white !ring-white/20" />
                    </div>
                </div>

                <div class="p-6">
                    <p class="text-sm leading-relaxed text-zinc-600">{{ $this->statusMessage() }}</p>

                    <div class="mt-5 grid gap-4 sm:grid-cols-3">
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <p class="stat-label">Check-in</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $this->booking->check_in->format('D, d M Y') }}</p>
                            <p class="text-[11px] text-zinc-500">from {{ $this->booking->property->check_in_time }}</p>
                        </div>
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <p class="stat-label">Check-out</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $this->booking->check_out->format('D, d M Y') }}</p>
                            <p class="text-[11px] text-zinc-500">before {{ $this->booking->property->check_out_time }}</p>
                        </div>
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <p class="stat-label">Guests</p>
                            <p class="mt-1 text-sm font-semibold text-ink-900">{{ $this->booking->adults }} adults{{ $this->booking->children ? ', '.$this->booking->children.' children' : '' }}</p>
                            <p class="text-[11px] text-zinc-500">{{ $this->booking->nightsLabel() }}</p>
                        </div>
                    </div>

                    @if ($this->booking->hold_expires_at && $this->booking->status === BookingStatus::PendingPayment)
                        <div class="mt-4 flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-xs font-medium text-amber-800">
                            <x-ui.icon name="clock" class="size-4" />
                            Your room is held until {{ $this->booking->hold_expires_at->format('D, d M Y H:i') }}.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card p-6">
                <h2 class="section-title">Booking timeline</h2>
                <ol class="mt-4 space-y-4">
                    <li class="flex gap-3">
                        <span class="timeline-dot"></span>
                        <div>
                            <p class="text-sm font-semibold text-ink-900">Booking submitted</p>
                            <p class="text-xs text-zinc-500">{{ $this->booking->created_at->format('d M Y, H:i') }} · {{ $this->booking->guest_name }}</p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="timeline-dot {{ $proofs->isEmpty() ? '!bg-zinc-300 !ring-zinc-100' : '' }}"></span>
                        <div>
                            <p class="text-sm font-semibold {{ $proofs->isEmpty() ? 'text-zinc-400' : 'text-ink-900' }}">Proof of payment</p>
                            <p class="text-xs text-zinc-500">
                                @if ($latest)
                                    Uploaded {{ $latest->created_at->format('d M Y, H:i') }} · <x-ui.status-badge :status="$latest->status" />
                                @else
                                    Not uploaded yet
                                @endif
                            </p>
                        </div>
                    </li>
                    <li class="flex gap-3">
                        <span class="timeline-dot {{ $this->booking->isConfirmed() ? '' : '!bg-zinc-300 !ring-zinc-100' }}"></span>
                        <div>
                            <p class="text-sm font-semibold {{ $this->booking->isConfirmed() ? 'text-ink-900' : 'text-zinc-400' }}">Stay confirmed</p>
                            <p class="text-xs text-zinc-500">{{ $this->booking->confirmed_at ? $this->booking->confirmed_at->format('d M Y, H:i') : 'Pending payment verification' }}</p>
                        </div>
                    </li>
                </ol>
            </div>

            @if ($proofs->isNotEmpty())
                <div class="card p-6">
                    <h2 class="section-title">Payment submissions</h2>
                    <div class="mt-3 divide-y divide-zinc-100">
                        @foreach ($proofs as $paymentProof)
                            <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-9 items-center justify-center rounded-lg bg-zinc-100 text-zinc-500">
                                        <x-ui.icon name="receipt" class="size-4" />
                                    </span>
                                    <div>
                                        <p class="text-xs font-semibold text-ink-900">{{ money($paymentProof->amount, $business) }} · {{ $paymentProof->reference ?: 'No bank reference' }}</p>
                                        <p class="text-[11px] text-zinc-500">{{ $paymentProof->created_at->format('d M Y H:i') }}{{ $paymentProof->reviewer ? ' · reviewed by '.$paymentProof->reviewer->name : '' }}</p>
                                        @if ($paymentProof->rejection_reason)
                                            <p class="mt-0.5 text-[11px] text-red-600">Reason: {{ $paymentProof->rejection_reason }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-ui.status-badge :status="$paymentProof->status" />
                                    <a href="{{ $paymentProof->downloadUrl() }}" data-no-spa class="btn-ghost btn-sm">
                                        <x-ui.icon name="download" class="size-3.5" /> View
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if (auth()->id() === $this->booking->customer_id && $this->booking->canUploadProof())
                <form wire:submit="uploadProof" class="card p-6">
                    <h2 class="section-title">Upload proof of payment</h2>
                    <p class="mt-1 text-xs text-zinc-500">Accepted: JPG, PNG, WEBP or PDF up to 4 MB. Your document is stored privately.</p>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="field-label" for="payment_reference">Bank reference used</label>
                            <input id="payment_reference" type="text" wire:model="payment_reference" class="field" placeholder="e.g. {{ $this->booking->reference }}">
                            @error('payment_reference') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="field-label" for="amount_paid">Amount paid</label>
                            <input id="amount_paid" type="number" step="0.01" wire:model="amount_paid" class="field">
                            @error('amount_paid') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border-2 border-dashed border-zinc-300 p-5 text-center">
                        <input id="proof" type="file" wire:model="proof" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mx-auto block text-xs text-zinc-500">
                        <p class="mt-2 text-[11px] text-zinc-400" wire:loading wire:target="proof">Uploading…</p>
                        @if ($proof && ! $errors->has('proof'))
                            <p class="mt-2 text-[11px] font-medium text-brand-700">{{ is_string($proof) ? $proof : $proof->getClientOriginalName() }}</p>
                        @endif
                        @error('proof') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="mt-4 flex items-center justify-end">
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                            <x-ui.icon name="upload" class="size-4" />
                            Submit proof of payment
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
            <div class="card overflow-hidden">
                <div class="p-5">
                    <h2 class="text-sm font-semibold text-ink-900">Amount payable</h2>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-ink-900">{{ money($this->booking->total, $business) }}</p>
                    <p class="text-xs text-zinc-500">{{ $this->booking->nightsLabel() }} · {{ money($this->booking->nightly_rate, $business) }} average per night</p>

                    <dl class="mt-4 space-y-2 border-t border-zinc-100 pt-4 text-xs text-zinc-600">
                        <div class="flex justify-between"><dt>Room subtotal</dt><dd>{{ money($this->booking->subtotal, $business) }}</dd></div>
                        <div class="flex justify-between"><dt>Taxes & fees</dt><dd>Included</dd></div>
                        <div class="flex justify-between font-semibold text-ink-900"><dt>Total</dt><dd>{{ money($this->booking->total, $business) }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="card p-5">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-ink-900"><x-ui.icon name="credit-card" class="size-4 text-brand-600" /> Bank transfer details</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Bank</dt><dd class="text-right font-medium text-ink-900">{{ $bank['bank_name'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Account name</dt><dd class="text-right font-medium text-ink-900">{{ $bank['account_name'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Account number</dt><dd class="text-right font-mono font-medium text-ink-900">{{ $bank['account_number'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-zinc-500">Reference</dt><dd class="text-right font-mono font-semibold text-brand-700">{{ $this->booking->reference }}</dd></div>
                </dl>
                <p class="mt-3 rounded-xl bg-sand-50 p-3 text-[11px] leading-relaxed text-sand-800">{{ $bank['instructions'] }}</p>
            </div>

            <div class="card space-y-2 p-5">
                <h2 class="text-sm font-semibold text-ink-900">Need help?</h2>
                <p class="text-xs text-zinc-500">Contact {{ $business->name }} directly about your stay.</p>
                @if ($business->phone)
                    <p class="text-xs font-medium text-ink-900">{{ $business->phone }}</p>
                @endif
                @if ($business->email)
                    <p class="text-xs font-medium text-ink-900">{{ $business->email }}</p>
                @endif
            </div>

            <div class="space-y-2">
                @if ($this->booking->isConfirmed())
                    <a href="{{ $this->booking->confirmationUrl() }}" target="_blank" class="btn-primary w-full">
                        <x-ui.icon name="download" class="size-4" /> Download confirmation
                    </a>
                @endif

                @if ($this->booking->canBeCancelled())
                    <button type="button" onclick="if (! confirm('Cancel this booking? The room will be released.')) return;" wire:click="cancel" wire:loading.attr="disabled" class="btn-ghost w-full text-red-600 hover:border-red-200 hover:bg-red-50">
                        Cancel booking
                    </button>
                @endif

                <a href="{{ route('account.bookings.index') }}" class="btn-ghost w-full">All my bookings</a>
            </div>
        </aside>
    </div>
</div>
