<?php

use App\Models\ActivityLog;
use App\Models\Business;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Activity log - BookStay')] class extends Component {
    use WithPagination;

    #[Url]
    public string $action = 'all';

    #[Url]
    public string $business = '';

    public string $search = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedBusiness(): void
    {
        $this->resetPage();
    }

    public function updatedFrom(): void
    {
        $this->resetPage();
    }

    public function updatedTo(): void
    {
        $this->resetPage();
    }

    public function setAction(string $action): void
    {
        $this->action = $action;
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['action', 'business', 'search', 'from', 'to']);
        $this->action = 'all';
        $this->resetPage();
    }

    #[Computed]
    public function actions(): array
    {
        return ActivityLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action')
            ->all();
    }

    #[Computed]
    public function businesses()
    {
        return Business::query()->orderBy('name')->get(['id', 'name']);
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total' => ActivityLog::query()->count(),
            'last_day' => ActivityLog::query()->where('created_at', '>=', now()->subDay())->count(),
            'actors' => ActivityLog::query()->whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'businesses' => ActivityLog::query()->whereNotNull('business_id')->distinct('business_id')->count('business_id'),
        ];
    }

    #[Computed]
    public function logs()
    {
        return ActivityLog::query()
            ->with(['user', 'business'])
            ->when($this->action !== 'all', fn ($query) => $query->where('action', $this->action))
            ->when($this->business !== '', fn ($query) => $query->where('business_id', $this->business))
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('description', 'like', $term)
                    ->orWhere('action', 'like', $term)
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', $term)->orWhere('email', 'like', $term)));
            })
            ->when($this->from !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->from))
            ->when($this->to !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->to))
            ->latest()
            ->paginate(20);
    }
};
?>

@php
    $stats = $this->stats;
    $logs = $this->logs;
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Activity log" subtitle="An audit trail of every important action across the platform.">
        <a href="{{ route('admin.dashboard') }}" class="btn-ghost">
            <x-ui.icon name="arrow-left" class="size-4" /> Overview
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Events recorded" :value="$stats['total']" icon="shield" />
        <x-ui.stat label="Last 24 hours" :value="$stats['last_day']" icon="clock" tone="sand" />
        <x-ui.stat label="Active users" :value="$stats['actors']" icon="users" tone="sky" />
        <x-ui.stat label="Businesses touched" :value="$stats['businesses']" icon="building" tone="emerald" />
    </div>

    <div class="card p-4">
        <div class="grid gap-3 lg:grid-cols-2 xl:grid-cols-[1.6fr_1fr_1fr_1fr_1fr_auto]">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search description, action or user" class="field py-2">
            <select wire:model.live="action" class="field py-2">
                <option value="all">All actions</option>
                @foreach ($this->actions as $actionOption)
                    <option value="{{ $actionOption }}">{{ $actionOption }}</option>
                @endforeach
            </select>
            <select wire:model.live="business" class="field py-2">
                <option value="">All businesses</option>
                @foreach ($this->businesses as $businessOption)
                    <option value="{{ $businessOption->id }}">{{ $businessOption->name }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="from" class="field py-2" aria-label="From date">
            <input type="date" wire:model.live="to" class="field py-2" aria-label="To date">
            <button type="button" wire:click="clearFilters" class="btn-ghost">Reset</button>
        </div>
    </div>

    @if ($logs->isEmpty())
        <x-ui.empty title="No activity found" description="Try widening the date range or clearing the filters." icon="shield" />
    @else
        <div class="card overflow-hidden">
            <ol class="divide-y divide-zinc-100">
                @foreach ($logs as $log)
                    <li class="flex items-start gap-4 px-5 py-4">
                        <span class="mt-1 flex size-8 shrink-0 items-center justify-center rounded-lg bg-zinc-100 text-zinc-500">
                            <x-ui.icon name="shield" class="size-4" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge-neutral font-mono text-[10px]">{{ $log->action }}</span>
                                @if ($log->business)
                                    <a href="{{ route('admin.businesses.show', $log->business) }}" class="text-[11px] font-semibold text-brand-700 hover:underline">
                                        {{ $log->business->name }}
                                    </a>
                                @endif
                            </div>
                            <p class="mt-1 text-sm text-ink-900">{{ $log->description }}</p>
                            <p class="mt-0.5 text-[11px] text-zinc-500">
                                {{ $log->user?->name ?? 'System' }}
                                @if ($log->user)
                                    · {{ $log->user->email }}
                                @endif
                                @if ($log->ip_address)
                                    · {{ $log->ip_address }}
                                @endif
                            </p>

                            @if ($log->properties)
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($log->properties as $key => $value)
                                        <span class="rounded bg-zinc-50 px-1.5 py-0.5 text-[10px] text-zinc-500">
                                            <span class="font-semibold text-zinc-700">{{ $key }}:</span>
                                            {{ is_array($value) ? json_encode($value) : $value }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="text-[11px] font-medium text-ink-900">{{ $log->created_at->format('d M Y') }}</p>
                            <p class="text-[10px] text-zinc-400">{{ $log->created_at->format('H:i') }} · {{ $log->created_at->diffForHumans() }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>

        {{ $logs->links('partials.pagination') }}
    @endif
</div>
