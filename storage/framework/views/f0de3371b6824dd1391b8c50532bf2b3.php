<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('_7af74949f4423467ec4c2e40f7f55669')):
function _7af74949f4423467ec4c2e40f7f55669($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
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
    'name',
    'descriptionTrailing',
    'description',
    'label',
    'badge',
]));
?>

<?php $descriptionTrailing = $descriptionTrailing ??= $attributes->pluck('description:trailing'); ?>

<?php
$__defaults = [
    'name' => $attributes->whereStartsWith('wire:model')->first(),
    'descriptionTrailing' => null,
    'description' => null,
    'label' => null,
    'badge' => null,
];
$name ??= $attributes['name'] ?? $__defaults['name']; unset($attributes['name']);
$descriptionTrailing ??= $attributes['description-trailing'] ?? $attributes['descriptionTrailing'] ?? $__defaults['descriptionTrailing']; unset($attributes['descriptionTrailing'], $attributes['description-trailing']);
$description ??= $attributes['description'] ?? $__defaults['description']; unset($attributes['description']);
$label ??= $attributes['label'] ?? $__defaults['label']; unset($attributes['label']);
$badge ??= $attributes['badge'] ?? $__defaults['badge']; unset($attributes['badge']);
unset($__defaults);
?>

<?php if (isset($label) || isset($description) || isset($descriptionTrailing)): ?>
    <?php

        $fieldAttributes = Flux::attributesAfter('field:', $attributes, []);
        $labelAttributes = Flux::attributesAfter('label:', $attributes, ['badge' => $badge]);
        $descriptionAttributes = Flux::attributesAfter('description:', $attributes, []);
        $errorAttributes = Flux::attributesAfter('error:', $attributes, ['name' => $name]);
    ?>
    <?php if (!function_exists('_f6662b4782b5048ed919d316b6c54b00')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/field.blade.php'); } ?>
<?php if (isset($__slotsf6662b4782b5048ed919d316b6c54b00)) { $__slotsStackf6662b4782b5048ed919d316b6c54b00[] = $__slotsf6662b4782b5048ed919d316b6c54b00; } ?>
<?php if (isset($__dataf6662b4782b5048ed919d316b6c54b00)) { $__dataStackf6662b4782b5048ed919d316b6c54b00[] = $__dataf6662b4782b5048ed919d316b6c54b00; } ?>
<?php $__dataf6662b4782b5048ed919d316b6c54b00 = ['attributes' => $fieldAttributes]; ?>
<?php $__slotsf6662b4782b5048ed919d316b6c54b00 = []; ?>
<?php $__blaze->pushData($__dataf6662b4782b5048ed919d316b6c54b00); ?>
<?php ob_start(); ?>
        <?php if (isset($label)): ?>
            <?php if (!function_exists('_c53499267782315dee62d0758926d447')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/label.blade.php'); } ?>
<?php if (isset($__slotsc53499267782315dee62d0758926d447)) { $__slotsStackc53499267782315dee62d0758926d447[] = $__slotsc53499267782315dee62d0758926d447; } ?>
<?php if (isset($__datac53499267782315dee62d0758926d447)) { $__dataStackc53499267782315dee62d0758926d447[] = $__datac53499267782315dee62d0758926d447; } ?>
<?php $__datac53499267782315dee62d0758926d447 = ['attributes' => $labelAttributes]; ?>
<?php $__slotsc53499267782315dee62d0758926d447 = []; ?>
<?php $__blaze->pushData($__datac53499267782315dee62d0758926d447); ?>
<?php ob_start(); ?><?php echo e($label); ?><?php $__slotsc53499267782315dee62d0758926d447['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slotsc53499267782315dee62d0758926d447); ?>
<?php _c53499267782315dee62d0758926d447($__blaze, $__datac53499267782315dee62d0758926d447, $__blaze->mergeAttributes(['attributes' => $__datac53499267782315dee62d0758926d447['attributes']]), $__slotsc53499267782315dee62d0758926d447, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackc53499267782315dee62d0758926d447)) { $__slotsc53499267782315dee62d0758926d447 = array_pop($__slotsStackc53499267782315dee62d0758926d447); } ?>
<?php if (! empty($__dataStackc53499267782315dee62d0758926d447)) { $__datac53499267782315dee62d0758926d447 = array_pop($__dataStackc53499267782315dee62d0758926d447); } ?>
<?php $__blaze->popData(); ?>
        <?php endif; ?>

        <?php if (isset($description)): ?>
            <?php if (!function_exists('_f93e77105458026e25db7944012743fd')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/description.blade.php'); } ?>
<?php if (isset($__slotsf93e77105458026e25db7944012743fd)) { $__slotsStackf93e77105458026e25db7944012743fd[] = $__slotsf93e77105458026e25db7944012743fd; } ?>
<?php if (isset($__dataf93e77105458026e25db7944012743fd)) { $__dataStackf93e77105458026e25db7944012743fd[] = $__dataf93e77105458026e25db7944012743fd; } ?>
<?php $__dataf93e77105458026e25db7944012743fd = ['attributes' => $descriptionAttributes]; ?>
<?php $__slotsf93e77105458026e25db7944012743fd = []; ?>
<?php $__blaze->pushData($__dataf93e77105458026e25db7944012743fd); ?>
<?php ob_start(); ?><?php echo e($description); ?><?php $__slotsf93e77105458026e25db7944012743fd['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slotsf93e77105458026e25db7944012743fd); ?>
<?php _f93e77105458026e25db7944012743fd($__blaze, $__dataf93e77105458026e25db7944012743fd, $__blaze->mergeAttributes(['attributes' => $__dataf93e77105458026e25db7944012743fd['attributes']]), $__slotsf93e77105458026e25db7944012743fd, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackf93e77105458026e25db7944012743fd)) { $__slotsf93e77105458026e25db7944012743fd = array_pop($__slotsStackf93e77105458026e25db7944012743fd); } ?>
<?php if (! empty($__dataStackf93e77105458026e25db7944012743fd)) { $__dataf93e77105458026e25db7944012743fd = array_pop($__dataStackf93e77105458026e25db7944012743fd); } ?>
<?php $__blaze->popData(); ?>
        <?php endif; ?>

        <?php echo e($slot); ?>


        
        <?php $__getScope = fn($scope = []) => $scope; ?><?php if (isset($scope)) $__scope = $scope; ?><?php $scope = $__getScope(scope: ['attributes' => $errorAttributes->getAttributes()]); ?>
        <?php if (!function_exists('_315259e91dc37576af1a7abb2dc33431')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/error.blade.php'); } ?>
<?php $__componentData = ['attributes' => new \Illuminate\View\ComponentAttributeBag($scope['attributes'])]; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php _315259e91dc37576af1a7abb2dc33431($__blaze, $__componentData, $__blaze->mergeAttributes(['attributes' => $__componentData['attributes']]), [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
        <?php if (isset($__scope)) { $scope = $__scope; unset($__scope); } ?>

        <?php if (isset($descriptionTrailing)): ?>
            <?php if (!function_exists('_f93e77105458026e25db7944012743fd')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/description.blade.php'); } ?>
<?php if (isset($__slotsf93e77105458026e25db7944012743fd)) { $__slotsStackf93e77105458026e25db7944012743fd[] = $__slotsf93e77105458026e25db7944012743fd; } ?>
<?php if (isset($__dataf93e77105458026e25db7944012743fd)) { $__dataStackf93e77105458026e25db7944012743fd[] = $__dataf93e77105458026e25db7944012743fd; } ?>
<?php $__dataf93e77105458026e25db7944012743fd = ['attributes' => $descriptionAttributes]; ?>
<?php $__slotsf93e77105458026e25db7944012743fd = []; ?>
<?php $__blaze->pushData($__dataf93e77105458026e25db7944012743fd); ?>
<?php ob_start(); ?><?php echo e($descriptionTrailing); ?><?php $__slotsf93e77105458026e25db7944012743fd['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slotsf93e77105458026e25db7944012743fd); ?>
<?php _f93e77105458026e25db7944012743fd($__blaze, $__dataf93e77105458026e25db7944012743fd, $__blaze->mergeAttributes(['attributes' => $__dataf93e77105458026e25db7944012743fd['attributes']]), $__slotsf93e77105458026e25db7944012743fd, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackf93e77105458026e25db7944012743fd)) { $__slotsf93e77105458026e25db7944012743fd = array_pop($__slotsStackf93e77105458026e25db7944012743fd); } ?>
<?php if (! empty($__dataStackf93e77105458026e25db7944012743fd)) { $__dataf93e77105458026e25db7944012743fd = array_pop($__dataStackf93e77105458026e25db7944012743fd); } ?>
<?php $__blaze->popData(); ?>
        <?php endif; ?>
    <?php $__slotsf6662b4782b5048ed919d316b6c54b00['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slotsf6662b4782b5048ed919d316b6c54b00); ?>
<?php _f6662b4782b5048ed919d316b6c54b00($__blaze, $__dataf6662b4782b5048ed919d316b6c54b00, $__blaze->mergeAttributes(['attributes' => $__dataf6662b4782b5048ed919d316b6c54b00['attributes']]), $__slotsf6662b4782b5048ed919d316b6c54b00, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackf6662b4782b5048ed919d316b6c54b00)) { $__slotsf6662b4782b5048ed919d316b6c54b00 = array_pop($__slotsStackf6662b4782b5048ed919d316b6c54b00); } ?>
<?php if (! empty($__dataStackf6662b4782b5048ed919d316b6c54b00)) { $__dataf6662b4782b5048ed919d316b6c54b00 = array_pop($__dataStackf6662b4782b5048ed919d316b6c54b00); } ?>
<?php $__blaze->popData(); ?>
<?php else: ?>
    <?php echo e($slot); ?>

<?php endif; ?>
<?php
echo ltrim(ob_get_clean());
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/with-field.blade.php ENDPATH**/ ?>