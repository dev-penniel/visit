<?php

use App\Enums\PropertyType;
use App\Models\Property;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts.portal')] #[Title('Property details — BookStay')] class extends Component {
    use WithFileUploads;

    public ?Property $property = null;

    public string $name = '';

    public string $type = 'guesthouse';

    public string $description = '';

    public string $address = '';

    public string $city = '';

    public string $country = '';

    public string $phone = '';

    public string $email = '';

    public array $amenities = [];

    public array $images = [];

    public array $existingImages = [];

    public string $house_rules = '';

    public string $cancellation_policy = '';

    public string $check_in_time = '14:00';

    public string $check_out_time = '10:00';

    public int $free_cancellation_days = 3;

    public bool $is_active = true;

    public array $amenityOptions = [
        'Free WiFi', 'Breakfast included', 'Swimming pool', 'Free parking', 'Air conditioning',
        'Restaurant', 'Bar', 'Spa', 'Fitness centre', 'Airport shuttle', 'Pet friendly',
        'Beach access', 'Room service', 'Laundry service', '24-hour reception',
    ];

    public function mount(?Property $property = null): void
    {
        if ($property && $property->exists) {
            Gate::authorize('update', $property);

            $this->property = $property;
            $this->name = $property->name;
            $this->type = $property->type->value;
            $this->description = $property->description ?? '';
            $this->address = $property->address ?? '';
            $this->city = $property->city ?? '';
            $this->country = $property->country ?? '';
            $this->phone = $property->phone ?? '';
            $this->email = $property->email ?? '';
            $this->amenities = $property->amenities ?? [];
            $this->existingImages = $property->images ?? [];
            $this->house_rules = $property->house_rules ?? '';
            $this->cancellation_policy = $property->cancellation_policy ?? '';
            $this->check_in_time = substr((string) $property->check_in_time, 0, 5) ?: '14:00';
            $this->check_out_time = substr((string) $property->check_out_time, 0, 5) ?: '10:00';
            $this->free_cancellation_days = $property->free_cancellation_days;
            $this->is_active = $property->is_active;

            return;
        }

        Gate::authorize('create', Property::class);
    }

    public function save()
    {
        $business = auth()->user()->currentBusiness();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'type' => ['required', 'in:hotel,guesthouse,lodge,bed_and_breakfast,resort,apartment'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:120'],
            'country' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'amenities' => ['array'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'house_rules' => ['nullable', 'string', 'max:3000'],
            'cancellation_policy' => ['nullable', 'string', 'max:3000'],
            'check_in_time' => ['required', 'date_format:H:i'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'free_cancellation_days' => ['required', 'integer', 'min:0', 'max:60'],
            'is_active' => ['boolean'],
        ]);

        $images = $this->existingImages;

        foreach ($this->images as $image) {
            $images[] = $image->store('properties/'.$business->id, 'public');
        }

        $payload = [
            'business_id' => $business->id,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'],
            'country' => $validated['country'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'amenities' => array_values($validated['amenities']),
            'images' => $images,
            'house_rules' => $validated['house_rules'] ?? null,
            'cancellation_policy' => $validated['cancellation_policy'] ?? null,
            'check_in_time' => $validated['check_in_time'],
            'check_out_time' => $validated['check_out_time'],
            'free_cancellation_days' => $validated['free_cancellation_days'],
            'is_active' => $this->is_active,
        ];

        if ($this->property?->exists) {
            $this->property->update($payload);
            $property = $this->property;
            \Flux\Flux::toast(variant: 'success', text: 'Property updated.');
        } else {
            $payload['slug'] = Property::uniqueSlug($validated['name']);
            $property = Property::create($payload);
            \Flux\Flux::toast(variant: 'success', text: 'Property created. Add rooms to start receiving bookings.');
        }

        $this->images = [];

        return $this->redirect(route('partner.properties.rooms', $property), navigate: true);
    }

    public function removeExistingImage(int $index): void
    {
        $path = $this->existingImages[$index] ?? null;

        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('public')->delete($path);
        }

        unset($this->existingImages[$index]);
        $this->existingImages = array_values($this->existingImages);
    }

    public function removeNewImage(int $index): void
    {
        unset($this->images[$index]);
        $this->images = array_values($this->images);
    }
};
?>

