<?php # [BlazeVersion]:{v3} ?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <?php echo $__env->make('partials.head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <title>Booking confirmation <?php echo e($booking->reference); ?></title>
    </head>
    <body class="bg-zinc-100 py-8 text-ink-900">
        <div class="mx-auto max-w-3xl px-4">
            <div class="mb-4 flex items-center justify-between no-print">
                <a href="<?php echo e(route('bookings.show', $booking)); ?>" class="btn-ghost btn-sm">Back to booking</a>
                <button type="button" onclick="window.print()" class="btn-primary btn-sm">Print / save as PDF</button>
            </div>

            <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
                <div class="flex items-start justify-between gap-4 bg-brand-900 p-8 text-white">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-brand-200">Booking confirmation</p>
                        <h1 class="mt-2 font-serif text-3xl"><?php echo e($booking->property->name); ?></h1>
                        <p class="mt-1 text-sm text-white/70"><?php echo e($booking->property->locationLabel()); ?></p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] uppercase tracking-widest text-brand-200">Reference</p>
                        <p class="font-mono text-lg font-bold"><?php echo e($booking->reference); ?></p>
                    </div>
                </div>

                <div class="grid gap-6 p-8 sm:grid-cols-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Guest</p>
                        <p class="mt-1 text-sm font-semibold"><?php echo e($booking->guest_name); ?></p>
                        <p class="text-xs text-zinc-500"><?php echo e($booking->guest_email); ?></p>
                        <p class="text-xs text-zinc-500"><?php echo e($booking->guest_phone); ?></p>
                    </div>
                    <div class="sm:text-right">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Status</p>
                        <p class="mt-1 text-sm font-semibold"><?php echo e($booking->status->label()); ?></p>
                        <p class="text-xs text-zinc-500">Issued <?php echo e(now()->format('d M Y')); ?></p>
                    </div>

                    <div class="rounded-xl bg-zinc-50 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Check-in</p>
                        <p class="mt-1 text-sm font-semibold"><?php echo e($booking->check_in->format('D, d M Y')); ?></p>
                        <p class="text-xs text-zinc-500">From <?php echo e($booking->property->check_in_time); ?></p>
                    </div>
                    <div class="rounded-xl bg-zinc-50 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Check-out</p>
                        <p class="mt-1 text-sm font-semibold"><?php echo e($booking->check_out->format('D, d M Y')); ?></p>
                        <p class="text-xs text-zinc-500">Before <?php echo e($booking->property->check_out_time); ?></p>
                    </div>

                    <div class="sm:col-span-2">
                        <p class="text-[10px] font-bold uppercase tracking-widest text-zinc-400">Reservation</p>
                        <table class="mt-2 w-full text-sm">
                            <tbody class="divide-y divide-zinc-100">
                                <tr>
                                    <td class="py-2 text-zinc-500">Room</td>
                                    <td class="py-2 text-right font-medium"><?php echo e($booking->room->name); ?></td>
                                </tr>
                                <tr>
                                    <td class="py-2 text-zinc-500">Guests</td>
                                    <td class="py-2 text-right font-medium"><?php echo e($booking->adults); ?> adults<?php echo e($booking->children ? ', '.$booking->children.' children' : ''); ?></td>
                                </tr>
                                <tr>
                                    <td class="py-2 text-zinc-500">Nights</td>
                                    <td class="py-2 text-right font-medium"><?php echo e($booking->nights); ?></td>
                                </tr>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($booking->special_requests): ?>
                                    <tr>
                                        <td class="py-2 text-zinc-500">Special requests</td>
                                        <td class="py-2 text-right font-medium"><?php echo e($booking->special_requests); ?></td>
                                    </tr>
                                <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <tr>
                                    <td class="py-3 text-base font-semibold">Total paid</td>
                                    <td class="py-3 text-right text-base font-bold"><?php echo e(money($booking->total, $booking->business)); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="sm:col-span-2 rounded-xl border border-zinc-200 p-4 text-xs leading-relaxed text-zinc-500">
                        <strong class="text-ink-900">Property details:</strong> <?php echo e($booking->property->address); ?>, <?php echo e($booking->property->locationLabel()); ?>.
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($booking->property->phone): ?> Phone: <?php echo e($booking->property->phone); ?>. <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($booking->property->email): ?> Email: <?php echo e($booking->property->email); ?>. <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                    </div>
                </div>

                <div class="border-t border-zinc-100 px-8 py-5 text-center text-[11px] text-zinc-400">
                    Thank you for booking with BookStay. Keep this confirmation for your records.
                </div>
            </div>
        </div>
    </body>
</html>
<?php /**PATH C:\Users\dev.penniel\Herd\bookings\resources\views/bookings/confirmation.blade.php ENDPATH**/ ?>