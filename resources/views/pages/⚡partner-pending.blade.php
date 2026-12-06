<?php

use App\Models\Business;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.public')] #[Title('Application under review — BookStay')] class extends Component {
    public function business(): ?Business
    {
        return auth()->user()->currentBusiness();
    }
};
?>

<div class="shell py-14">
    <div class="mx-auto max-w-2xl">
        @php $business = $this->business(); @endphp

        <div class="card overflow-hidden">
            <div class="bg-gradient-to-br from-brand-900 to-ink-900 p-8 text-white">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-wider">
                    <x-ui.icon name="clock" class="size-3.5" />
                    Application {{ $business?->status->label() ?? 'received' }}
                </span>
                <h1 class="mt-4 font-serif text-3xl">Thank you, {{ auth()->user()->name }}.</h1>
                <p class="mt-2 text-sm leading-relaxed text-white/70">
                    We've received your application for <strong>{{ $business?->name ?? 'your business' }}</strong>. Our platform team is reviewing your details before your workspace goes live.
                </p>
            </div>

            <div class="space-y-5 p-6 sm:p-8">
                <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <x-ui.icon name="clock" class="mt-0.5 size-5 shrink-0 text-amber-600" />
                    <div>
                        <p class="text-sm font-semibold text-amber-900">What happens next</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-800">
                            A platform administrator will approve your business, then activate your Starter subscription. You'll receive a notification and can start adding properties immediately.
                        </p>
                    </div>
                </div>

                @if ($business)
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Business</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink-900">{{ $business->name }}</dd>
                        </div>
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Location</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink-900">{{ $business->city }}, {{ $business->country }}</dd>
                        </div>
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Contact</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink-900">{{ $business->email }}</dd>
                        </div>
                        <div class="rounded-xl bg-zinc-50 p-3">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-zinc-400">Submitted</dt>
                            <dd class="mt-1 text-sm font-semibold text-ink-900">{{ $business->created_at?->format('d M Y') }}</dd>
                        </div>
                    </dl>
                @endif

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('home') }}" class="btn-ghost">Back to marketplace</a>
                    <livewire:pages::logout-button button-class="btn-primary" label="Sign out" />
                </div>
            </div>
        </div>
    </div>
</div>
