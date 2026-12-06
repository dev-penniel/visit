<?php # [BlazeVersion]:{v3} ?>
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'sidebar' => false,
]));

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

foreach (array_filter(([
    'sidebar' => false,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($sidebar): ?>
    <?php if (!function_exists('_8dd2568630646ba01b4a642046529d95')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/sidebar/brand.blade.php'); } ?>
<?php if (isset($__slots8dd2568630646ba01b4a642046529d95)) { $__slotsStack8dd2568630646ba01b4a642046529d95[] = $__slots8dd2568630646ba01b4a642046529d95; } ?>
<?php if (isset($__data8dd2568630646ba01b4a642046529d95)) { $__dataStack8dd2568630646ba01b4a642046529d95[] = $__data8dd2568630646ba01b4a642046529d95; } ?>
<?php $__data8dd2568630646ba01b4a642046529d95 = ['name' => config('app.name', 'Laravel'),'attributes' => $attributes]; ?>
<?php $__slots8dd2568630646ba01b4a642046529d95 = []; ?>
<?php $__blaze->pushData($__data8dd2568630646ba01b4a642046529d95); ?>
<?php ob_start(); ?>
         <?php ob_start(); ?>
            <?php if (isset($component)) { $__componentOriginal159d6670770cb479b1921cea6416c26c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal159d6670770cb479b1921cea6416c26c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.app-logo-icon','data' => ['class' => 'size-5 fill-current text-white dark:text-black']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-logo-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'size-5 fill-current text-white dark:text-black']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal159d6670770cb479b1921cea6416c26c)): ?>
<?php $attributes = $__attributesOriginal159d6670770cb479b1921cea6416c26c; ?>
<?php unset($__attributesOriginal159d6670770cb479b1921cea6416c26c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal159d6670770cb479b1921cea6416c26c)): ?>
<?php $component = $__componentOriginal159d6670770cb479b1921cea6416c26c; ?>
<?php unset($__componentOriginal159d6670770cb479b1921cea6416c26c); ?>
<?php endif; ?>
        <?php $__slots8dd2568630646ba01b4a642046529d95['logo'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), ['class' => 'flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground']); ?>
    <?php $__slots8dd2568630646ba01b4a642046529d95['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slots8dd2568630646ba01b4a642046529d95); ?>
<?php _8dd2568630646ba01b4a642046529d95($__blaze, $__data8dd2568630646ba01b4a642046529d95, $__blaze->mergeAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__data8dd2568630646ba01b4a642046529d95['name']), 'attributes' => $__data8dd2568630646ba01b4a642046529d95['attributes']]), $__slots8dd2568630646ba01b4a642046529d95, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack8dd2568630646ba01b4a642046529d95)) { $__slots8dd2568630646ba01b4a642046529d95 = array_pop($__slotsStack8dd2568630646ba01b4a642046529d95); } ?>
<?php if (! empty($__dataStack8dd2568630646ba01b4a642046529d95)) { $__data8dd2568630646ba01b4a642046529d95 = array_pop($__dataStack8dd2568630646ba01b4a642046529d95); } ?>
<?php $__blaze->popData(); ?>
<?php else: ?>
    <?php if (!function_exists('_091204e3edfafeb2d9ba06217ac62d27')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/brand.blade.php'); } ?>
<?php if (isset($__slots091204e3edfafeb2d9ba06217ac62d27)) { $__slotsStack091204e3edfafeb2d9ba06217ac62d27[] = $__slots091204e3edfafeb2d9ba06217ac62d27; } ?>
<?php if (isset($__data091204e3edfafeb2d9ba06217ac62d27)) { $__dataStack091204e3edfafeb2d9ba06217ac62d27[] = $__data091204e3edfafeb2d9ba06217ac62d27; } ?>
<?php $__data091204e3edfafeb2d9ba06217ac62d27 = ['name' => config('app.name', 'Laravel'),'attributes' => $attributes]; ?>
<?php $__slots091204e3edfafeb2d9ba06217ac62d27 = []; ?>
<?php $__blaze->pushData($__data091204e3edfafeb2d9ba06217ac62d27); ?>
<?php ob_start(); ?>
         <?php ob_start(); ?>
            <?php if (isset($component)) { $__componentOriginal159d6670770cb479b1921cea6416c26c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal159d6670770cb479b1921cea6416c26c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.app-logo-icon','data' => ['class' => 'size-5 fill-current text-white dark:text-black']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('app-logo-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'size-5 fill-current text-white dark:text-black']); ?>
<?php \Livewire\Features\SupportCompiledWireKeys\SupportCompiledWireKeys::processComponentKey($component); ?>

<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal159d6670770cb479b1921cea6416c26c)): ?>
<?php $attributes = $__attributesOriginal159d6670770cb479b1921cea6416c26c; ?>
<?php unset($__attributesOriginal159d6670770cb479b1921cea6416c26c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal159d6670770cb479b1921cea6416c26c)): ?>
<?php $component = $__componentOriginal159d6670770cb479b1921cea6416c26c; ?>
<?php unset($__componentOriginal159d6670770cb479b1921cea6416c26c); ?>
<?php endif; ?>
        <?php $__slots091204e3edfafeb2d9ba06217ac62d27['logo'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), ['class' => 'flex aspect-square size-8 items-center justify-center rounded-md bg-accent-content text-accent-foreground']); ?>
    <?php $__slots091204e3edfafeb2d9ba06217ac62d27['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slots091204e3edfafeb2d9ba06217ac62d27); ?>
<?php _091204e3edfafeb2d9ba06217ac62d27($__blaze, $__data091204e3edfafeb2d9ba06217ac62d27, $__blaze->mergeAttributes(['name' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__data091204e3edfafeb2d9ba06217ac62d27['name']), 'attributes' => $__data091204e3edfafeb2d9ba06217ac62d27['attributes']]), $__slots091204e3edfafeb2d9ba06217ac62d27, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack091204e3edfafeb2d9ba06217ac62d27)) { $__slots091204e3edfafeb2d9ba06217ac62d27 = array_pop($__slotsStack091204e3edfafeb2d9ba06217ac62d27); } ?>
<?php if (! empty($__dataStack091204e3edfafeb2d9ba06217ac62d27)) { $__data091204e3edfafeb2d9ba06217ac62d27 = array_pop($__dataStack091204e3edfafeb2d9ba06217ac62d27); } ?>
<?php $__blaze->popData(); ?>
<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
<?php /**PATH C:\Users\dev.penniel\Herd\bookings\resources\views/components/app-logo.blade.php ENDPATH**/ ?>