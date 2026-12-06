<?php

use App\Enums\BusinessStatus;
use App\Models\ActivityLog;
use App\Models\Business;
use App\Notifications\BusinessStatusChanged;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Businesses — BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $status = 'all';

    public string $search = '';

    public ?int $rejectingBusinessId = null;

    public string $rejection_reason = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->resetPage();
    }

    public function counts(): array
    {
        return [
            'all' => Business::query()->count(),
            'pending' => Business::query()->where('status', BusinessStatus::Pending)->count(),
            'approved' => Business::query()->where('status', BusinessStatus::Approved)->count(),
            'suspended' => Business::query()->where('status', BusinessStatus::Suspended)->count(),
            'rejected' => Business::query()->where('status', BusinessStatus::Rejected)->count(),
        ];
    }

    public function businesses()
    {
        return Business::query()
            ->with('owner')
            ->withCount(['properties', 'rooms', 'bookings', 'users'])
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('city', 'like', $term)
                    ->orWhereHas('owner', fn ($owner) => $owner->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->latest()
            ->paginate(12);
    }

    public function approve(int $businessId): void
    {
        $business = Business::query()->findOrFail($businessId);
        Gate::authorize('approve', $business);

        $business->update([
            'status' => BusinessStatus::Approved,
            'approved_at' => now(),
            'approved_by' => auth()->id(),
            'rejection_reason' => null,
        ]);

        Notification::send($business->users, new BusinessStatusChanged($business, BusinessStatus::Approved));

        ActivityLog::record('business.approved', 'Business '.$business->name.' approved', $business, [], $business);

        \Flux\Flux::toast(variant: 'success', text: $business->name.' is now approved.');
    }

    public function startReject(int $businessId): void
    {
        $this->rejectingBusinessId = $businessId;
        $this->rejection_reason = '';
    }

    public function reject(): void
    {
        $this->validate(['rejection_reason' => ['required', 'string', 'min:5', 'max:500']]);

        $business = Business::query()->findOrFail($this->rejectingBusinessId);
        Gate::authorize('reject', $business);

        $business->update([
            'status' => BusinessStatus::Rejected,
            'rejection_reason' => $this->rejection_reason,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        Notification::send($business->users, new BusinessStatusChanged($business, BusinessStatus::Rejected));

        ActivityLog::record('business.rejected', 'Business '.$business->name.' rejected', $business, [
            'reason' => $this->rejection_reason,
        ], $business);

        $this->rejectingBusinessId = null;
        $this->rejection_reason = '';

        \Flux\Flux::toast(variant: 'success', text: $business->name.' has been rejected.');
    }

    public function suspend(int $businessId): void
    {
        $business = Business::query()->findOrFail($businessId);
        Gate::authorize('suspend', $business);

        $business->update(['status' => BusinessStatus::Suspended]);

        Notification::send($business->users, new BusinessStatusChanged($business, BusinessStatus::Suspended));

        ActivityLog::record('business.suspended', 'Business '.$business->name.' suspended', $business, [], $business);

        \Flux\Flux::toast(variant: 'success', text: $business->name.' has been suspended.');
    }

    public function reactivate(int $businessId): void
    {
        $business = Business::query()->findOrFail($businessId);
        Gate::authorize('reactivate', $business);

        $business->update([
            'status' => BusinessStatus::Approved,
            'approved_at' => $business->approved_at ?? now(),
            'approved_by' => $business->approved_by ?? auth()->id(),
        ]);

        Notification::send($business->users, new BusinessStatusChanged($business, BusinessStatus::Approved));

        ActivityLog::record('business.reactivated', 'Business '.$business->name.' reactivated', $business, [], $business);

        \Flux\Flux::toast(variant: 'success', text: $business->name.' has been reactivated.');
    }
};
?>

@php
    $counts = $this->counts();
    $businesses = $this->businesses();
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Businesses" subtitle="Review partner applications and manage every workspace on the platform." />

    <div class="flex flex-wrap gap-1 rounded-xl bg-zinc-100 p-1">
        @foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'suspended' => 'Suspended', 'rejected' => 'Rejected'] as $key => $label)
            <button type="button" wire:click="setStatus('{{ $key }}')"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $status === $key ? 'bg-white text-ink-900 shadow-sm' : 'text-zinc-500 hover:text-ink-900' }}">
                {{ $label }} <span class="ml-1 rounded bg-zinc-100 px-1 text-[10px] text-zinc-500">{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <div class="card p-4">
        <div class="relative max-w-md">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search business, owner, city or email" class="field pl-9 py-2">
        </div>
    </div>

    @if ($businesses->isEmpty())
        <x-ui.empty title="No businesses match" description="Try a different status or search term." icon="building" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Business</th>
                            <th>Owner</th>
                            <th>Portfolio</th>
                            <th>Bookings</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($businesses as $business)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-[11px] font-bold text-brand-700">{{ $business->initials() }}</span>
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.businesses.show', $business) }}" class="line-clamp-1 font-semibold text-ink-900 hover:text-brand-700">{{ $business->name }}</a>
                                            <p class="text-[11px] text-zinc-500">{{ $business->city }}, {{ $business->country }} · {{ $business->type }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <p class="text-xs font-medium text-ink-900">{{ $business->owner?->name ?? '—' }}</p>
                                    <p class="text-[11px] text-zinc-500">{{ $business->owner?->email }}</p>
                                </td>
                                <td class="text-xs">
                                    {{ $business->properties_count }} {{ Str::plural('property', $business->properties_count) }}
                                    <span class="block text-[11px] text-zinc-500">{{ $business->rooms_count }} rooms · {{ $business->users_count }} users</span>
                                </td>
                                <td class="text-xs font-semibold text-ink-900">{{ $business->bookings_count }}</td>
                                <td><x-ui.status-badge :status="$business->status" /></td>
                                <td>
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.businesses.show', $business) }}" class="btn-ghost btn-sm">Open</a>

                                        @if ($business->status === BusinessStatus::Pending)
                                            <button type="button" wire:click="approve({{ $business->id }})" class="btn-primary btn-sm">Approve</button>
                                            <button type="button" wire:click="startReject({{ $business->id }})" class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">Reject</button>
                                        @elseif ($business->status === BusinessStatus::Approved)
                                            <button type="button" onclick="if (! confirm('Suspend {{ addslashes($business->name) }}?')) return;" wire:click="suspend({{ $business->id }})" class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50">Suspend</button>
                                        @elseif ($business->status === BusinessStatus::Suspended)
                                            <button type="button" wire:click="reactivate({{ $business->id }})" class="btn-primary btn-sm">Reactivate</button>
                                        @elseif ($business->status === BusinessStatus::Rejected)
                                            <button type="button" wire:click="approve({{ $business->id }})" class="btn-primary btn-sm">Approve</button>
                                        @endif
                                    </div>

                                    @if ($rejectingBusinessId === $business->id)
                                        <form wire:submit="reject" class="mt-2 rounded-xl bg-red-50 p-3 text-left">
                                            <label class="field-label text-red-700" for="rejection_reason">Reason for rejection</label>
                                            <textarea id="rejection_reason" wire:model="rejection_reason" rows="2" class="field" placeholder="Explain what the partner needs to correct."></textarea>
                                            @error('rejection_reason') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                            <div class="mt-2 flex justify-end gap-2">
                                                <button type="button" wire:click="$set('rejectingBusinessId', null)" class="btn-ghost btn-sm">Cancel</button>
                                                <button type="submit" class="btn-danger btn-sm">Reject business</button>
                                            </div>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{ $businesses->links('partials.pagination') }}
    @endif
</div>
