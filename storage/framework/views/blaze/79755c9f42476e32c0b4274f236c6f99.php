<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('__08791af3b5a9fcc16d0e48cc117cef10')):
function __08791af3b5a9fcc16d0e48cc117cef10($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
$__env = $__blaze->env;
$__slots['slot'] ??= new \Illuminate\View\ComponentSlot('');
if (($__data['attributes'] ?? null) instanceof \Illuminate\View\ComponentAttributeBag) { $__data = $__data + $__data['attributes']->all(); unset($__data['attributes']); }
extract($__slots, EXTR_SKIP); unset($__slots);
extract($__data, EXTR_SKIP);
$attributes = new \Livewire\Blaze\Runtime\BlazeAttributeBag($__attributes);
unset($__data, $__attributes);
ob_start();
?>


<?php
extract(Flux::forwardedAttributes($attributes, [
    'tooltipPosition',
    'tooltipKbd',
    'tooltip',
]));
?>

<?php $tooltipPosition = $tooltipPosition ??= $attributes->pluck('tooltip:position'); ?>
<?php $tooltipKbd = $tooltipKbd ??= $attributes->pluck('tooltip:kbd'); ?>
<?php $tooltip = $tooltip ??= $attributes->pluck('tooltip'); ?>

<?php
$__defaults = [
    'tooltipPosition' => 'top',
    'tooltipKbd' => null,
    'tooltip' => null,
];
$tooltipPosition ??= $attributes['tooltip-position'] ?? $attributes['tooltipPosition'] ?? $__defaults['tooltipPosition']; unset($attributes['tooltipPosition'], $attributes['tooltip-position']);
$tooltipKbd ??= $attributes['tooltip-kbd'] ?? $attributes['tooltipKbd'] ?? $__defaults['tooltipKbd']; unset($attributes['tooltipKbd'], $attributes['tooltip-kbd']);
$tooltip ??= $attributes['tooltip'] ?? $__defaults['tooltip']; unset($attributes['tooltip']);
unset($__defaults);
?>

<?php if ($tooltip): ?>
    <?php if (!function_exists('__c39881e2c92fc894a4c44946cf0eb149')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/tooltip/index.blade.php'); } ?>
<?php if (isset($__slotsc39881e2c92fc894a4c44946cf0eb149)) { $__slotsStackc39881e2c92fc894a4c44946cf0eb149[] = $__slotsc39881e2c92fc894a4c44946cf0eb149; } ?>
<?php if (isset($__datac39881e2c92fc894a4c44946cf0eb149)) { $__dataStackc39881e2c92fc894a4c44946cf0eb149[] = $__datac39881e2c92fc894a4c44946cf0eb149; } ?>
<?php $__datac39881e2c92fc894a4c44946cf0eb149 = ['class' => 'inline-flex','content' => $tooltip,'position' => $tooltipPosition,'kbd' => $tooltipKbd]; ?>
<?php $__slotsc39881e2c92fc894a4c44946cf0eb149 = []; ?>
<?php $__blaze->pushData($__datac39881e2c92fc894a4c44946cf0eb149); ?>
<?php ob_start(); ?>
        <?php echo e($slot); ?>

    <?php $__slotsc39881e2c92fc894a4c44946cf0eb149['slot'] = new \Illuminate\View\ComponentSlot($__blaze->processPassthroughContent('trim', trim(ob_get_clean())), []); ?>
<?php $__blaze->pushSlots($__slotsc39881e2c92fc894a4c44946cf0eb149); ?>
<?php __c39881e2c92fc894a4c44946cf0eb149($__blaze, $__datac39881e2c92fc894a4c44946cf0eb149, ['class' => 'inline-flex', 'content' => \Livewire\Blaze\Runtime\BlazeRuntime::sanitizeFoldedAttribute($__datac39881e2c92fc894a4c44946cf0eb149['content']), 'position' => \Livewire\Blaze\Runtime\BlazeRuntime::sanitizeFoldedAttribute($__datac39881e2c92fc894a4c44946cf0eb149['position']), 'kbd' => \Livewire\Blaze\Runtime\BlazeRuntime::sanitizeFoldedAttribute($__datac39881e2c92fc894a4c44946cf0eb149['kbd'])], $__slotsc39881e2c92fc894a4c44946cf0eb149, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackc39881e2c92fc894a4c44946cf0eb149)) { $__slotsc39881e2c92fc894a4c44946cf0eb149 = array_pop($__slotsStackc39881e2c92fc894a4c44946cf0eb149); } ?>
<?php if (! empty($__dataStackc39881e2c92fc894a4c44946cf0eb149)) { $__datac39881e2c92fc894a4c44946cf0eb149 = array_pop($__dataStackc39881e2c92fc894a4c44946cf0eb149); } ?>
<?php $__blaze->popData(); ?>
<?php else: ?>
    <?php echo e($slot); ?>

<?php endif; ?>
<?php
echo $__blaze->processPassthroughContent('ltrim', ltrim(ob_get_clean()));
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/with-tooltip.blade.php ENDPATH**/ ?>