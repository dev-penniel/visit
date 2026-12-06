<?php

use App\Models\Property;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Properties — BookStay')] class extends Component {
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $business = auth()->user()->currentBusiness();
        abort_unless($business, 403);
    }

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function properties()
    {
        return Property::query()
            ->where('business_id', $this->business()->id)
            ->withCount('rooms')
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->latest()
            ->paginate(9);
    }

    public function toggleActive(int $propertyId): void
    {
        $property = Property::query()->where('business_id', $this->business()->id)->findOrFail($propertyId);
        Gate::authorize('update', $property);

        $property->update(['is_active' => ! $property->is_active]);

        \Flux\Flux::toast(variant: 'success', text: $property->is_active ? 'Property published.' : 'Property hidden from the marketplace.');
    }

    public function delete(int $propertyId): void
    {
        $property = Property::query()->where('business_id', $this->business()->id)->findOrFail($propertyId);
        Gate::authorize('delete', $property);

        $property->delete();

        \Flux\Flux::toast(variant: 'success', text: 'Property archived.');
    }
};
?>

@php
    $business = $this->business();
    $subscription = $business->activeSubscription();
    $plan = $subscription?->plan;
    $propertyCount = $business->properties()->count();
    $propertyLimit = $plan?->property_limit;
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Properties" subtitle="Publish and manage every accommodation in your portfolio.">
        @if (Gate::allows('create', \App\Models\Property::class))
            <a href="{{ route('partner.properties.create') }}" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> Add property</a>
        @else
            <a href="{{ route('partner.subscription.index') }}" class="btn-ghost"><x-ui.icon name="credit-card" class="size-4" /> Upgrade to add more</a>
        @endif
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-4">
            <p class="stat-label">Properties used</p>
            <p class="stat-value">{{ $propertyCount }} <span class="text-sm font-normal text-zinc-400">/ {{ $propertyLimit ?? '∞' }}</span></p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                <div class="h-full rounded-full bg-brand-500" style="width: {{ $propertyLimit ? min(100, ($propertyCount / max(1, $propertyLimit)) * 100) : 12 }}%"></div>
            </div>
        </div>
        <div class="card p-4">
            <p class="stat-label">Rooms used</p>
            <p class="stat-value">{{ $business->rooms()->count() }} <span class="text-sm font-normal text-zinc-400">/ {{ $plan?->room_limit ?? '∞' }}</span></p>
            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                <div class="h-full rounded-full bg-sand-500" style="width: {{ $plan?->room_limit ? min(100, ($business->rooms()->count() / max(1, $plan->room_limit)) * 100) : 12 }}%"></div>
            </div>
        </div>
        <div class="card p-4">
            <p class="stat-label">Current plan</p>
            <p class="mt-1 text-lg font-semibold text-ink-900">{{ $plan?->name ?? 'No active plan' }}</p>
            <p class="mt-1 text-xs text-zinc-500">{{ $subscription?->ends_at ? 'Renews '.$subscription->ends_at->format('d M Y') : 'Choose a plan to go live' }}</p>
        </div>
    </div>

    <div class="card p-4">
        <div class="relative max-w-sm">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search your properties" class="field pl-9 py-2">
        </div>
    </div>

    @php $properties = $this->properties(); @endphp

    @if ($properties->isEmpty())
        <x-ui.empty title="No properties yet" description="Add your first hotel, guesthouse or lodge to start receiving bookings." icon="building">
            @if (Gate::allows('create', \App\Models\Property::class))
                <a href="{{ route('partner.properties.create') }}" class="btn-primary">Add your first property</a>
            @endif
        </x-ui.empty>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($properties as $property)
                <article class="card overflow-hidden">
                    <div class="relative h-40 bg-zinc-100">
                        <img src="{{ $property->coverImage() }}" alt="{{ $property->name }}" class="size-full object-cover" loading="lazy" onerror="this.style.display='none'">
                        <div class="absolute left-3 top-3 flex gap-1.5">
                            @if ($property->is_active)
                                <span class="badge-success">Published</span>
                            @else
                                <span class="badge-neutral">Hidden</span>
                            @endif
                            @if ($property->is_featured)
                                <span class="badge bg-sand-500 text-white">Featured</span>
                            @endif
                        </div>
                        <span class="absolute bottom-3 right-3 rounded-lg bg-white/95 px-2 py-1 text-[10px] font-bold text-ink-900">{{ $property->type->label() }}</span>
                    </div>

                    <div class="p-4">
                        <h2 class="line-clamp-1 text-base font-semibold text-ink-900">{{ $property->name }}</h2>
                        <p class="mt-0.5 flex items-center gap-1 text-xs text-zinc-500"><x-ui.icon name="map-pin" class="size-3.5" /> {{ $property->locationLabel() }}</p>

                        <div class="mt-3 flex flex-wrap gap-2 text-[11px]">
                            <span class="rounded-md bg-zinc-100 px-2 py-1 font-medium text-zinc-600">{{ $property->rooms_count }} {{ Str::plural('room', $property->rooms_count) }}</span>
                            @if ($property->rating)
                                <span class="rounded-md bg-brand-50 px-2 py-1 font-semibold text-brand-800">{{ number_format((float) $property->rating, 1) }} ★</span>
                            @endif
                            <span class="rounded-md bg-zinc-100 px-2 py-1 font-medium text-zinc-600">{{ $property->bookings()->count() }} bookings</span>
                        </div>

                        <div class="mt-4 flex flex-wrap gap-2 border-t border-zinc-100 pt-3">
                            <a href="{{ route('partner.properties.edit', $property) }}" class="btn-ghost btn-sm">Edit</a>
                            <a href="{{ route('partner.properties.rooms', $property) }}" class="btn-primary btn-sm">Rooms</a>
                            <a href="{{ route('properties.show', $property) }}" target="_blank" class="btn-ghost btn-sm">Live page</a>
                            <div class="ml-auto flex gap-1">
                                <button type="button" wire:click="toggleActive({{ $property->id }})" class="rounded-lg border border-zinc-200 px-2 py-1.5 text-[11px] font-semibold text-zinc-600 hover:border-brand-200 hover:text-brand-700">
                                    {{ $property->is_active ? 'Hide' : 'Publish' }}
                                </button>
                                <button type="button" onclick="if (! confirm('Archive this property? Existing bookings are preserved.')) return;" wire:click="delete({{ $property->id }})" class="rounded-lg border border-zinc-200 px-2 py-1.5 text-[11px] font-semibold text-red-600 hover:border-red-200 hover:bg-red-50">
                                    Archive
                                </button>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{ $properties->links('partials.pagination') }}
    @endif
</div>
