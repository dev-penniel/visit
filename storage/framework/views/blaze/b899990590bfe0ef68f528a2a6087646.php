<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('__3cd970e3cc06a76d9529c8f3aef98940')):
function __3cd970e3cc06a76d9529c8f3aef98940($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
$__env = $__blaze->env;

if (($__data['attributes'] ?? null) instanceof \Illuminate\View\ComponentAttributeBag) { $__data = $__data + $__data['attributes']->all(); unset($__data['attributes']); }
extract($__slots, EXTR_SKIP); unset($__slots);
extract($__data, EXTR_SKIP);
$attributes = new \Livewire\Blaze\Runtime\BlazeAttributeBag($__attributes);
unset($__data, $__attributes);
ob_start();
?>


<?php
$classes = Flux::classes()
    ->add('shrink-0 size-[1.125rem] rounded-[.3rem] flex justify-center items-center')
    ->add('text-sm text-zinc-700 dark:text-zinc-800')
    ->add('shadow-xs [ui-checkbox[disabled]_&]:opacity-75 [ui-checkbox[data-checked][disabled]_&]:opacity-50 [ui-checkbox[disabled]_&]:shadow-none [ui-checkbox[data-checked]_&]:shadow-none [ui-checkbox[data-indeterminate]_&]:shadow-none')
    ->add('[ui-checkbox[data-checked]:not([data-indeterminate])_&>svg:first-child]:block [ui-checkbox[data-indeterminate]_&>svg:last-child]:block')
    ->add([
        'border',
        'border-zinc-300 dark:border-white/10',
        '[ui-checkbox[disabled]_&]:border-zinc-200 dark:[ui-checkbox[disabled]_&]:border-white/5',
        '[ui-checkbox[data-checked]_&]:border-transparent [ui-checkbox[data-indeterminate]_&]:border-transparent',
        '[ui-checkbox[disabled][data-checked]_&]:border-transparent [ui-checkbox[disabled][data-indeterminate]_&]:border-transparent',
        '[print-color-adjust:exact]',
    ])
    ->add([
        'bg-white dark:bg-white/10',
        '[ui-checkbox[data-checked]_&]:bg-[var(--color-accent)]',
        'hover:[ui-checkbox[data-checked]_&]:bg-(--color-accent)',
        'focus:[ui-checkbox[data-checked]_&]:bg-(--color-accent)',
        '[ui-checkbox[data-indeterminate]_&]:bg-[var(--color-accent)]',
        'hover:[ui-checkbox[data-indeterminate]_&]:bg-(--color-accent)',
        'focus:[ui-checkbox[data-indeterminate]_&]:bg-(--color-accent)',
    ])
    ;
?>

<div <?php echo e($attributes->class($classes)); ?> data-flux-checkbox-indicator>
    <?php if (!function_exists('__83aca85a5cd5b9f5fe00a3c7a4a15605')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/icon/check.blade.php'); } ?>
<?php $__componentData = ['variant' => 'micro','class' => 'hidden text-[var(--color-accent-foreground)]']; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php __83aca85a5cd5b9f5fe00a3c7a4a15605($__blaze, $__componentData, ['variant' => 'micro', 'class' => 'hidden text-[var(--color-accent-foreground)]'], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
    <?php if (!function_exists('__ddb44c044d495f52eca3cb4e9228a937')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/icon/minus.blade.php'); } ?>
<?php $__componentData = ['variant' => 'micro','class' => 'hidden text-[var(--color-accent-foreground)]']; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php __ddb44c044d495f52eca3cb4e9228a937($__blaze, $__componentData, ['variant' => 'micro', 'class' => 'hidden text-[var(--color-accent-foreground)]'], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?>
</div>
<?php
echo $__blaze->processPassthroughContent('ltrim', ltrim(ob_get_clean()));
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/checkbox/indicator.blade.php ENDPATH**/ ?>