<div class="space-y-5">
    <x-ui.page-header :title="$property?->exists ? 'Edit '.$property->name : 'Add a property'" subtitle="Property details shown to guests across search and the property page.">
        <a href="{{ route('partner.properties.index') }}" class="btn-ghost"><x-ui.icon name="arrow-left" class="size-4" /> All properties</a>
    </x-ui.page-header>

    <form wire:submit="save" class="grid gap-6 xl:grid-cols-[1fr_320px]">
        <div class="space-y-5">
            <section class="card p-6">
                <h2 class="section-title">The essentials</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="field-label" for="name">Property name</label>
                        <input id="name" type="text" wire:model="name" required class="field" placeholder="Azure Sands Boutique Hotel">
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="type">Type</label>
                        <select id="type" wire:model="type" class="field">
                            @foreach (PropertyType::cases() as $propertyType)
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
                        <label class="field-label" for="address">Street address</label>
                        <input id="address" type="text" wire:model="address" class="field" placeholder="12 Beach Road, Camps Bay">
                        @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label class="field-label" for="description">Description</label>
                        <textarea id="description" wire:model="description" rows="5" class="field" placeholder="Describe the setting, rooms and experience..."></textarea>
                        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="phone">Property phone</label>
                        <input id="phone" type="tel" wire:model="phone" class="field">
                        @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="field-label" for="email">Property email</label>
                        <input id="email" type="email" wire:model="email" class="field">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Photographs</h2>
                <p class="mt-1 text-xs text-zinc-500">The first photo becomes the cover image. JPG, PNG or WEBP up to 4 MB each.</p>

                @if ($existingImages)
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($existingImages as $index => $image)
                            <div class="group relative overflow-hidden rounded-xl border border-zinc-200">
                                <img src="{{ str_starts_with($image, 'http') ? $image : Storage::disk('public')->url($image) }}" alt="" class="aspect-square w-full object-cover">
                                <button type="button" wire:click="removeExistingImage({{ $index }})" class="absolute right-1.5 top-1.5 rounded-lg bg-white/95 p-1 text-red-600 opacity-0 shadow-sm transition group-hover:opacity-100">
                                    <x-ui.icon name="x" class="size-3.5" />
                                </button>
                                @if ($index === 0)
                                    <span class="absolute bottom-1.5 left-1.5 rounded bg-ink-900/80 px-1.5 py-0.5 text-[9px] font-bold uppercase text-white">Cover</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-4 rounded-xl border-2 border-dashed border-zinc-300 p-5 text-center">
                    <input id="images" type="file" wire:model="images" multiple accept=".jpg,.jpeg,.png,.webp" class="mx-auto block text-xs text-zinc-500">
                    <p class="mt-1 text-[11px] text-zinc-400" wire:loading wire:target="images">Uploading…</p>
                    @error('images.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror

                    @if ($images)
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($images as $index => $image)
                                <div class="group relative overflow-hidden rounded-lg border border-zinc-200">
                                    <img src="{{ $image->temporaryUrl() }}" alt="" class="aspect-square w-full object-cover">
                                    <button type="button" wire:click="removeNewImage({{ $index }})" class="absolute right-1 top-1 rounded bg-white/95 p-0.5 text-red-600">
                                        <x-ui.icon name="x" class="size-3" />
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Facilities</h2>
                <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($amenityOptions as $amenity)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-zinc-200 px-3 py-2 text-xs font-medium text-zinc-600 transition hover:border-brand-200">
                            <input type="checkbox" wire:model="amenities" value="{{ $amenity }}" class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                            {{ $amenity }}
                        </label>
                    @endforeach
                </div>
            </section>

            <section class="card p-6">
                <h2 class="section-title">Policies & times</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="field-label" for="check_in_time">Check-in from</label>
                        <input id="check_in_time" type="time" wire:model="check_in_time" class="field">
                    </div>
                    <div>
                        <label class="field-label" for="check_out_time">Check-out before</label>
                        <input id="check_out_time" type="time" wire:model="check_out_time" class="field">
                    </div>
                    <div>
                        <label class="field-label" for="free_cancellation_days">Free cancellation (days)</label>
                        <input id="free_cancellation_days" type="number" wire:model="free_cancellation_days" min="0" max="60" class="field">
                    </div>
                    <div class="sm:col-span-3">
                        <label class="field-label" for="house_rules">House rules</label>
                        <textarea id="house_rules" wire:model="house_rules" rows="3" class="field" placeholder="No smoking, quiet hours after 22:00..."></textarea>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="field-label" for="cancellation_policy">Cancellation policy</label>
                        <textarea id="cancellation_policy" wire:model="cancellation_policy" rows="3" class="field"></textarea>
                    </div>
                </div>
            </section>
        </div>

        <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
            <div class="card p-5">
                <h2 class="text-sm font-semibold text-ink-900">Visibility</h2>
                <label class="mt-3 flex items-center justify-between gap-3 rounded-xl bg-zinc-50 px-3 py-2.5">
                    <span class="text-xs font-medium text-zinc-600">Published to marketplace</span>
                    <input type="checkbox" wire:model="is_active" class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                </label>
                <p class="mt-2 text-[11px] leading-relaxed text-zinc-500">Hidden properties and their rooms cannot be booked by guests.</p>
            </div>

            <div class="card p-5">
                <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ $property?->exists ? 'Save changes' : 'Create property' }}</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
                <a href="{{ route('partner.properties.index') }}" class="btn-ghost mt-2 w-full">Cancel</a>
                @if ($property?->exists)
                    <a href="{{ route('properties.show', $property) }}" target="_blank" class="mt-2 block text-center text-xs font-semibold text-brand-700 hover:underline">Preview live page</a>
                @endif
            </div>
        </aside>
    </form>
</div>
