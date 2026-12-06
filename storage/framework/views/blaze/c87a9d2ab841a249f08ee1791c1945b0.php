<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('__c39881e2c92fc894a4c44946cf0eb149')):
function __c39881e2c92fc894a4c44946cf0eb149($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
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
$__defaults = [
    'interactive' => null,
    'position' => 'top',
    'align' => 'center',
    'content' => null,
    'kbd' => null,
    'toggleable' => null,
];
$interactive ??= $attributes['interactive'] ?? $__defaults['interactive']; unset($attributes['interactive']);
$position ??= $attributes['position'] ?? $__defaults['position']; unset($attributes['position']);
$align ??= $attributes['align'] ?? $__defaults['align']; unset($attributes['align']);
$content ??= $attributes['content'] ?? $__defaults['content']; unset($attributes['content']);
$kbd ??= $attributes['kbd'] ?? $__defaults['kbd']; unset($attributes['kbd']);
$toggleable ??= $attributes['toggleable'] ?? $__defaults['toggleable']; unset($attributes['toggleable']);
unset($__defaults);
?>

<?php
// Support adding the .self modifier to the wire:model directive...
if (($wireModel = $attributes->wire('model')) && $wireModel->directive && ! $wireModel->hasModifier('self')) {
    unset($attributes[$wireModel->directive]);

    $wireModel->directive .= '.self';

    $attributes = $attributes->merge([$wireModel->directive => $wireModel->value]);
}
?>

<?php if ($toggleable): ?>
    <ui-dropdown position="<?php echo e($position); ?> <?php echo e($align); ?>" <?php echo e($attributes); ?> data-flux-tooltip>
        <?php echo e($slot); ?>


        <?php if ($content !== null): ?>
            <?php if (!function_exists('__65467032f51f164ffcb2d88ca47963f8')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/tooltip/content.blade.php'); } ?>
<?php if (isset($__slots65467032f51f164ffcb2d88ca47963f8)) { $__slotsStack65467032f51f164ffcb2d88ca47963f8[] = $__slots65467032f51f164ffcb2d88ca47963f8; } ?>
<?php if (isset($__data65467032f51f164ffcb2d88ca47963f8)) { $__dataStack65467032f51f164ffcb2d88ca47963f8[] = $__data65467032f51f164ffcb2d88ca47963f8; } ?>
<?php $__data65467032f51f164ffcb2d88ca47963f8 = ['kbd' => $kbd]; ?>
<?php $__slots65467032f51f164ffcb2d88ca47963f8 = []; ?>
<?php $__blaze->pushData($__data65467032f51f164ffcb2d88ca47963f8); ?>
<?php ob_start(); ?><?php echo e($content); ?><?php $__slots65467032f51f164ffcb2d88ca47963f8['slot'] = new \Illuminate\View\ComponentSlot($__blaze->processPassthroughContent('trim', trim(ob_get_clean())), []); ?>
<?php $__blaze->pushSlots($__slots65467032f51f164ffcb2d88ca47963f8); ?>
<?php __65467032f51f164ffcb2d88ca47963f8($__blaze, $__data65467032f51f164ffcb2d88ca47963f8, ['kbd' => \Livewire\Blaze\Runtime\BlazeRuntime::sanitizeFoldedAttribute($__data65467032f51f164ffcb2d88ca47963f8['kbd'])], $__slots65467032f51f164ffcb2d88ca47963f8, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack65467032f51f164ffcb2d88ca47963f8)) { $__slots65467032f51f164ffcb2d88ca47963f8 = array_pop($__slotsStack65467032f51f164ffcb2d88ca47963f8); } ?>
<?php if (! empty($__dataStack65467032f51f164ffcb2d88ca47963f8)) { $__data65467032f51f164ffcb2d88ca47963f8 = array_pop($__dataStack65467032f51f164ffcb2d88ca47963f8); } ?>
<?php $__blaze->popData(); ?>
        <?php endif; ?>
    </ui-dropdown>
<?php else: ?>
    <ui-tooltip position="<?php echo e($position); ?> <?php echo e($align); ?>" <?php echo e($attributes); ?> data-flux-tooltip <?php if($interactive): ?> interactive <?php endif; ?>>
        <?php echo e($slot); ?>


        <?php if ($content !== null): ?>
            <?php if (!function_exists('__65467032f51f164ffcb2d88ca47963f8')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/tooltip/content.blade.php'); } ?>
<?php if (isset($__slots65467032f51f164ffcb2d88ca47963f8)) { $__slotsStack65467032f51f164ffcb2d88ca47963f8[] = $__slots65467032f51f164ffcb2d88ca47963f8; } ?>
<?php if (isset($__data65467032f51f164ffcb2d88ca47963f8)) { $__dataStack65467032f51f164ffcb2d88ca47963f8[] = $__data65467032f51f164ffcb2d88ca47963f8; } ?>
<?php $__data65467032f51f164ffcb2d88ca47963f8 = ['kbd' => $kbd]; ?>
<?php $__slots65467032f51f164ffcb2d88ca47963f8 = []; ?>
<?php $__blaze->pushData($__data65467032f51f164ffcb2d88ca47963f8); ?>
<?php ob_start(); ?><?php echo e($content); ?><?php $__slots65467032f51f164ffcb2d88ca47963f8['slot'] = new \Illuminate\View\ComponentSlot($__blaze->processPassthroughContent('trim', trim(ob_get_clean())), []); ?>
<?php $__blaze->pushSlots($__slots65467032f51f164ffcb2d88ca47963f8); ?>
<?php __65467032f51f164ffcb2d88ca47963f8($__blaze, $__data65467032f51f164ffcb2d88ca47963f8, ['kbd' => \Livewire\Blaze\Runtime\BlazeRuntime::sanitizeFoldedAttribute($__data65467032f51f164ffcb2d88ca47963f8['kbd'])], $__slots65467032f51f164ffcb2d88ca47963f8, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack65467032f51f164ffcb2d88ca47963f8)) { $__slots65467032f51f164ffcb2d88ca47963f8 = array_pop($__slotsStack65467032f51f164ffcb2d88ca47963f8); } ?>
<?php if (! empty($__dataStack65467032f51f164ffcb2d88ca47963f8)) { $__data65467032f51f164ffcb2d88ca47963f8 = array_pop($__dataStack65467032f51f164ffcb2d88ca47963f8); } ?>
<?php $__blaze->popData(); ?>
        <?php endif; ?>
    </ui-tooltip>
<?php endif; ?>
<?php
echo $__blaze->processPassthroughContent('ltrim', ltrim(ob_get_clean()));
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/tooltip/index.blade.php ENDPATH**/ ?>