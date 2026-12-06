<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('__9bb029ed5ec43d25ab84363830a0c0b1')):
function __9bb029ed5ec43d25ab84363830a0c0b1($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
$__env = $__blaze->env;

if (($__data['attributes'] ?? null) instanceof \Illuminate\View\ComponentAttributeBag) { $__data = $__data + $__data['attributes']->all(); unset($__data['attributes']); }
extract($__slots, EXTR_SKIP); unset($__slots);
extract($__data, EXTR_SKIP);
$attributes = new \Livewire\Blaze\Runtime\BlazeAttributeBag($__attributes);
unset($__data, $__attributes);
ob_start();
?>


<div class="-mx-[.3125rem] my-[.3125rem] h-px" <?php echo e($attributes); ?> data-flux-menu-separator>
    <?php if (!function_exists('__92a268a031d2a0a776ba0b9b9096b53f')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/separator.blade.php'); } ?>
<?php $__componentData = ['class' => 'dark:bg-zinc-600!']; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php __92a268a031d2a0a776ba0b9b9096b53f($__blaze, $__componentData, ['class' => 'dark:bg-zinc-600!'], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
</div>
<?php
echo $__blaze->processPassthroughContent('ltrim', ltrim(ob_get_clean()));
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/menu/separator.blade.php ENDPATH**/ ?>