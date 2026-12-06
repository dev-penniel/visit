<?php # [BlazeVersion]:{v3} ?>
<?php
if (!function_exists('_6cdb322197ae2d854c1f3399e4cf4dbf')):
function _6cdb322197ae2d854c1f3399e4cf4dbf($__blaze, $__data = [], $__attributes = [], $__slots = [], $__this = null) {
$__env = $__blaze->env;
$__slots['slot'] ??= new \Illuminate\View\ComponentSlot('');
if (($__data['attributes'] ?? null) instanceof \Illuminate\View\ComponentAttributeBag) { $__data = $__data + $__data['attributes']->all(); unset($__data['attributes']); }
extract($__slots, EXTR_SKIP); unset($__slots);
extract($__data, EXTR_SKIP);
$attributes = new \Livewire\Blaze\Runtime\BlazeAttributeBag($__attributes);
unset($__data, $__attributes);
ob_start();
?>


<?php $tooltipPosition = $tooltipPosition ??= $attributes->pluck('tooltip:position'); ?>
<?php $tooltipKbd = $tooltipKbd ??= $attributes->pluck('tooltip:kbd'); ?>
<?php $tooltip = $tooltip ??= $attributes->pluck('tooltip'); ?>
<?php $iconTrailing ??= $attributes->pluck('icon:trailing'); ?>
<?php $iconVariant ??= $attributes->pluck('icon:variant'); ?>

<?php
$__defaults = [
    'tooltipPosition' => 'right',
    'tooltipKbd' => null,
    'tooltip' => null,
    'iconVariant' => 'outline',
    'iconTrailing' => null,
    'badgeColor' => null,
    'iconDot' => null,
    'accent' => true,
    'badge' => null,
    'icon' => null,
];
$tooltipPosition ??= $attributes['tooltip-position'] ?? $attributes['tooltipPosition'] ?? $__defaults['tooltipPosition']; unset($attributes['tooltipPosition'], $attributes['tooltip-position']);
$tooltipKbd ??= $attributes['tooltip-kbd'] ?? $attributes['tooltipKbd'] ?? $__defaults['tooltipKbd']; unset($attributes['tooltipKbd'], $attributes['tooltip-kbd']);
$tooltip ??= $attributes['tooltip'] ?? $__defaults['tooltip']; unset($attributes['tooltip']);
$iconVariant ??= $attributes['icon-variant'] ?? $attributes['iconVariant'] ?? $__defaults['iconVariant']; unset($attributes['iconVariant'], $attributes['icon-variant']);
$iconTrailing ??= $attributes['icon-trailing'] ?? $attributes['iconTrailing'] ?? $__defaults['iconTrailing']; unset($attributes['iconTrailing'], $attributes['icon-trailing']);
$badgeColor ??= $attributes['badge-color'] ?? $attributes['badgeColor'] ?? $__defaults['badgeColor']; unset($attributes['badgeColor'], $attributes['badge-color']);
$iconDot ??= $attributes['icon-dot'] ?? $attributes['iconDot'] ?? $__defaults['iconDot']; unset($attributes['iconDot'], $attributes['icon-dot']);
$accent ??= $attributes['accent'] ?? $__defaults['accent']; unset($attributes['accent']);
$badge ??= $attributes['badge'] ?? $__defaults['badge']; unset($attributes['badge']);
$icon ??= $attributes['icon'] ?? $__defaults['icon']; unset($attributes['icon']);
unset($__defaults);
?>

<?php
// Slots contain rendered HTML (including conditional comments) and encoded entities.
// Tooltips should mirror only the visible text.
$tooltip ??= $slot->isNotEmpty()
    ? trim(html_entity_decode(strip_tags((string) $slot), ENT_QUOTES | ENT_HTML5, 'UTF-8'))
    : null;

// Size-up icons in square/icon-only buttons...
$iconClasses = Flux::classes('size-4')
    ->add('in-data-flux-sidebar-group-dropdown:text-zinc-400! dark:in-data-flux-sidebar-group-dropdown:text-white/80!')
    ->add('[[data-flux-sidebar-item]:hover_&]:text-current!')
    ->add('[[data-flux-sidebar-item][data-active]_&]:text-current!');

$classes = Flux::classes()
    ->add('h-8 in-data-flux-sidebar-on-mobile:h-10 relative flex items-center gap-3 rounded-lg')
    ->add('in-data-flux-sidebar-collapsed-desktop:w-10 in-data-flux-sidebar-collapsed-desktop:justify-center')
    ->add('py-0 text-start w-full px-3 has-data-flux-navlist-badge:not-in-data-flux-sidebar-collapsed-desktop:pe-1.5 my-px')
    ->add('text-zinc-500 dark:text-white/80')
    ->add(match ($accent) {
        true => [
            'data-current:text-(--color-accent-content) hover:data-current:text-(--color-accent-content)',
            'data-current:bg-white dark:data-current:bg-white/[7%] data-current:border data-current:border-zinc-200 dark:data-current:border-transparent',
            'hover:text-zinc-800 dark:hover:text-white dark:hover:bg-white/[7%] hover:bg-zinc-800/5 ',
            'border border-transparent',
        ],
        false => [
            'data-current:text-zinc-800 dark:data-current:text-zinc-100 data-current:border-zinc-200',
            'data-current:bg-white dark:data-current:bg-white/10 data-current:border data-current:border-zinc-200 dark:data-current:border-white/10 data-current:shadow-xs',
            'hover:text-zinc-800 dark:hover:text-white',
        ],
    })
    // Override the default styles to match dropdowns for when the item is inside a collapsed group dropdown...
    ->add('in-data-flux-sidebar-group-dropdown:w-auto! in-data-flux-sidebar-group-dropdown:px-2!')
    ->add('in-data-flux-sidebar-group-dropdown:focus:outline-hidden!')
    ->add('in-data-flux-sidebar-group-dropdown:text-zinc-800! in-data-flux-sidebar-group-dropdown:bg-white! in-data-flux-sidebar-group-dropdown:hover:bg-zinc-50!')
    ->add('in-data-flux-sidebar-group-dropdown:data-active:bg-zinc-50!')
    ->add('dark:in-data-flux-sidebar-group-dropdown:text-white! dark:in-data-flux-sidebar-group-dropdown:bg-transparent! dark:in-data-flux-sidebar-group-dropdown:hover:bg-zinc-600! dark:in-data-flux-sidebar-group-dropdown:data-active:bg-zinc-600!')
    ;
?>

<?php if (!function_exists('_c39881e2c92fc894a4c44946cf0eb149')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/tooltip/index.blade.php'); } ?>
<?php if (isset($__slotsc39881e2c92fc894a4c44946cf0eb149)) { $__slotsStackc39881e2c92fc894a4c44946cf0eb149[] = $__slotsc39881e2c92fc894a4c44946cf0eb149; } ?>
<?php if (isset($__datac39881e2c92fc894a4c44946cf0eb149)) { $__dataStackc39881e2c92fc894a4c44946cf0eb149[] = $__datac39881e2c92fc894a4c44946cf0eb149; } ?>
<?php $__datac39881e2c92fc894a4c44946cf0eb149 = ['position' => $tooltipPosition,'class' => 'block min-w-0']; ?>
<?php $__slotsc39881e2c92fc894a4c44946cf0eb149 = []; ?>
<?php $__blaze->pushData($__datac39881e2c92fc894a4c44946cf0eb149); ?>
<?php ob_start(); ?>
    <?php if (!function_exists('_78aa4e18190d5b3e685621b8f2a290dd')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/button-or-link.blade.php'); } ?>
<?php if (isset($__slots78aa4e18190d5b3e685621b8f2a290dd)) { $__slotsStack78aa4e18190d5b3e685621b8f2a290dd[] = $__slots78aa4e18190d5b3e685621b8f2a290dd; } ?>
<?php if (isset($__data78aa4e18190d5b3e685621b8f2a290dd)) { $__dataStack78aa4e18190d5b3e685621b8f2a290dd[] = $__data78aa4e18190d5b3e685621b8f2a290dd; } ?>
<?php $__data78aa4e18190d5b3e685621b8f2a290dd = ['attributes' => $attributes->class($classes),'dataFluxSidebarItem' => true]; ?>
<?php $__slots78aa4e18190d5b3e685621b8f2a290dd = []; ?>
<?php $__blaze->pushData($__data78aa4e18190d5b3e685621b8f2a290dd); ?>
<?php ob_start(); ?>
        <?php if ($icon): ?>
            <div class="relative">
                <?php if (is_string($icon) && $icon !== ''): ?>
                    <?php $blaze_memoized_key = \Livewire\Blaze\Memoizer\Memo::key("flux::icon", ['icon' => $icon, 'variant' => $iconVariant, 'class' => $iconClasses]); ?><?php if ($blaze_memoized_key !== null && \Livewire\Blaze\Memoizer\Memo::has($blaze_memoized_key)) : ?><?php echo \Livewire\Blaze\Memoizer\Memo::get($blaze_memoized_key); ?><?php else : ?><?php ob_start(); ?><?php if (!function_exists('_23fc92c3f270a0609df99853951eb093')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/icon/index.blade.php'); } ?>
<?php $__componentData = ['icon' => $icon,'variant' => $iconVariant,'class' => $iconClasses]; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php _23fc92c3f270a0609df99853951eb093($__blaze, $__componentData, ['icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__componentData['icon']), 'variant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__componentData['variant']), 'class' => $__componentData['class']], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?><?php $blaze_memoized_html = ob_get_clean(); ?><?php if ($blaze_memoized_key !== null) { \Livewire\Blaze\Memoizer\Memo::put($blaze_memoized_key, $blaze_memoized_html); } ?><?php echo $blaze_memoized_html; ?><?php endif; ?>
                <?php else: ?>
                    <?php echo e($icon); ?>

                <?php endif; ?>

                <?php if ($iconDot): ?>
                    <div class="absolute top-[-2px] end-[-2px]">
                        <div class="size-[6px] rounded-full bg-zinc-500 dark:bg-zinc-400"></div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($slot->isNotEmpty()): ?>
            <div class="
                in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden
                flex-1 text-sm font-medium truncate [[data-nav-footer]_&]:hidden [[data-nav-sidebar]_[data-nav-footer]_&]:block" data-content><?php echo e($slot); ?></div>
        <?php endif; ?>

        <?php if (is_string($iconTrailing) && $iconTrailing !== ''): ?>
            <?php $blaze_memoized_key = \Livewire\Blaze\Memoizer\Memo::key("flux::icon", ['icon' => $iconTrailing, 'variant' => $iconVariant, 'class' => 'in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden size-4!']); ?><?php if ($blaze_memoized_key !== null && \Livewire\Blaze\Memoizer\Memo::has($blaze_memoized_key)) : ?><?php echo \Livewire\Blaze\Memoizer\Memo::get($blaze_memoized_key); ?><?php else : ?><?php ob_start(); ?><?php if (!function_exists('_23fc92c3f270a0609df99853951eb093')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/icon/index.blade.php'); } ?>
<?php $__componentData = ['icon' => $iconTrailing,'variant' => $iconVariant,'class' => 'in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden size-4!']; ?>
<?php $__blaze->pushData($__componentData); ?>
<?php _23fc92c3f270a0609df99853951eb093($__blaze, $__componentData, ['icon' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__componentData['icon']), 'variant' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__componentData['variant']), 'class' => 'in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden size-4!'], [], $__this ?? (isset($this) ? $this : null)); ?>
<?php $__blaze->popData(); ?><?php $blaze_memoized_html = ob_get_clean(); ?><?php if ($blaze_memoized_key !== null) { \Livewire\Blaze\Memoizer\Memo::put($blaze_memoized_key, $blaze_memoized_html); } ?><?php echo $blaze_memoized_html; ?><?php endif; ?>
        <?php elseif ($iconTrailing): ?>
            <?php echo e($iconTrailing); ?>

        <?php endif; ?>

        <?php if (isset($badge) && $badge !== ''): ?>
            <?php $badgeAttributes = Flux::attributesAfter('badge:', $attributes, ['color' => $badgeColor]); ?>
            <?php if (!function_exists('_55ab3cb187fa37095e98a891f3130757')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/navlist/badge.blade.php'); } ?>
<?php if (isset($__slots55ab3cb187fa37095e98a891f3130757)) { $__slotsStack55ab3cb187fa37095e98a891f3130757[] = $__slots55ab3cb187fa37095e98a891f3130757; } ?>
<?php if (isset($__data55ab3cb187fa37095e98a891f3130757)) { $__dataStack55ab3cb187fa37095e98a891f3130757[] = $__data55ab3cb187fa37095e98a891f3130757; } ?>
<?php $__data55ab3cb187fa37095e98a891f3130757 = ['attributes' => $badgeAttributes,'class' => 'in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden']; ?>
<?php $__slots55ab3cb187fa37095e98a891f3130757 = []; ?>
<?php $__blaze->pushData($__data55ab3cb187fa37095e98a891f3130757); ?>
<?php ob_start(); ?><?php echo e($badge); ?><?php $__slots55ab3cb187fa37095e98a891f3130757['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slots55ab3cb187fa37095e98a891f3130757); ?>
<?php _55ab3cb187fa37095e98a891f3130757($__blaze, $__data55ab3cb187fa37095e98a891f3130757, $__blaze->mergeAttributes(['attributes' => $__data55ab3cb187fa37095e98a891f3130757['attributes'], 'class' => 'in-data-flux-sidebar-collapsed-desktop:not-in-data-flux-sidebar-group-dropdown:hidden']), $__slots55ab3cb187fa37095e98a891f3130757, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack55ab3cb187fa37095e98a891f3130757)) { $__slots55ab3cb187fa37095e98a891f3130757 = array_pop($__slotsStack55ab3cb187fa37095e98a891f3130757); } ?>
<?php if (! empty($__dataStack55ab3cb187fa37095e98a891f3130757)) { $__data55ab3cb187fa37095e98a891f3130757 = array_pop($__dataStack55ab3cb187fa37095e98a891f3130757); } ?>
<?php $__blaze->popData(); ?>
        <?php endif; ?>
    <?php $__slots78aa4e18190d5b3e685621b8f2a290dd['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slots78aa4e18190d5b3e685621b8f2a290dd); ?>
<?php _78aa4e18190d5b3e685621b8f2a290dd($__blaze, $__data78aa4e18190d5b3e685621b8f2a290dd, $__blaze->mergeAttributes(['attributes' => $__data78aa4e18190d5b3e685621b8f2a290dd['attributes'], 'data-flux-sidebar-item' => true]), $__slots78aa4e18190d5b3e685621b8f2a290dd, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack78aa4e18190d5b3e685621b8f2a290dd)) { $__slots78aa4e18190d5b3e685621b8f2a290dd = array_pop($__slotsStack78aa4e18190d5b3e685621b8f2a290dd); } ?>
<?php if (! empty($__dataStack78aa4e18190d5b3e685621b8f2a290dd)) { $__data78aa4e18190d5b3e685621b8f2a290dd = array_pop($__dataStack78aa4e18190d5b3e685621b8f2a290dd); } ?>
<?php $__blaze->popData(); ?>

    <?php if (!function_exists('_65467032f51f164ffcb2d88ca47963f8')) { require $__blaze->compile('C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/tooltip/content.blade.php'); } ?>
<?php if (isset($__slots65467032f51f164ffcb2d88ca47963f8)) { $__slotsStack65467032f51f164ffcb2d88ca47963f8[] = $__slots65467032f51f164ffcb2d88ca47963f8; } ?>
<?php if (isset($__data65467032f51f164ffcb2d88ca47963f8)) { $__dataStack65467032f51f164ffcb2d88ca47963f8[] = $__data65467032f51f164ffcb2d88ca47963f8; } ?>
<?php $__data65467032f51f164ffcb2d88ca47963f8 = ['kbd' => $tooltipKbd,'class' => 'not-in-data-flux-sidebar-collapsed-desktop:hidden in-data-flux-sidebar-group-dropdown:hidden cursor-default']; ?>
<?php $__slots65467032f51f164ffcb2d88ca47963f8 = []; ?>
<?php $__blaze->pushData($__data65467032f51f164ffcb2d88ca47963f8); ?>
<?php ob_start(); ?>
        <?php echo e($tooltip); ?>

    <?php $__slots65467032f51f164ffcb2d88ca47963f8['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slots65467032f51f164ffcb2d88ca47963f8); ?>
<?php _65467032f51f164ffcb2d88ca47963f8($__blaze, $__data65467032f51f164ffcb2d88ca47963f8, ['kbd' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__data65467032f51f164ffcb2d88ca47963f8['kbd']), 'class' => 'not-in-data-flux-sidebar-collapsed-desktop:hidden in-data-flux-sidebar-group-dropdown:hidden cursor-default'], $__slots65467032f51f164ffcb2d88ca47963f8, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStack65467032f51f164ffcb2d88ca47963f8)) { $__slots65467032f51f164ffcb2d88ca47963f8 = array_pop($__slotsStack65467032f51f164ffcb2d88ca47963f8); } ?>
<?php if (! empty($__dataStack65467032f51f164ffcb2d88ca47963f8)) { $__data65467032f51f164ffcb2d88ca47963f8 = array_pop($__dataStack65467032f51f164ffcb2d88ca47963f8); } ?>
<?php $__blaze->popData(); ?>
<?php $__slotsc39881e2c92fc894a4c44946cf0eb149['slot'] = new \Illuminate\View\ComponentSlot(trim(ob_get_clean()), []); ?>
<?php $__blaze->pushSlots($__slotsc39881e2c92fc894a4c44946cf0eb149); ?>
<?php _c39881e2c92fc894a4c44946cf0eb149($__blaze, $__datac39881e2c92fc894a4c44946cf0eb149, ['position' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($__datac39881e2c92fc894a4c44946cf0eb149['position']), 'class' => 'block min-w-0'], $__slotsc39881e2c92fc894a4c44946cf0eb149, $__this ?? (isset($this) ? $this : null)); ?>
<?php if (! empty($__slotsStackc39881e2c92fc894a4c44946cf0eb149)) { $__slotsc39881e2c92fc894a4c44946cf0eb149 = array_pop($__slotsStackc39881e2c92fc894a4c44946cf0eb149); } ?>
<?php if (! empty($__dataStackc39881e2c92fc894a4c44946cf0eb149)) { $__datac39881e2c92fc894a4c44946cf0eb149 = array_pop($__dataStackc39881e2c92fc894a4c44946cf0eb149); } ?>
<?php $__blaze->popData(); ?>
<?php
echo ltrim(ob_get_clean());
} endif; ?><?php /**PATH C:\Users\dev.penniel\Herd\bookings\vendor\livewire\flux\stubs\resources\views\flux/sidebar/item.blade.php ENDPATH**/ ?>