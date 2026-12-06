<?php # [BlazeVersion]:{v3} ?>
<?php
use App\Enums\BookingStatus;
use App\Enums\PropertyType;
use App\Models\Property;
use App\Services\AvailabilityService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
?>

<div>
    <div class="border-b border-zinc-200 bg-white">
        <div class="shell py-4">
            <form wire:submit.prevent class="grid gap-2.5 lg:grid-cols-[1.4fr_1fr_1fr_auto_auto]">
                <div class="relative">
                    <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'map-pin','class' => 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'map-pin','class' => 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
                    <input type="text" wire:model.live.debounce.400ms="destination" placeholder="City, country or property" class="field pl-9" aria-label="Destination">
                </div>
                <input type="date" wire:model.live="check_in" min="<?php echo e(now()->toDateString()); ?>" class="field" aria-label="Check-in">
                <input type="date" wire:model.live="check_out" min="<?php echo e(now()->addDay()->toDateString()); ?>" class="field" aria-label="Check-out">
                <select wire:model.live="guests" class="field lg:w-28" aria-label="Guests">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = range(1, 8); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $count): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <option value="<?php echo e($count); ?>"><?php echo e($count); ?> <?php echo e(Str::plural('guest', $count)); ?></option>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                </select>
                <button type="button" wire:click="clearFilters" class="btn-ghost">Reset</button>
            </form>
        </div>
    </div>

    <div class="shell py-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-widest text-brand-700"><?php echo e(Carbon::parse($check_in)->format('d M')); ?> — <?php echo e(Carbon::parse($check_out)->format('d M Y')); ?></p>
                <h1 class="mt-1 font-serif text-3xl text-ink-900"><?php echo e($this->pageTitle()); ?></h1>
                <p class="mt-1 text-sm text-zinc-500">
                    <?php echo e($this->results->total()); ?> <?php echo e(Str::plural('property', $this->results->total())); ?> available for <?php echo e($guests); ?> <?php echo e(Str::plural('guest', $guests)); ?>

                </p>
            </div>

            <label class="flex items-center gap-2 text-xs font-medium text-zinc-500">
                Sort by
                <select wire:model.live="sort" class="field w-auto py-2">
                    <option value="recommended">Recommended</option>
                    <option value="price_low">Price: low to high</option>
                    <option value="price_high">Price: high to low</option>
                    <option value="rating">Guest rating</option>
                    <option value="newest">Newest</option>
                </select>
            </label>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[260px_1fr]">
            <aside class="space-y-4">
                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-ink-900">Filters</h2>
                        <button type="button" wire:click="clearFilters" class="text-xs font-semibold text-brand-700 hover:underline">Clear</button>
                    </div>

                    <div class="mt-5">
                        <p class="field-label">Property type</p>
                        <div class="space-y-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->propertyTypes(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $type): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-zinc-600">
                                    <input type="checkbox" wire:click="toggleType('<?php echo e($type->value); ?>')" <?php if(in_array($type->value, $types, true)): echo 'checked'; endif; ?>
                                           class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                                    <span><?php echo e($type->label()); ?></span>
                                </label>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-5 border-t border-zinc-100 pt-4">
                        <div class="flex items-center justify-between">
                            <p class="field-label mb-0">Max price / night</p>
                            <span class="text-xs font-bold text-ink-900"><?php echo e(money($max_price)); ?></span>
                        </div>
                        <input type="range" min="50" max="1000" step="25" wire:model.live="max_price" class="mt-2 w-full accent-brand-600">
                        <div class="mt-1 flex justify-between text-[10px] text-zinc-400"><span>$50</span><span>$1,000+</span></div>
                    </div>

                    <div class="mt-5 border-t border-zinc-100 pt-4">
                        <p class="field-label">Facilities</p>
                        <div class="space-y-2">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = $this->amenityOptions(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $amenity): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-zinc-600">
                                    <input type="checkbox" wire:click="toggleAmenity('<?php echo e($amenity); ?>')" <?php if(in_array($amenity, $amenities, true)): echo 'checked'; endif; ?>
                                           class="size-4 rounded border-zinc-300 text-brand-600 focus:ring-brand-500">
                                    <span><?php echo e($amenity); ?></span>
                                </label>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-brand-900 p-5 text-white">
                    <p class="text-xs font-bold uppercase tracking-widest text-brand-200">Need a hand?</p>
                    <p class="mt-2 text-sm leading-relaxed text-white/80">Our stay specialists can help you choose the right property for your group.</p>
                    <a href="mailto:hello@bookstay.test" class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-white underline underline-offset-4">
                        hello@bookstay.test
                    </a>
                </div>
            </aside>

            <div>
                <div class="space-y-4">
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__empty_1 = true; $__currentLoopData = $this->results; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $property): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                        <article class="card group flex flex-col overflow-hidden sm:flex-row">
                            <a href="<?php echo e(route('properties.show', $property)); ?>" class="relative block shrink-0 overflow-hidden bg-zinc-100 sm:w-72">
                                <img src="<?php echo e($property->coverImage()); ?>" alt="<?php echo e($property->name); ?>"
                                     class="h-48 w-full object-cover transition duration-500 group-hover:scale-[1.03] sm:h-full" loading="lazy" onerror="this.style.display='none'">
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($property->is_featured): ?>
                                    <span class="absolute left-3 top-3 rounded-full bg-sand-500 px-2 py-1 text-[10px] font-bold uppercase tracking-wide text-white">Featured</span>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </a>

                            <div class="flex flex-1 flex-col gap-3 p-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <p class="text-[11px] font-semibold uppercase tracking-wider text-brand-700"><?php echo e($property->type->label()); ?></p>
                                        <a href="<?php echo e(route('properties.show', $property)); ?>" class="mt-0.5 block text-lg font-semibold tracking-tight text-ink-900 hover:text-brand-700"><?php echo e($property->name); ?></a>
                                        <p class="mt-1 flex items-center gap-1 text-xs text-zinc-500">
                                            <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'map-pin','class' => 'size-3.5 text-zinc-400']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'map-pin','class' => 'size-3.5 text-zinc-400']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
                                            <?php echo e($property->locationLabel()); ?>

                                        </p>
                                    </div>

                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($property->rating): ?>
                                        <div class="text-right">
                                            <span class="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-1 text-sm font-bold text-brand-800">
                                                <?php echo e(number_format((float) $property->rating, 1)); ?>

                                                <?php if (isset($component)) { $__componentOriginal56804098dcf376a0e2227cb77b6cd00a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.icon','data' => ['name' => 'star','class' => 'size-3.5 text-sand-500']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'star','class' => 'size-3.5 text-sand-500']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $attributes = $__attributesOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__attributesOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a)): ?>
<?php $component = $__componentOriginal56804098dcf376a0e2227cb77b6cd00a; ?>
<?php unset($__componentOriginal56804098dcf376a0e2227cb77b6cd00a); ?>
<?php endif; ?>
                                            </span>
                                            <p class="mt-1 text-[10px] text-zinc-400"><?php echo e(number_format($property->reviews_count)); ?> reviews</p>
                                        </div>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </div>

                                <p class="line-clamp-2 text-xs leading-relaxed text-zinc-500"><?php echo e(Str::limit(strip_tags($property->description), 180)); ?></p>

                                <div class="flex flex-wrap gap-1.5">
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::openLoop(); ?><?php endif; ?><?php $__currentLoopData = array_slice($property->amenities ?? [], 0, 4); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $amenity): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::startLoopIteration(); ?><?php endif; ?>
                                        <span class="rounded-md bg-zinc-100 px-2 py-1 text-[11px] font-medium text-zinc-600"><?php echo e($amenity); ?></span>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                                </div>

                                <div class="mt-auto flex flex-wrap items-end justify-between gap-3 border-t border-zinc-100 pt-3">
                                    <p class="text-xs text-emerald-700">
                                        <span class="font-semibold"><?php echo e($property->available_rooms); ?></span>
                                        <?php echo e(Str::plural('room', $property->available_rooms)); ?> left for your dates
                                    </p>
                                    <div class="flex items-center gap-3">
                                        <p class="text-right">
                                            <span class="block text-[10px] uppercase tracking-wide text-zinc-400">from</span>
                                            <span class="text-lg font-bold text-ink-900"><?php echo e(money($property->from_price ?? $property->nightlyRateFrom(), $property->business)); ?></span>
                                            <span class="text-[11px] text-zinc-500">/ night</span>
                                        </p>
                                        <a href="<?php echo e(route('properties.show', ['property' => $property, 'check_in' => $check_in, 'check_out' => $check_out, 'guests' => $guests])); ?>" class="btn-primary btn-sm">View rooms</a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::endLoop(); ?><?php endif; ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::closeLoop(); ?><?php endif; ?>
                        <?php if (isset($component)) { $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.ui.empty','data' => ['title' => 'No stays match those filters','description' => 'Try widening your dates, increasing the price range or removing a facility filter.','icon' => 'search']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('ui.empty'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['title' => 'No stays match those filters','description' => 'Try widening your dates, increasing the price range or removing a facility filter.','icon' => 'search']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

                            <button type="button" wire:click="clearFilters" class="btn-primary">Clear filters</button>
                         <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756)): ?>
<?php $attributes = $__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756; ?>
<?php unset($__attributesOriginal0d34c8741b1a71c3623a1c9c1f10e756); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756)): ?>
<?php $component = $__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756; ?>
<?php unset($__componentOriginal0d34c8741b1a71c3623a1c9c1f10e756); ?>
<?php endif; ?>
                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                </div>

                <?php echo e($this->results->links('partials.pagination')); ?>

            </div>
        </div>
    </div>
</div><?php /**PATH C:\Users\dev.penniel\Herd\bookings\storage\framework\views/livewire/views/dffff082.blade.php ENDPATH**/ ?>