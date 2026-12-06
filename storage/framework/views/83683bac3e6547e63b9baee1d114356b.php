<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('_c64cb900628b8704483e18aeb0940176')):
function _c64cb900628b8704483e18aeb0940176($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
$__env = $__blaze->env;

if (($__data['attributes'] ?? null) instanceof \Illuminate\View\ComponentAttributeBag) { $__data = $__data + $__data['attributes']->all(); unset($__data['attributes']); }
extract($__slots, EXTR_SKIP); unset($__slots);
extract($__data, EXTR_SKIP);
$attributes = new \Livewire\Blaze\Runtime\BlazeAttributeBag($__attributes);
unset($__data, $__attributes);
ob_start();
?>


<?php
$__defaults = [
    'iconVariant' => 'mini',
    'size' => null,
];
$iconVariant ??= $attributes['icon-variant'] ?? $attributes['iconVariant'] ?? $__defaults['iconVariant']; unset($attributes['iconVariant'], $attributes['icon-variant']);
$size ??= $attributes['size'] ?? $__defaults['size']; unset($attributes['size']);
unset($__defaults);
?>

<?php
$attributes = $attributes->merge([
    'variant' => 'subtle',
    'class' => '-me-1',
    'square' => true,
    'size' => null,
]);
?>

<?php if (!function_exists('_f6cb1412ad5a42fd33271ffd3bfe0702')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/button/index.blade.php'); } ?>
<?php if (isset($__slotsf6cb1412ad5a42fd33271ffd3bfe0702)) { $__slotsStackf6cb1412ad5a42fd33271ffd3bfe0702[] = $__slotsf6cb1412ad5a42fd33271ffd3bfe0702; } ?>
<?php if (isset($__dataf6cb1412ad5a42fd33271ffd3bfe0702)) { $__dataStackf6cb1412ad5a42fd33271ffd3bfe0702[] = $__dataf6cb1412ad5a42fd33271ffd3bfe0702; } ?>
<?php $__dataf6cb1412ad5a42fd33271ffd3bfe0702 = ['attributes' => $attributes,'size' => $size === 'sm' || $size === 'xs' ? 'xs' : 'sm','xData' => 'fluxInputViewable','xOn:click' => 'toggle()','xBind:dataViewableOpen' => 'open','ariaLabel' => e(__('Toggle password visibility'))]; ?>
<?php $__slotsf6cb1412ad5a42fd33271ffd3bfe0702 = []; ?>
<?php $__blaze->pushData($__dataf6cb1412ad5a42fd33271ffd3bfe0702); ?>
<?php ob_start(); ?>
    <?php if (!function_exists('_07ced48e0b6aff7ed64ec98469eea9ec')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/icon/eye-slash.blade.php'); } ?>
<?php $__componentData = ['variant' => $iconVariant,'class' => 'hidden [[data-viewable-open]>&]:block']; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php _07ced48e0b6aff7ed64ec98469eea9ec($__blaze, $__componentData, ['variant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__componentData['variant']), 'class' => 'hidden [[data-viewable-open]>&]:block'], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
    <?php if (!function_exists('_28cbab4f089e486ddd5d09f3e52bc540')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/icon/eye.blade.php'); } ?>
<?php $__componentData = ['variant' => $iconVariant,'class' => 'block [[data-viewable-open]>&]:hidden']; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php _28cbab4f089e486ddd5d09f3e52bc540($__blaze, $__componentData, ['variant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__componentData['variant']), 'class' => 'block [[data-viewable-open]>&]:hidden'], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
<?php $__slotsf6cb1412ad5a42fd33271ffd3bfe0702['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slotsf6cb1412ad5a42fd33271ffd3bfe0702); ?>
<?php _f6cb1412ad5a42fd33271ffd3bfe0702($__blaze, $__dataf6cb1412ad5a42fd33271ffd3bfe0702, $__blaze->mergeAttributes(['attributes' => $__dataf6cb1412ad5a42fd33271ffd3bfe0702['attributes'], 'size' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__dataf6cb1412ad5a42fd33271ffd3bfe0702['size']), 'x-data' => 'fluxInputViewable', 'x-on:click' => 'toggle()', 'x-bind:data-viewable-open' => 'open', 'aria-label' => $__dataf6cb1412ad5a42fd33271ffd3bfe0702['ariaLabel']]), $__slotsf6cb1412ad5a42fd33271ffd3bfe0702, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackf6cb1412ad5a42fd33271ffd3bfe0702)) { $__slotsf6cb1412ad5a42fd33271ffd3bfe0702 = array_pop($__slotsStackf6cb1412ad5a42fd33271ffd3bfe0702); } ?>
<?php if (! empty($__dataStackf6cb1412ad5a42fd33271ffd3bfe0702)) { $__dataf6cb1412ad5a42fd33271ffd3bfe0702 = array_pop($__dataStackf6cb1412ad5a42fd33271ffd3bfe0702); } ?>
<?php $__blaze->popData(); ?>
<?php
echo ltrim(ob_get_clean());
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/input/viewable.blade.php ENDPATH**/ ?>