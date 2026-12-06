<?php

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\PaymentVerificationService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Booking details — BookStay')] class extends Component {
    public Booking $booking;

    public ?int $rejectingProofId = null;

    public string $rejection_reason = '';

    public bool $showCancelForm = false;

    public string $cancellation_reason = '';

    public function mount(Booking $booking): void
    {
        Gate::authorize('update', $booking);

        $this->booking = $booking->load(['property.business', 'room', 'customer', 'paymentProofs.reviewer', 'paymentProofs.uploader']);
    }

    public function approveProof(int $proofId, PaymentVerificationService $payments): void
    {
        $proof = $this->booking->paymentProofs()->findOrFail($proofId);
        Gate::authorize('verify', $proof);

        $payments->approveBookingPayment($proof, auth()->user());

        $this->refreshBooking();
        \Flux\Flux::toast(variant: 'success', text: 'Payment verified. Booking confirmed and the guest has been notified.');
    }

    public function startReject(int $proofId): void
    {
        $this->rejectingProofId = $proofId;
        $this->rejection_reason = '';
    }

    public function rejectProof(PaymentVerificationService $payments): void
    {
        $this->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);

        $proof = $this->booking->paymentProofs()->findOrFail($this->rejectingProofId);
        Gate::authorize('verify', $proof);

        $payments->rejectBookingPayment($proof, auth()->user(), $this->rejection_reason);

        $this->rejectingProofId = null;
        $this->rejection_reason = '';
        $this->refreshBooking();
        \Flux\Flux::toast(variant: 'success', text: 'Payment rejected. The guest has been notified.');
    }

    public function checkIn(): void
    {
        Gate::authorize('update', $this->booking);

        abort_unless($this->booking->status === BookingStatus::Confirmed, 403);

        $this->booking->update(['status' => BookingStatus::CheckedIn]);
        $this->refreshBooking();
        \Flux\Flux::toast(variant: 'success', text: 'Guest checked in.');
    }

    public function complete(): void
    {
        Gate::authorize('update', $this->booking);

        abort_unless($this->booking->status === BookingStatus::CheckedIn, 403);

        $this->booking->update(['status' => BookingStatus::Completed]);
        $this->refreshBooking();
        \Flux\Flux::toast(variant: 'success', text: 'Stay marked as completed.');
    }

    public function cancel(BookingService $bookings): void
    {
        Gate::authorize('cancel', $this->booking);

        $this->validate(['cancellation_reason' => ['required', 'string', 'min:5', 'max:500']]);

        $bookings->cancel($this->booking, auth()->user(), $this->cancellation_reason);

        $this->showCancelForm = false;
        $this->cancellation_reason = '';
        $this->refreshBooking();
        \Flux\Flux::toast(variant: 'success', text: 'Booking cancelled and inventory released.');
    }

    private function refreshBooking(): void
    {
        $this->booking->refresh()->load(['property.business', 'room', 'customer', 'paymentProofs.reviewer', 'paymentProofs.uploader']);
    }
};
?>

@php
    $business = $this->booking->business;
    $pendingProof = $this->booking->paymentProofs->firstWhere('status', PaymentStatus::Pending);
@endphp

