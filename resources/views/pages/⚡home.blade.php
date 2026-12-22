<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.coming-soon')] #[Title('Something Amazing Is Coming Soon')] class extends Component {};
?>

<div class="relative isolate flex min-h-screen flex-col overflow-hidden bg-black text-white">
    <div
        class="pointer-events-none absolute inset-0 bg-cover bg-center bg-no-repeat"
        style="background-image: url('{{ asset('images/coming-soon-cape-town.jpg') }}');"
        role="img"
        aria-label="Luxury homes on the Cape Town hillside overlooking the Atlantic Ocean"
    ></div>

    <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(100deg,rgba(0,0,0,0.92)_0%,rgba(0,0,0,0.7)_34%,rgba(0,0,0,0.22)_68%,rgba(0,0,0,0.5)_100%)]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-black via-black/20 to-black/45" aria-hidden="true"></div>
    <div class="pointer-events-none absolute inset-0 bg-black/35 sm:bg-transparent lg:hidden" aria-hidden="true"></div>

    <header class="shell relative z-10 flex items-center justify-between gap-4 py-6 sm:py-8">
        <livewire:white-logo />

        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-black/30 px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.18em] text-white/80 backdrop-blur-md">
            <span class="size-1.5 animate-pulse rounded-full bg-emerald-400"></span>
            Pre-launch
        </span>
    </header>

    <main class="shell relative z-10 flex flex-1 items-center py-8 sm:py-12">
        <div class="grid w-full items-center gap-10 lg:grid-cols-[1.08fr_0.92fr] lg:gap-16">
            <div class="text-center lg:text-left">

                <h1 class="mt-6 text-balance text-4xl font-semibold leading-[1.04] tracking-[-0.045em] text-white drop-shadow-[0_4px_30px_rgba(0,0,0,0.55)] sm:text-5xl lg:text-6xl xl:text-7xl">
                    Something Amazing Is Coming Soon!
                </h1>

                <p class="mx-auto mt-6 max-w-xl text-pretty text-base leading-relaxed text-white/70 sm:text-lg lg:mx-0">
                    Sign up to our newsletter and be the first to know when we launch. Get updates and the best travel deals.
                </p>

                <div class="mx-auto mt-8 flex max-w-xl flex-wrap items-center justify-center gap-2.5 text-xs font-medium text-white/80 sm:gap-3 lg:mx-0 lg:justify-start">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.07] px-3.5 py-2 backdrop-blur-md">
                        <x-ui.icon name="sparkles" class="size-4 shrink-0 text-white" />
                        Early access updates
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.07] px-3.5 py-2 backdrop-blur-md">
                        <x-ui.icon name="map-pin" class="size-4 shrink-0 text-white" />
                        Handpicked stays
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.07] px-3.5 py-2 backdrop-blur-md">
                        <x-ui.icon name="shield" class="size-4 shrink-0 text-white" />
                        Exclusive travel deals
                    </span>
                </div>

                <div class="mt-8 hidden items-center gap-3 text-xs font-medium uppercase tracking-[0.2em] text-white/60 lg:flex">
                    <span class="h-px w-10 bg-white/30"></span>
                    Visit · Africa
                </div>
            </div>

            <div class="mx-auto w-full max-w-xl lg:mx-0 lg:justify-self-end">
                <div class="relative rounded-[2rem] border border-white/15 bg-black/45 p-5 shadow-[0_40px_120px_-30px_rgba(0,0,0,0.95)] backdrop-blur-xl sm:p-8">
                    <div class="pointer-events-none absolute inset-x-8 top-0 h-px bg-gradient-to-r from-transparent via-white/50 to-transparent" aria-hidden="true"></div>

                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-[0.22em] text-white/50">Private access</p>
                            <h2 class="mt-1.5 text-xl font-semibold tracking-tight text-white sm:text-2xl">Be first through the door</h2>
                        </div>
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl border border-white/15 bg-white/10 text-white">
                            <x-ui.icon name="mail" class="size-5" />
                        </span>
                    </div>

                    <p class="mt-3 text-sm leading-relaxed text-white/60">
                        Join our list for launch news, early access, and handpicked stays on the Cape coastline.
                    </p>

                    @if (session('success'))
                        <div role="status" class="mt-5 flex items-start gap-3 rounded-2xl border border-emerald-400/30 bg-emerald-400/10 px-4 py-3.5 text-left text-sm text-emerald-50">
                            <x-ui.icon name="check-circle" class="mt-0.5 size-5 shrink-0 text-emerald-300" />
                            <p class="font-medium">{{ session('success') }}</p>
                        </div>
                    @endif

                    @if (session('error'))
                        <div role="alert" class="mt-5 flex items-start gap-3 rounded-2xl border border-amber-300/30 bg-amber-300/10 px-4 py-3.5 text-left text-sm text-amber-50">
                            <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0 text-amber-300" />
                            <p class="font-medium">{{ session('error') }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                        @csrf

                        <div class="sm:grid sm:grid-cols-2 sm:gap-4">
                            <div>
                                <label for="name" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-white/60">Full Name</label>
                                <input
                                    id="name"
                                    name="name"
                                    type="text"
                                    value="{{ old('name') }}"
                                    required
                                    autocomplete="name"
                                    placeholder="Jane Doe"
                                    class="field border-white/15 bg-white/10 py-3 text-white placeholder:text-white/35 hover:border-white/25 focus:border-white/60 focus:ring-white/15 @error('name') border-red-400 focus:border-red-400 focus:ring-red-400/20 @enderror"
                                >
                                @error('name')
                                    <p class="mt-1.5 text-xs font-medium text-red-300">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="email" class="mb-1.5 block text-[11px] font-semibold uppercase tracking-wide text-white/60">Email Address</label>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    required
                                    autocomplete="email"
                                    placeholder="jane@example.com"
                                    class="field border-white/15 bg-white/10 py-3 text-white placeholder:text-white/35 hover:border-white/25 focus:border-white/60 focus:ring-white/15 @error('email') border-red-400 focus:border-red-400 focus:ring-red-400/20 @enderror"
                                >
                                @error('email')
                                    <p class="mt-1.5 text-xs font-medium text-red-300">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-4 py-3.5 text-[15px] font-semibold text-black shadow-lg shadow-black/30 transition duration-150 hover:bg-white/90 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-black active:scale-[0.99]">
                            Sign Up
                            <x-ui.icon name="arrow-right" class="size-4" />
                        </button>
                    </form>

                    <p class="mt-4 text-center text-xs leading-relaxed text-white/45">
                        No spam, ever. We only email you with launch updates and the best travel deals.
                    </p>
                </div>
            </div>
        </div>
    </main>

    <footer class="shell relative z-10 flex flex-col items-center justify-between gap-2 border-t border-white/10 py-6 text-xs text-white/50 sm:flex-row">
        <p>&copy; {{ date('Y') }} {{ config('app.name', 'BookStay') }}. All rights reserved.</p>
        <p class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1">
            <span>Sign-in opens when we officially launch.</span>
            <span class="hidden text-white/25 sm:inline">·</span>
            <a href="https://commons.wikimedia.org/wiki/File:Llandudno,_Cape_Town_(16991711873).jpg" target="_blank" rel="noopener noreferrer" class="text-white/35 underline-offset-4 transition hover:text-white/70 hover:underline">Photo: Diriye Amey / CC BY 2.0</a>
        </p>
    </footer>
</div>
