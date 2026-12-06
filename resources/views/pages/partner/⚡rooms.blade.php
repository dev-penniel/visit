<?php

use App\Models\Property;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomCategory;
use App\Models\RoomRate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.portal')] #[Title('Rooms — BookStay')] class extends Component {
    use WithFileUploads;

    public Property $property;

    public ?Room $editing = null;

    public bool $showForm = false;

    public string $name = '';

    public string $room_number = '';

    public ?int $room_category_id = null;

    public string $description = '';

    public int $max_adults = 2;

    public int $max_children = 0;

    public int $beds = 1;

    public string $price_per_night = '';

    public array $facilities = [];

    public bool $is_active = true;

    public $image = null;

    public array $existingImages = [];

    public string $new_category = '';

    public ?int $rate_room_id = null;

    public string $rate_name = '';

    public string $rate_starts_on = '';

    public string $rate_ends_on = '';

    public string $rate_price = '';

    public ?int $block_room_id = null;

    public string $block_starts_on = '';

    public string $block_ends_on = '';

    public string $block_reason = '';

    public array $facilityOptions = [
        'En-suite bathroom', 'Air conditioning', 'Flat-screen TV', 'Wi-Fi', 'Mini bar',
        'Coffee machine', 'Balcony', 'Sea view', 'Garden view', 'Safe', 'Work desk', 'Bathtub',
    ];

    public function mount(Property $property): void
    {
        Gate::authorize('view', $property);

        $this->property = $property;
    }

    public function business()
    {
        return auth()->user()->currentBusiness();
    }

    public function rooms()
    {
        return $this->property->rooms()->with(['category', 'rates', 'blocks'])->orderBy('price_per_night')->get();
    }

    public function categories()
    {
        return $this->property->roomCategories()->orderBy('sort_order')->get();
    }

    public function startCreate(): void
    {
        Gate::authorize('create', Room::class);

        $this->resetRoomForm();
        $this->showForm = true;
    }

    public function startEdit(int $roomId): void
    {
        $room = $this->property->rooms()->findOrFail($roomId);
        Gate::authorize('update', $room);

        $this->editing = $room;
        $this->name = $room->name;
        $this->room_number = $room->room_number ?? '';
        $this->room_category_id = $room->room_category_id;
        $this->description = $room->description ?? '';
        $this->max_adults = $room->max_adults;
        $this->max_children = $room->max_children;
        $this->beds = $room->beds;
        $this->price_per_night = (string) $room->price_per_night;
        $this->facilities = $room->facilities ?? [];
        $this->is_active = $room->is_active;
        $this->existingImages = $room->images ?? [];
        $this->showForm = true;
    }

    public function resetRoomForm(): void
    {
        $this->reset(['editing', 'name', 'room_number', 'description', 'price_per_night', 'image', 'existingImages']);
        $this->room_category_id = null;
        $this->max_adults = 2;
        $this->max_children = 0;
        $this->beds = 1;
        $this->facilities = [];
        $this->is_active = true;
    }

    public function saveRoom(): void
    {
        Gate::authorize($this->editing ? 'update' : 'create', $this->editing ?? Room::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'room_number' => ['nullable', 'string', 'max:20'],
            'room_category_id' => ['nullable', 'exists:room_categories,id'],
            'description' => ['nullable', 'string', 'max:3000'],
            'max_adults' => ['required', 'integer', 'min:1', 'max:20'],
            'max_children' => ['required', 'integer', 'min:0', 'max:20'],
            'beds' => ['required', 'integer', 'min:1', 'max:10'],
            'price_per_night' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'facilities' => ['array'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'is_active' => ['boolean'],
        ]);

        $images = $this->existingImages;

        if ($this->image) {
            $images[] = $this->image->store('rooms/'.$this->business()->id, 'public');
        }

        $payload = [
            'business_id' => $this->business()->id,
            'property_id' => $this->property->id,
            'room_category_id' => $validated['room_category_id'] ?? null,
            'name' => $validated['name'],
            'room_number' => $validated['room_number'] ?? null,
            'description' => $validated['description'] ?? null,
            'max_adults' => $validated['max_adults'],
            'max_children' => $validated['max_children'],
            'beds' => $validated['beds'],
            'price_per_night' => $validated['price_per_night'],
            'facilities' => array_values($validated['facilities']),
            'images' => $images,
            'is_active' => $this->is_active,
        ];

        if ($this->editing) {
            $this->editing->update($payload);
            \Flux\Flux::toast(variant: 'success', text: 'Room updated.');
        } else {
            Room::create($payload);
            \Flux\Flux::toast(variant: 'success', text: 'Room added.');
        }

        $this->showForm = false;
        $this->resetRoomForm();
    }

    public function deleteRoom(int $roomId): void
    {
        $room = $this->property->rooms()->findOrFail($roomId);
        Gate::authorize('delete', $room);

        $room->delete();
        \Flux\Flux::toast(variant: 'success', text: 'Room archived.');
    }

    public function addCategory(): void
    {
        $this->validate(['new_category' => ['required', 'string', 'max:80']]);

        RoomCategory::create([
            'business_id' => $this->business()->id,
            'property_id' => $this->property->id,
            'name' => $this->new_category,
            'sort_order' => $this->property->roomCategories()->count(),
        ]);

        $this->new_category = '';
        \Flux\Flux::toast(variant: 'success', text: 'Room category added.');
    }

    public function deleteCategory(int $categoryId): void
    {
        $this->property->roomCategories()->whereKey($categoryId)->delete();
    }

    public function openRateForm(int $roomId): void
    {
        $this->rate_room_id = $roomId;
        $this->rate_name = 'High season';
        $this->rate_starts_on = now()->addMonth()->startOfMonth()->toDateString();
        $this->rate_ends_on = now()->addMonth()->endOfMonth()->toDateString();
        $this->rate_price = '';
    }

    public function addRate(): void
    {
        $room = $this->property->rooms()->findOrFail($this->rate_room_id);
        Gate::authorize('update', $room);

        $validated = $this->validate([
            'rate_name' => ['required', 'string', 'max:80'],
            'rate_starts_on' => ['required', 'date'],
            'rate_ends_on' => ['required', 'date', 'after:rate_starts_on'],
            'rate_price' => ['required', 'numeric', 'min:1'],
        ]);

        RoomRate::create([
            'room_id' => $room->id,
            'name' => $validated['rate_name'],
            'starts_on' => $validated['rate_starts_on'],
            'ends_on' => $validated['rate_ends_on'],
            'price_per_night' => $validated['rate_price'],
        ]);

        $this->rate_room_id = null;
        \Flux\Flux::toast(variant: 'success', text: 'Seasonal rate added.');
    }

    public function deleteRate(int $rateId): void
    {
        RoomRate::query()->whereHas('room', fn ($query) => $query->where('property_id', $this->property->id))->whereKey($rateId)->delete();
    }

    public function openBlockForm(int $roomId): void
    {
        $this->block_room_id = $roomId;
        $this->block_starts_on = now()->addWeek()->toDateString();
        $this->block_ends_on = now()->addWeek()->addDays(2)->toDateString();
        $this->block_reason = 'Maintenance';
    }

    public function addBlock(): void
    {
        $room = $this->property->rooms()->findOrFail($this->block_room_id);
        Gate::authorize('update', $room);

        $validated = $this->validate([
            'block_starts_on' => ['required', 'date', 'after_or_equal:today'],
            'block_ends_on' => ['required', 'date', 'after_or_equal:block_starts_on'],
            'block_reason' => ['nullable', 'string', 'max:120'],
        ]);

        RoomBlock::create([
            'business_id' => $this->business()->id,
            'room_id' => $room->id,
            'starts_on' => $validated['block_starts_on'],
            'ends_on' => $validated['block_ends_on'],
            'reason' => $validated['block_reason'] ?? null,
        ]);

        $this->block_room_id = null;
        \Flux\Flux::toast(variant: 'success', text: 'Room blocked for those dates.');
    }

    public function deleteBlock(int $blockId): void
    {
        RoomBlock::query()->whereHas('room', fn ($query) => $query->where('property_id', $this->property->id))->whereKey($blockId)->delete();
    }

    public function removeImage(int $index): void
    {
        $path = $this->existingImages[$index] ?? null;

        if ($path) {
            Storage::disk('public')->delete($path);
        }

        unset($this->existingImages[$index]);
        $this->existingImages = array_values($this->existingImages);
    }
};
?>

