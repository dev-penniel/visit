<?php # [BlazeVersion]:{v3} ?>
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['href' => null]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['href' => null]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<span <?php echo e($attributes->merge(['class' => 'flex size-9 items-center justify-center rounded-xl bg-brand-600 text-white'])); ?>>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($href): ?>
        <a href="<?php echo e($href); ?>" class="flex size-full items-center justify-center" aria-label="<?php echo e(config('app.name')); ?>">
            <svg viewBox="0 0 32 32" fill="none" class="size-5">
                <path d="M4 24V13.5a2 2 0 0 1 1-1.73l10-5.77a2 2 0 0 1 2 0l10 5.77a2 2 0 0 1 1 1.73V24a2 2 0 0 1-2 2h-5v-7h-6v7H6a2 2 0 0 1-2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
            </svg>
        </a>
    <?php else: ?>
        <svg viewBox="0 0 32 32" fill="none" class="size-5">
            <path d="M4 24V13.5a2 2 0 0 1 1-1.73l10-5.77a2 2 0 0 1 2 0l10 5.77a2 2 0 0 1 1 1.73V24a2 2 0 0 1-2 2h-5v-7h-6v7H6a2 2 0 0 1-2-2Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
        </svg>
    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
</span>
<?php /**PATH C:\Users\dev.penniel\Herd\bookings\resources\views/components/brand-mark.blade.php ENDPATH**/ ?>