<div class="space-y-5">
    <x-ui.page-header :title="'Booking '.$this->booking->reference" :subtitle="$this->booking->property->name.' · '.$this->booking->room->name">
        <a href="{{ route('partner.bookings.index') }}" class="btn-ghost"><x-ui.icon name="arrow-left" class="size-4" /> All bookings</a>
        @if ($this->booking->status === BookingStatus::Confirmed)
            <button type="button" wire:click="checkIn" class="btn-primary"><x-ui.icon name="check-circle" class="size-4" /> Check in guest</button>
        @elseif ($this->booking->status === BookingStatus::CheckedIn)
            <button type="button" wire:click="complete" class="btn-primary"><x-ui.icon name="check" class="size-4" /> Complete stay</button>
        @endif
    </x-ui.page-header>

    <div class="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div class="space-y-5">
            <div class="card p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.status-badge :status="$this->booking->status" />
                            <span class="text-xs text-zinc-400">Created {{ $this->booking->created_at->format('d M Y, H:i') }}</span>
                        </div>
                        <h2 class="mt-2 text-xl font-semibold text-ink-900">{{ $this->booking->guest_name }}</h2>
                        <p class="text-sm text-zinc-500">{{ $this->booking->guest_email }} · {{ $this->booking->guest_phone }}</p>
                    </div>
                    <div class="text-right">
                        <p class="stat-label">Total</p>
                        <p class="text-2xl font-bold text-ink-900">{{ money($this->booking->total, $business) }}</p>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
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
                        <p class="mt-1 text-sm font-semibold text-ink-900">{{ $this->booking->adults }} adults{{ $this->booking->children ? ' + '.$this->booking->children.' children' : '' }}</p>
                        <p class="text-[11px] text-zinc-500">{{ $this->booking->nightsLabel() }}</p>
                    </div>
                </div>

                @if ($this->booking->special_requests)
                    <div class="mt-4 rounded-xl border border-sand-200 bg-sand-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-sand-700">Special requests</p>
                        <p class="mt-1 text-xs leading-relaxed text-sand-800">{{ $this->booking->special_requests }}</p>
                    </div>
                @endif
            </div>

            <div class="card p-6">
                <div class="flex items-center justify-between">
                    <h2 class="section-title">Proofs of payment</h2>
                    <span class="badge-warning">{{ $this->booking->paymentProofs->where('status', PaymentStatus::Pending)->count() }} pending</span>
                </div>

                @if ($this->booking->paymentProofs->isEmpty())
                    <p class="mt-3 text-xs text-zinc-500">The guest has not uploaded a proof of payment yet.</p>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($this->booking->paymentProofs as $proof)
                            <div class="rounded-xl border border-zinc-200 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <span class="flex size-10 items-center justify-center rounded-xl bg-zinc-100 text-zinc-500">
                                            <x-ui.icon name="receipt" class="size-5" />
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-ink-900">{{ money($proof->amount ?? 0, $business) }} <span class="text-xs font-normal text-zinc-400">paid</span></p>
                                            <p class="text-[11px] text-zinc-500">
                                                Ref: {{ $proof->reference ?: '—' }} · Uploaded {{ $proof->created_at->format('d M Y H:i') }} by {{ $proof->uploader?->name ?? 'guest' }}
                                            </p>
                                            <p class="text-[11px] text-zinc-400">{{ $proof->original_name }} · {{ $proof->size ? number_format($proof->size / 1024).' KB' : '' }}</p>
                                            @if ($proof->rejection_reason)
                                                <p class="mt-1 text-[11px] font-medium text-red-600">Rejected: {{ $proof->rejection_reason }}</p>
                                            @endif
                                            @if ($proof->status === PaymentStatus::Approved)
                                                <p class="mt-1 text-[11px] text-emerald-700">Approved by {{ $proof->reviewer?->name }} on {{ $proof->reviewed_at?->format('d M Y H:i') }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <x-ui.status-badge :status="$proof->status" />
                                </div>

                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ $proof->downloadUrl() }}" data-no-spa class="btn-ghost btn-sm">
                                        <x-ui.icon name="download" class="size-3.5" /> View document
                                    </a>

                                    @if ($proof->status === PaymentStatus::Pending)
                                        <button type="button" wire:click="approveProof({{ $proof->id }})" class="btn-primary btn-sm">
                                            <x-ui.icon name="check" class="size-3.5" /> Approve payment
                                        </button>
                                        <button type="button" wire:click="startReject({{ $proof->id }})" class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">
                                            Reject
                                        </button>
                                    @endif
                                </div>

                                @if ($rejectingProofId === $proof->id)
                                    <form wire:submit="rejectProof" class="mt-3 rounded-xl bg-red-50 p-3">
                                        <label class="field-label text-red-700" for="rejection_reason">Reason for rejection</label>
                                        <textarea id="rejection_reason" wire:model="rejection_reason" rows="2" class="field" placeholder="The amount paid does not match the booking total."></textarea>
                                        @error('rejection_reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                        <div class="mt-2 flex justify-end gap-2">
                                            <button type="button" wire:click="$set('rejectingProofId', null)" class="btn-ghost btn-sm">Cancel</button>
                                            <button type="submit" class="btn-danger btn-sm">Reject payment</button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($this->booking->canBeCancelled())
                <div class="card p-6">
                    <h2 class="section-title">Cancel booking</h2>
                    <p class="mt-1 text-xs text-zinc-500">Cancelling releases the room inventory immediately. The guest is notified.</p>

                    @if (! $showCancelForm)
                        <button type="button" wire:click="$set('showCancelForm', true)" class="btn-ghost mt-3 text-red-600 hover:border-red-200 hover:bg-red-50">Cancel this booking</button>
                    @else
                        <form wire:submit="cancel" class="mt-3 rounded-xl bg-red-50 p-3">
                            <label class="field-label text-red-700" for="cancellation_reason">Reason</label>
                            <textarea id="cancellation_reason" wire:model="cancellation_reason" rows="2" class="field"></textarea>
                            @error('cancellation_reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            <div class="mt-2 flex justify-end gap-2">
                                <button type="button" wire:click="$set('showCancelForm', false)" class="btn-ghost btn-sm">Keep booking</button>
                                <button type="submit" class="btn-danger btn-sm">Cancel booking</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Payment summary</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-zinc-500">Nightly average</dt><dd>{{ money($this->booking->nightly_rate, $business) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">{{ $this->booking->nights }} nights</dt><dd>{{ money($this->booking->subtotal, $business) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-zinc-500">Taxes & fees</dt><dd>Included</dd></div>
                    <div class="flex justify-between border-t border-zinc-100 pt-2 text-sm font-semibold text-ink-900"><dt>Total</dt><dd>{{ money($this->booking->total, $business) }}</dd></div>
                </dl>

                @if ($pendingProof)
                    <div class="mt-3 rounded-xl bg-amber-50 p-3 text-[11px] leading-relaxed text-amber-800">
                        A proof of payment is waiting for verification. Review the document before approving.
                    </div>
                @endif
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Booking timeline</h2>
                <ol class="mt-3 space-y-3 text-xs">
                    <li class="flex gap-2.5"><span class="timeline-dot"></span><div><p class="font-semibold text-ink-900">Created</p><p class="text-zinc-500">{{ $this->booking->created_at->format('d M Y H:i') }}</p></div></li>
                    @if ($this->booking->confirmed_at)
                        <li class="flex gap-2.5"><span class="timeline-dot"></span><div><p class="font-semibold text-ink-900">Confirmed</p><p class="text-zinc-500">{{ $this->booking->confirmed_at->format('d M Y H:i') }}</p></div></li>
                    @endif
                    @if ($this->booking->cancelled_at)
                        <li class="flex gap-2.5"><span class="timeline-dot !bg-red-500 !ring-red-50"></span><div><p class="font-semibold text-ink-900">Cancelled</p><p class="text-zinc-500">{{ $this->booking->cancelled_at->format('d M Y H:i') }}</p></div></li>
                    @endif
                    @if ($this->booking->hold_expires_at)
                        <li class="flex gap-2.5"><span class="timeline-dot !bg-amber-500 !ring-amber-50"></span><div><p class="font-semibold text-ink-900">Hold expires</p><p class="text-zinc-500">{{ $this->booking->hold_expires_at->format('d M Y H:i') }}</p></div></li>
                    @endif
                </ol>
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Guest account</h2>
                @if ($this->booking->customer)
                    <p class="mt-2 text-xs font-medium text-ink-900">{{ $this->booking->customer->name }}</p>
                    <p class="text-xs text-zinc-500">{{ $this->booking->customer->email }}</p>
                    <p class="mt-1 text-[11px] text-zinc-400">{{ $this->booking->customer->bookings()->count() }} bookings with BookStay</p>
                @else
                    <p class="mt-2 text-xs text-zinc-500">Guest booking without an account.</p>
                @endif
            </div>
        </aside>
    </div>
</div>
