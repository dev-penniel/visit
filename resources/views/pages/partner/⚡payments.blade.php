<?php

use App\Enums\PaymentStatus;
use App\Models\PaymentProof;
use App\Services\PaymentVerificationService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Payments — BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'pending';

    public ?int $rejectingProofId = null;

    public string $rejection_reason = '';

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function proofs()
    {
        return PaymentProof::query()
            ->where('business_id', $this->business()->id)
            ->with(['booking.property', 'booking.room', 'uploader', 'reviewer'])
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->latest()
            ->paginate(10);
    }

    public function counts(): array
    {
        $base = PaymentProof::query()->where('business_id', $this->business()->id);

        return [
            'pending' => (clone $base)->where('status', PaymentStatus::Pending)->count(),
            'approved' => (clone $base)->where('status', PaymentStatus::Approved)->count(),
            'rejected' => (clone $base)->where('status', PaymentStatus::Rejected)->count(),
            'all' => (clone $base)->count(),
        ];
    }

    public function approve(int $proofId, PaymentVerificationService $payments): void
    {
        $proof = PaymentProof::query()->where('business_id', $this->business()->id)->findOrFail($proofId);
        Gate::authorize('verify', $proof);

        $payments->approveBookingPayment($proof, auth()->user());

        \Flux\Flux::toast(variant: 'success', text: 'Payment approved and booking confirmed.');
    }

    public function startReject(int $proofId): void
    {
        $this->rejectingProofId = $proofId;
        $this->rejection_reason = '';
    }

    public function reject(PaymentVerificationService $payments): void
    {
        $this->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);

        $proof = PaymentProof::query()->where('business_id', $this->business()->id)->findOrFail($this->rejectingProofId);
        Gate::authorize('verify', $proof);

        $payments->rejectBookingPayment($proof, auth()->user(), $this->rejection_reason);

        $this->rejectingProofId = null;
        $this->rejection_reason = '';
        \Flux\Flux::toast(variant: 'success', text: 'Payment rejected and guest notified.');
    }
};
?>

@php
    $business = $this->business();
    $counts = $this->counts();
    $proofs = $this->proofs();
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Payment verification" subtitle="Review proof-of-payment documents submitted by guests." />

    <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
        @foreach (['pending' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
            <button type="button" wire:click="setStatus('{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                {{ $label }} <span class="ml-1 rounded bg-zinc-100 px-1 text-[10px]">{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    @if ($proofs->isEmpty())
        <x-ui.empty title="Nothing to review" description="New proof-of-payment submissions will appear here for verification." icon="receipt" />
    @else
        <div class="space-y-3">
            @foreach ($proofs as $proof)
                <article class="card p-4">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-700">
                            <x-ui.icon name="receipt" class="size-5" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-ink-900">{{ $proof->booking->guest_name }}</p>
                                <x-ui.status-badge :status="$proof->status" />
                            </div>
                            <p class="mt-0.5 text-xs text-zinc-500">
                                {{ $proof->booking->property->name }} · {{ $proof->booking->room->name }} ·
                                {{ $proof->booking->reference }}
                            </p>
                            <p class="text-[11px] text-zinc-400">
                                {{ money($proof->amount ?? 0, $business) }} paid · {{ $proof->original_name }} ·
                                uploaded {{ $proof->created_at->format('d M Y H:i') }}
                            </p>
                            @if ($proof->rejection_reason)
                                <p class="mt-1 text-[11px] text-red-600">Rejected: {{ $proof->rejection_reason }}</p>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-wrap items-center gap-2">
                            <a href="{{ $proof->downloadUrl() }}" data-no-spa class="btn-ghost btn-sm"><x-ui.icon name="download" class="size-3.5" /> Document</a>
                            <a href="{{ route('partner.bookings.show', $proof->booking) }}" class="btn-ghost btn-sm">Booking</a>
                            @if ($proof->status === PaymentStatus::Pending)
                                <button type="button" wire:click="approve({{ $proof->id }})" class="btn-primary btn-sm">Approve</button>
                                <button type="button" wire:click="startReject({{ $proof->id }})" class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">Reject</button>
                            @endif
                        </div>
                    </div>

                    @if ($rejectingProofId === $proof->id)
                        <form wire:submit="reject" class="mt-3 rounded-xl bg-red-50 p-3">
                            <label class="field-label text-red-700" for="rejection_reason">Reason for rejection</label>
                            <textarea id="rejection_reason" wire:model="rejection_reason" rows="2" class="field" placeholder="Explain what the guest needs to correct."></textarea>
                            @error('rejection_reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            <div class="mt-2 flex justify-end gap-2">
                                <button type="button" wire:click="$set('rejectingProofId', null)" class="btn-ghost btn-sm">Cancel</button>
                                <button type="submit" class="btn-danger btn-sm">Reject payment</button>
                            </div>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>

        {{ $proofs->links('partials.pagination') }}
    @endif
</div>
