<?php

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.portal')] #[Title('Staff & users — BookStay')] class extends Component {
    public string $email = '';

    public string $name = '';

    public string $staff_role = 'staff';

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function mount(): void
    {
        Gate::authorize('manageStaff', $this->business());
    }

    #[Computed]
    public function members()
    {
        return $this->business()
            ->users()
            ->orderByRaw("CASE WHEN business_user.role = 'owner' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();
    }

    #[Computed]
    public function plan()
    {
        return $this->business()->activeSubscription()?->plan;
    }

    public function invite(): void
    {
        $business = $this->business();
        Gate::authorize('manageStaff', $business);

        $validated = $this->validate([
            'email' => ['required', 'email', 'max:190'],
            'staff_role' => ['required', 'in:manager,staff'],
        ]);

        if ($business->hasReachedLimit('staff')) {
            $this->addError('email', 'Your plan staff limit has been reached. Upgrade your subscription to add more team members.');

            return;
        }

        $user = User::query()->where('email', $validated['email'])->first();

        if (! $user) {
            $this->addError('email', 'No BookStay account uses that email address. Ask your teammate to create an account first.');

            return;
        }

        if ($business->users()->whereKey($user->id)->exists()) {
            $this->addError('email', 'That person is already part of this business.');

            return;
        }

        $business->users()->attach($user->id, ['role' => $validated['staff_role']]);

        ActivityLog::record(
            'staff.added',
            $user->name.' was added to '.$business->name.' as '.$validated['staff_role'],
            $user,
            ['role' => $validated['staff_role']],
            $business,
        );

        $this->reset('email', 'staff_role');
        unset($this->members);

        \Flux\Flux::toast(variant: 'success', text: $user->name.' now has access to your workspace.');
    }

    public function updateRole(int $userId, string $role): void
    {
        $business = $this->business();
        Gate::authorize('manageStaff', $business);

        abort_unless(in_array($role, ['manager', 'staff'], true), 422);

        $member = $business->users()->whereKey($userId)->firstOrFail();

        if ($member->id === $business->owner_id) {
            return;
        }

        $business->users()->updateExistingPivot($userId, ['role' => $role]);
        unset($this->members);

        \Flux\Flux::toast(variant: 'success', text: 'Team role updated.');
    }

    public function remove(int $userId): void
    {
        $business = $this->business();
        Gate::authorize('manageStaff', $business);

        $member = $business->users()->whereKey($userId)->firstOrFail();

        if ($member->id === $business->owner_id || $member->id === auth()->id()) {
            \Flux\Flux::toast(variant: 'danger', text: 'The business owner cannot be removed from the workspace.');

            return;
        }

        $business->users()->detach($userId);

        ActivityLog::record(
            'staff.removed',
            $member->name.' was removed from '.$business->name,
            $member,
            [],
            $business,
        );

        unset($this->members);

        \Flux\Flux::toast(variant: 'success', text: $member->name.' no longer has workspace access.');
    }
};
?>

@php
    $business = $this->business();
    $plan = $this->plan;
    $members = $this->members;
    $staffCount = $members->count();
    $staffLimit = $plan?->staff_limit;
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Staff & users" subtitle="Control who can manage your properties, bookings and payments." />

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="stat-label">Team accounts</p>
            <p class="stat-value">{{ $staffCount }} <span class="text-sm font-normal text-zinc-400">/ {{ $staffLimit ?? '∞' }}</span></p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                <div class="h-full rounded-full bg-brand-500" style="width: {{ $staffLimit ? min(100, ($staffCount / max(1, $staffLimit)) * 100) : 18 }}%"></div>
            </div>
        </div>
        <div class="card p-5">
            <p class="stat-label">Plan</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">{{ $plan?->name ?? 'No active plan' }}</p>
            <p class="mt-1 text-xs text-zinc-500">Upgrade for additional team seats</p>
        </div>
        <div class="card p-5">
            <p class="stat-label">Owner</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">{{ $business->owner?->name ?? 'Not assigned' }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $business->owner?->email }}</p>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_340px]">
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                <h2 class="section-title">Team members</h2>
                <span class="text-xs text-zinc-500">{{ $staffCount }} {{ Str::plural('person', $staffCount) }}</span>
            </div>

            <div class="divide-y divide-zinc-100">
                @foreach ($members as $member)
                    @php $isOwner = $member->id === $business->owner_id; @endphp
                    <div class="flex flex-wrap items-center gap-3 px-5 py-4">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">
                            {{ initials($member->name) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="truncate text-sm font-semibold text-ink-900">{{ $member->name }}</p>
                                @if ($isOwner)
                                    <span class="badge bg-sand-100 text-sand-700">Owner</span>
                                @else
                                    <span class="badge-neutral">{{ ucfirst($member->pivot->role) }}</span>
                                @endif
                                @if ($member->id === auth()->id())
                                    <span class="text-[10px] font-semibold uppercase tracking-wide text-brand-700">You</span>
                                @endif
                            </div>
                            <p class="truncate text-xs text-zinc-500">{{ $member->email }} · {{ $member->role->label() }}</p>
                        </div>

                        @unless ($isOwner)
                            <div class="flex items-center gap-2">
                                <select wire:change="updateRole({{ $member->id }}, $event.target.value)" class="field w-auto py-1.5 text-xs">
                                    <option value="manager" @selected($member->pivot->role === 'manager')>Manager</option>
                                    <option value="staff" @selected($member->pivot->role === 'staff')>Staff</option>
                                </select>
                                <button type="button" onclick="if (! confirm('Remove {{ addslashes($member->name) }} from this workspace?')) return;" wire:click="remove({{ $member->id }})" class="rounded-lg border border-zinc-200 px-2 py-1.5 text-[11px] font-semibold text-red-600 hover:border-red-200 hover:bg-red-50">
                                    Remove
                                </button>
                            </div>
                        @endunless
                    </div>
                @endforeach
            </div>
        </div>

        <aside class="space-y-4">
            <form wire:submit="invite" class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Add a team member</h2>
                <p class="mt-1 text-[11px] leading-relaxed text-zinc-500">
                    Team members need an existing BookStay account. They can sign in with their own email to access this workspace.
                </p>

                <div class="mt-3 space-y-3">
                    <div>
                        <label class="field-label" for="email">Account email</label>
                        <input id="email" type="email" wire:model="email" required class="field" placeholder="teammate@example.com">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="field-label" for="staff_role">Role</label>
                        <select id="staff_role" wire:model="staff_role" class="field">
                            <option value="manager">Manager</option>
                            <option value="staff">Staff</option>
                        </select>
                        @error('staff_role') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                        <x-ui.icon name="plus" class="size-4" /> Add to workspace
                    </button>
                </div>
            </form>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Role permissions</h2>
                <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-zinc-500">
                    <li class="flex gap-2"><x-ui.icon name="shield" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> Owners can manage billing, staff and every property.</li>
                    <li class="flex gap-2"><x-ui.icon name="calendar" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> Managers handle bookings, payments and rooms.</li>
                    <li class="flex gap-2"><x-ui.icon name="users" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> Staff can review arrivals and daily operations.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
