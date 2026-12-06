<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('_89cae05d689cc9f55f0433ae291da0e9')):
function _89cae05d689cc9f55f0433ae291da0e9($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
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
    'name' => null,
];
$name ??= $attributes['name'] ?? $__defaults['name']; unset($attributes['name']);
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
    ->add('flex size-[1.125rem] rounded-[.3rem] mt-px outline-offset-2')
    ;
?>

<?php if (!function_exists('_5469ee8cc77421d1cb358018e9fb3eae')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/with-inline-field.blade.php'); } ?>
<?php if (isset($__slots5469ee8cc77421d1cb358018e9fb3eae)) { $__slotsStack5469ee8cc77421d1cb358018e9fb3eae[] = $__slots5469ee8cc77421d1cb358018e9fb3eae; } ?>
<?php if (isset($__data5469ee8cc77421d1cb358018e9fb3eae)) { $__dataStack5469ee8cc77421d1cb358018e9fb3eae[] = $__data5469ee8cc77421d1cb358018e9fb3eae; } ?>
<?php $__data5469ee8cc77421d1cb358018e9fb3eae = ['attributes' => $attributes]; ?>
<?php $__slots5469ee8cc77421d1cb358018e9fb3eae = []; ?>
<?php $__blaze->pushData($__data5469ee8cc77421d1cb358018e9fb3eae); ?>
<?php ob_start(); ?>
    <ui-checkbox <?php echo e($attributes->class($classes)); ?> <?php if($showName): ?> name="<?php echo e($name); ?>" <?php endif; ?> data-flux-control data-flux-checkbox>
        <?php $blaze_memoized_key = \Livewire\Blaze\Memoizer\Memo::key("flux::checkbox.indicator", []); ?><?php if ($blaze_memoized_key !== null && \Livewire\Blaze\Memoizer\Memo::has($blaze_memoized_key)) : ?><?php echo \Livewire\Blaze\Memoizer\Memo::get($blaze_memoized_key); ?><?php else : ?><?php ob_start(); ?><?php if (!function_exists('_3cd970e3cc06a76d9529c8f3aef98940')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/checkbox/indicator.blade.php'); } ?>
<?php $__componentData = []; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php _3cd970e3cc06a76d9529c8f3aef98940($__blaze, $__componentData, [], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?><?php $blaze_memoized_html = ob_get_clean(); ?><?php if ($blaze_memoized_key !== null) { \Livewire\Blaze\Memoizer\Memo::put($blaze_memoized_key, $blaze_memoized_html); } ?><?php echo $blaze_memoized_html; ?><?php endif; ?>
    </ui-checkbox>
<?php $__slots5469ee8cc77421d1cb358018e9fb3eae['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slots5469ee8cc77421d1cb358018e9fb3eae); ?>
<?php _5469ee8cc77421d1cb358018e9fb3eae($__blaze, $__data5469ee8cc77421d1cb358018e9fb3eae, $__blaze->mergeAttributes(['attributes' => $__data5469ee8cc77421d1cb358018e9fb3eae['attributes']]), $__slots5469ee8cc77421d1cb358018e9fb3eae, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack5469ee8cc77421d1cb358018e9fb3eae)) { $__slots5469ee8cc77421d1cb358018e9fb3eae = array_pop($__slotsStack5469ee8cc77421d1cb358018e9fb3eae); } ?>
<?php if (! empty($__dataStack5469ee8cc77421d1cb358018e9fb3eae)) { $__data5469ee8cc77421d1cb358018e9fb3eae = array_pop($__dataStack5469ee8cc77421d1cb358018e9fb3eae); } ?>
<?php $__blaze->popData(); ?>
<?php
echo ltrim(ob_get_clean());
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/checkbox/variants/default.blade.php ENDPATH**/ ?>