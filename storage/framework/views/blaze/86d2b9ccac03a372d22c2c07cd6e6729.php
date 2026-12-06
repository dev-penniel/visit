<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('__e93160b260c187f4a45941359e2eb3fe')):
function __e93160b260c187f4a45941359e2eb3fe($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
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
    'length' => null,
    'private' => false,
];
$length ??= $attributes['length'] ?? $__defaults['length']; unset($attributes['length']);
$private ??= $attributes['private'] ?? $__defaults['private']; unset($attributes['private']);
unset($__defaults);
?>

<?php
    $classes = Flux::classes()
        ->add('flex items-center gap-2 isolate w-fit')
        ->add('[&_[data-flux-input-group]]:w-auto')
?>

<?php if (!function_exists('__7af74949f4423467ec4c2e40f7f55669')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/with-field.blade.php'); } ?>
<?php if (isset($__slots7af74949f4423467ec4c2e40f7f55669)) { $__slotsStack7af74949f4423467ec4c2e40f7f55669[] = $__slots7af74949f4423467ec4c2e40f7f55669; } ?>
<?php if (isset($__data7af74949f4423467ec4c2e40f7f55669)) { $__dataStack7af74949f4423467ec4c2e40f7f55669[] = $__data7af74949f4423467ec4c2e40f7f55669; } ?>
<?php $__data7af74949f4423467ec4c2e40f7f55669 = ['attributes' => $attributes]; ?>
<?php $__slots7af74949f4423467ec4c2e40f7f55669 = []; ?>
<?php $__blaze->pushData($__data7af74949f4423467ec4c2e40f7f55669); ?>
<?php ob_start(); ?>
    <ui-otp
        <?php echo e($attributes->class($classes)); ?>

        data-flux-otp
        data-flux-control
        role="group"
        data-flux-input-aria-label="<?php echo e(__('Character {current} of {total}')); ?>"
    >
        <?php if($slot->isEmpty() && $length): ?>
            <?php for($i = 0; $i < $length; $i++): ?>
                <?php if (!function_exists('__f0ed2c08c4f679807b94c6e8d406c698')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/otp/input.blade.php'); } ?>
<?php $__componentData = []; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php __f0ed2c08c4f679807b94c6e8d406c698($__blaze, $__componentData, [], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
            <?php endfor; ?>
        <?php else: ?>
            <?php echo e($slot); ?>

        <?php endif; ?>
    </ui-otp>
<?php $__slots7af74949f4423467ec4c2e40f7f55669['slot'] = new \Illuminate\View\ComponentSlot($__blaze->processPassthroughContent('trim', trim(ob_get_clean())), []); ?>
<?php $__blaze->pushSlots($__slots7af74949f4423467ec4c2e40f7f55669); ?>
<?php __7af74949f4423467ec4c2e40f7f55669($__blaze, $__data7af74949f4423467ec4c2e40f7f55669, $__blaze->mergeAttributes(['attributes' => $__data7af74949f4423467ec4c2e40f7f55669['attributes']]), $__slots7af74949f4423467ec4c2e40f7f55669, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack7af74949f4423467ec4c2e40f7f55669)) { $__slots7af74949f4423467ec4c2e40f7f55669 = array_pop($__slotsStack7af74949f4423467ec4c2e40f7f55669); } ?>
<?php if (! empty($__dataStack7af74949f4423467ec4c2e40f7f55669)) { $__data7af74949f4423467ec4c2e40f7f55669 = array_pop($__dataStack7af74949f4423467ec4c2e40f7f55669); } ?>
<?php $__blaze->popData(); ?><?php
echo $__blaze->processPassthroughContent('ltrim', ltrim(ob_get_clean()));
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/otp/index.blade.php ENDPATH**/ ?>