@php
    $business = $this->business();
    $plan = $business->activeSubscription()?->plan;
    $roomCount = $business->rooms()->count();
    $rooms = $this->rooms();
@endphp

<div class="space-y-5">
    <x-ui.page-header :title="$property->name.' — Rooms'" subtitle="Room inventory, seasonal pricing and maintenance blocks.">
        <a href="{{ route('partner.properties.index') }}" class="btn-ghost"><x-ui.icon name="arrow-left" class="size-4" /> Properties</a>
        <button type="button" wire:click="startCreate" class="btn-primary"><x-ui.icon name="plus" class="size-4" /> Add room</button>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="card p-4">
            <p class="stat-label">Rooms</p>
            <p class="stat-value">{{ $roomCount }} <span class="text-sm font-normal text-zinc-400">/ {{ $plan?->room_limit ?? '∞' }}</span></p>
            <p class="mt-1 text-xs text-zinc-500">{{ $rooms->where('is_active', true)->count() }} active · {{ $rooms->where('is_active', false)->count() }} hidden</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">From price</p>
            <p class="stat-value">{{ $rooms->isNotEmpty() ? money($rooms->min('price_per_night'), $business) : '—' }}</p>
            <p class="mt-1 text-xs text-zinc-500">Lowest nightly rate in this property</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Room categories</p>
            <p class="stat-value">{{ $this->categories()->count() }}</p>
            <p class="mt-1 text-xs text-zinc-500">Group similar rooms for guests</p>
        </div>
    </div>

    @if ($showForm)
        <form wire:submit="saveRoom" class="card p-6">
            <div class="flex items-center justify-between">
                <h2 class="section-title">{{ $editing ? 'Edit room' : 'Add a room' }}</h2>
                <button type="button" wire:click="$set('showForm', false)" class="text-zinc-400 hover:text-zinc-700"><x-ui.icon name="x" class="size-5" /></button>
            </div>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="field-label" for="name">Room name</label>
                    <input id="name" type="text" wire:model="name" required class="field" placeholder="Deluxe Sea View Suite">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="room_number">Room number</label>
                    <input id="room_number" type="text" wire:model="room_number" class="field" placeholder="204">
                    @error('room_number') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="room_category_id">Category</label>
                    <select id="room_category_id" wire:model="room_category_id" class="field">
                        <option value="">Uncategorised</option>
                        @foreach ($this->categories() as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="price_per_night">Price per night</label>
                    <input id="price_per_night" type="number" step="0.01" wire:model="price_per_night" required class="field" placeholder="180.00">
                    @error('price_per_night') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="field-label" for="beds">Beds</label>
                    <input id="beds" type="number" wire:model="beds" min="1" max="10" class="field">
                </div>
                <div>
                    <label class="field-label" for="max_adults">Max adults</label>
                    <input id="max_adults" type="number" wire:model="max_adults" min="1" max="20" class="field">
                </div>
                <div>
                    <label class="field-label" for="max_children">Max children</label>
                    <input id="max_children" type="number" wire:model="max_children" min="0" max="20" class="field">
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="field-label" for="description">Description</label>
                    <textarea id="description" wire:model="description" rows="3" class="field"></textarea>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <span class="field-label">Facilities</span>
                    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach ($facilityOptions as $facility)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-zinc-200 px-2.5 py-1.5 text-[11px] font-medium text-zinc-600">
                                <input type="checkbox" wire:model="facilities" value="{{ $facility }}" class="size-3.5 rounded border-zinc-300 text-brand-600">
                                {{ $facility }}
                            </label>
                        @endforeach
                    </div>
                </div>

                @if ($existingImages)
                    <div class="sm:col-span-2 lg:col-span-3">
                        <span class="field-label">Existing photos</span>
                        <div class="flex flex-wrap gap-5">
                            @foreach ($existingImages as $index => $image)
                                <div class="relative">
                                    <img src="{{ Storage::disk('public')->url($image) }}" alt="" class="size-20 rounded-xl object-cover">
                                    <button type="button" wire:click="removeImage({{ $index }})" class="absolute -right-1 -top-1 rounded-full bg-white p-1 text-red-600 shadow"><x-ui.icon name="x" class="size-3" /></button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="field-label" for="image">Add photo</label>
                    <input id="image" type="file" wire:model="image" accept=".jpg,.jpeg,.png,.webp" class="field py-2">
                    @error('image') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 pt-4">
                    <label class="flex items-center gap-2 text-xs font-medium text-zinc-600">
                        <input type="checkbox" wire:model="is_active" class="size-4 rounded border-zinc-300 text-brand-600"> Active and bookable
                    </label>
                    <div class="flex gap-2">
                        <button type="button" wire:click="$set('showForm', false)" class="btn-ghost">Cancel</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ $editing ? 'Save room' : 'Add room' }}</button>
                    </div>
                </div>
            </div>
        </form>
    @endif

    <div class="grid gap-5 xl:grid-cols-[1fr_300px]">
        <div class="space-y-3">
            @forelse ($rooms as $room)
                <article class="card p-4">
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <div class="h-24 w-full shrink-0 overflow-hidden rounded-xl bg-brand-50 sm:w-32">
                            @if ($room->coverImage())
                                <img src="{{ $room->coverImage() }}" alt="" class="size-full object-cover">
                            @else
                                <div class="flex size-full items-center justify-center text-brand-500"><x-ui.icon name="bed" class="size-7" /></div>
                            @endif
                        </div>

                        <div class="flex-1">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h2 class="text-sm font-semibold text-ink-900">{{ $room->name }}</h2>
                                        @if ($room->is_active)
                                            <span class="badge-success">Active</span>
                                        @else
                                            <span class="badge-neutral">Hidden</span>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-zinc-500">
                                        {{ $room->category?->name ?? 'Uncategorised' }} · {{ $room->beds }} beds · {{ $room->max_adults }} adults{{ $room->max_children ? ' + '.$room->max_children.' children' : '' }}
                                        @if ($room->room_number) · Room {{ $room->room_number }} @endif
                                    </p>
                                </div>
                                <p class="text-right">
                                    <span class="text-base font-bold text-ink-900">{{ money($room->price_per_night, $business) }}</span>
                                    <span class="block text-[10px] text-zinc-400">per night</span>
                                </p>
                            </div>

                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach (array_slice($room->facilities ?? [], 0, 4) as $facility)
                                    <span class="rounded bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-600">{{ $facility }}</span>
                                @endforeach
                                @if ($room->rates->isNotEmpty())
                                    <span class="rounded bg-sand-100 px-1.5 py-0.5 text-[10px] font-semibold text-sand-700">{{ $room->rates->count() }} seasonal rates</span>
                                @endif
                                @if ($room->blocks->isNotEmpty())
                                    <span class="rounded bg-red-50 px-1.5 py-0.5 text-[10px] font-semibold text-red-600">{{ $room->blocks->count() }} blocks</span>
                                @endif
                            </div>

                            <div class="mt-3 flex flex-wrap gap-1.5 border-t border-zinc-100 pt-3">
                                <button type="button" wire:click="startEdit({{ $room->id }})" class="btn-ghost btn-sm">Edit</button>
                                <button type="button" wire:click="openRateForm({{ $room->id }})" class="btn-ghost btn-sm">Seasonal rate</button>
                                <button type="button" wire:click="openBlockForm({{ $room->id }})" class="btn-ghost btn-sm">Block dates</button>
                                <button type="button" onclick="if (! confirm('Archive this room?')) return;" wire:click="deleteRoom({{ $room->id }})" class="btn-ghost btn-sm ml-auto text-red-600 hover:border-red-200 hover:bg-red-50">Archive</button>
                            </div>

                            @if ($rate_room_id === $room->id)
                                <form wire:submit="addRate" class="mt-3 grid gap-2 rounded-xl bg-zinc-50 p-3 sm:grid-cols-4">
                                    <input type="text" wire:model="rate_name" placeholder="Rate name" class="field py-1.5 text-xs">
                                    <input type="date" wire:model="rate_starts_on" class="field py-1.5 text-xs">
                                    <input type="date" wire:model="rate_ends_on" class="field py-1.5 text-xs">
                                    <input type="number" step="0.01" wire:model="rate_price" placeholder="Price" class="field py-1.5 text-xs">
                                    <div class="sm:col-span-4 flex justify-end gap-2">
                                        <button type="button" wire:click="$set('rate_room_id', null)" class="btn-ghost btn-sm">Cancel</button>
                                        <button type="submit" class="btn-primary btn-sm">Add rate</button>
                                    </div>
                                </form>

                                @if ($room->rates->isNotEmpty())
                                    <ul class="mt-2 space-y-1 text-[11px] text-zinc-500">
                                        @foreach ($room->rates as $rate)
                                            <li class="flex justify-between gap-2 rounded-lg bg-white px-2 py-1">
                                                <span>{{ $rate->name }} · {{ $rate->starts_on->format('d M') }}–{{ $rate->ends_on->format('d M') }}</span>
                                                <span class="flex items-center gap-2 font-semibold text-ink-900">{{ money($rate->price_per_night, $business) }}
                                                    <button type="button" wire:click="deleteRate({{ $rate->id }})" class="text-red-500"><x-ui.icon name="x" class="size-3" /></button>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif

                            @if ($block_room_id === $room->id)
                                <form wire:submit="addBlock" class="mt-3 grid gap-2 rounded-xl bg-zinc-50 p-3 sm:grid-cols-4">
                                    <input type="date" wire:model="block_starts_on" class="field py-1.5 text-xs">
                                    <input type="date" wire:model="block_ends_on" class="field py-1.5 text-xs">
                                    <input type="text" wire:model="block_reason" placeholder="Reason" class="field py-1.5 text-xs sm:col-span-2">
                                    <div class="sm:col-span-4 flex justify-end gap-2">
                                        <button type="button" wire:click="$set('block_room_id', null)" class="btn-ghost btn-sm">Cancel</button>
                                        <button type="submit" class="btn-primary btn-sm">Block room</button>
                                    </div>
                                </form>

                                @if ($room->blocks->isNotEmpty())
                                    <ul class="mt-2 space-y-1 text-[11px] text-zinc-500">
                                        @foreach ($room->blocks as $block)
                                            <li class="flex justify-between gap-2 rounded-lg bg-white px-2 py-1">
                                                <span>{{ $block->starts_on->format('d M') }}–{{ $block->ends_on->format('d M') }} · {{ $block->reason }}</span>
                                                <button type="button" wire:click="deleteBlock({{ $block->id }})" class="text-red-500"><x-ui.icon name="x" class="size-3" /></button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <x-ui.empty title="No rooms yet" description="Add your first room so guests can book this property." icon="bed">
                    <button type="button" wire:click="startCreate" class="btn-primary">Add a room</button>
                </x-ui.empty>
            @endforelse
        </div>

        <aside class="space-y-4">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Room categories</h2>
                <form wire:submit="addCategory" class="mt-3 flex gap-2">
                    <input type="text" wire:model="new_category" placeholder="e.g. Suites" class="field py-2 text-xs">
                    <button type="submit" class="btn-primary btn-sm shrink-0">Add</button>
                </form>
                @error('new_category') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                <ul class="mt-3 space-y-1.5">
                    @forelse ($this->categories() as $category)
                        <li class="flex items-center justify-between rounded-lg bg-zinc-50 px-2.5 py-2 text-xs">
                            <span class="font-medium text-zinc-700">{{ $category->name }}</span>
                            <button type="button" wire:click="deleteCategory({{ $category->id }})" class="text-zinc-400 hover:text-red-600"><x-ui.icon name="x" class="size-3.5" /></button>
                        </li>
                    @empty
                        <li class="text-xs text-zinc-400">No categories yet.</li>
                    @endforelse
                </ul>
            </div>

            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Inventory tips</h2>
                <ul class="mt-3 space-y-2 text-[11px] leading-relaxed text-zinc-500">
                    <li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> Each room is an individual bookable unit, preventing double bookings.</li>
                    <li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> Seasonal rates override the base nightly price for their date range.</li>
                    <li class="flex gap-2"><x-ui.icon name="check" class="mt-0.5 size-3.5 shrink-0 text-brand-600" /> Block dates for maintenance to remove them from availability.</li>
                </ul>
            </div>
        </aside>
    </div>
</div>
