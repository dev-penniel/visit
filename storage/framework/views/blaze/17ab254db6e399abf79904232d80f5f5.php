<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('__416b730e69ac974fb8bf863b044a31d8')):
function __416b730e69ac974fb8bf863b044a31d8($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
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
    'name' => null,
    'variant' => null,
    'size' => null,
];
$name ??= $attributes['name'] ?? $__defaults['name']; unset($attributes['name']);
$variant ??= $attributes['variant'] ?? $__defaults['variant']; unset($attributes['variant']);
$size ??= $attributes['size'] ?? $__defaults['size']; unset($attributes['size']);
unset($__defaults);
?>

<?php
// We only want to show the name attribute on the checkbox if it has been set
// manually, but not if it has been set from the wire:model attribute...
$showName = isset($name);

if (! isset($name)) {
    $name = $attributes->whereStartsWith('wire:model')->first();
}

$classes = Flux::classes()
    ->add('block flex p-1')
    ->add('rounded-lg bg-zinc-800/5 dark:bg-white/10')
    ->add($size === 'sm' ? 'h-8 py-[3px] px-[3px]' : 'h-10 p-1')
    ->add($size === 'sm' ? '-my-px h-[calc(2rem+2px)]' : '')
    ;
?>

<?php if (!function_exists('__7af74949f4423467ec4c2e40f7f55669')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/with-field.blade.php'); } ?>
<?php if (isset($__slots7af74949f4423467ec4c2e40f7f55669)) { $__slotsStack7af74949f4423467ec4c2e40f7f55669[] = $__slots7af74949f4423467ec4c2e40f7f55669; } ?>
<?php if (isset($__data7af74949f4423467ec4c2e40f7f55669)) { $__dataStack7af74949f4423467ec4c2e40f7f55669[] = $__data7af74949f4423467ec4c2e40f7f55669; } ?>
<?php $__data7af74949f4423467ec4c2e40f7f55669 = ['attributes' => $attributes]; ?>
<?php $__slots7af74949f4423467ec4c2e40f7f55669 = []; ?>
<?php $__blaze->pushData($__data7af74949f4423467ec4c2e40f7f55669); ?>
<?php ob_start(); ?>
    <ui-radio-group <?php echo e($attributes->class($classes)); ?> <?php if($showName): ?> name="<?php echo e($name); ?>" <?php endif; ?> data-flux-radio-group-segmented>
        <?php echo e($slot); ?>

    </ui-radio-group>
<?php $__slots7af74949f4423467ec4c2e40f7f55669['slot'] = new \Illuminate\View\ComponentSlot($__blaze->processPassthroughContent('trim', trim(ob_get_clean())), []); ?>
<?php $__blaze->pushSlots($__slots7af74949f4423467ec4c2e40f7f55669); ?>
<?php __7af74949f4423467ec4c2e40f7f55669($__blaze, $__data7af74949f4423467ec4c2e40f7f55669, $__blaze->mergeAttributes(['attributes' => $__data7af74949f4423467ec4c2e40f7f55669['attributes']]), $__slots7af74949f4423467ec4c2e40f7f55669, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack7af74949f4423467ec4c2e40f7f55669)) { $__slots7af74949f4423467ec4c2e40f7f55669 = array_pop($__slotsStack7af74949f4423467ec4c2e40f7f55669); } ?>
<?php if (! empty($__dataStack7af74949f4423467ec4c2e40f7f55669)) { $__data7af74949f4423467ec4c2e40f7f55669 = array_pop($__dataStack7af74949f4423467ec4c2e40f7f55669); } ?>
<?php $__blaze->popData(); ?>
<?php
echo $__blaze->processPassthroughContent('ltrim', ltrim(ob_get_clean()));
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/radio/group/variants/segmented.blade.php ENDPATH**/ ?>