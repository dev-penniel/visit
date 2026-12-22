<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-sand-50/60 text-ink-900">
        <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/90 backdrop-blur">
            <div class="shell flex h-16 items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    <x-brand-mark />
                    <span class="text-lg font-bold tracking-tight text-ink-900">Book<span class="text-brand-600">Stay</span></span>
                </a>

                <nav class="hidden items-center gap-7 md:flex">
                    <a href="{{ route('search') }}" class="nav-link">Explore stays</a>
                    <a href="{{ route('search', ['type' => 'hotel']) }}" class="nav-link">Hotels</a>
                    <a href="{{ route('search', ['type' => 'guesthouse']) }}" class="nav-link">Guesthouses</a>
                    <a href="{{ route('search', ['type' => 'resort']) }}" class="nav-link">Resorts</a>
                </nav>

                <div class="flex items-center gap-2">
                    @auth
                        @if (auth()->user()->isBusinessAdmin())
                            <a href="{{ route('partner.dashboard') }}" class="hidden rounded-xl px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100 sm:block">Partner hub</a>
                        @endif

                        <a href="{{ auth()->user()->dashboardUrl() }}" class="btn-ghost btn-sm">
                            <x-ui.icon name="users" class="size-4" />
                            <span class="hidden sm:inline">{{ auth()->user()->name }}</span>
                            <span class="sm:hidden">Account</span>
                        </a>

                        <livewire:pages::logout-button button-class="btn-primary btn-sm" label="Sign out" />
                    @else
                        @if (\App\Models\PlatformSetting::isLaunched())
                            <a href="{{ route('login') }}" class="btn-ghost btn-sm">Sign in</a>
                            <a href="{{ route('register') }}" class="hidden btn-primary btn-sm sm:inline-flex">Create account</a>
                        @else
                            <a href="{{ route('home') }}" class="btn-primary btn-sm">Get launch updates</a>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="mt-20 border-t border-zinc-200 bg-white">
            <div class="shell grid gap-10 py-14 md:grid-cols-4">
                <div class="md:col-span-2">
                    <div class="flex items-center gap-2.5">
                        <x-brand-mark />
                        <span class="text-lg font-bold tracking-tight text-ink-900">Book<span class="text-brand-600">Stay</span></span>
                    </div>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-zinc-500">
                        Handpicked hotels, guesthouses, lodges and resorts. Book direct with trusted hosts and pay securely by bank transfer.
                    </p>
                    <p class="mt-6 text-xs text-zinc-400">&copy; {{ date('Y') }} BookStay. Built with Laravel.</p>
                </div>

                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">Discover</h4>
                    <ul class="mt-4 space-y-2.5 text-sm text-zinc-600">
                        <li><a href="{{ route('search') }}" class="hover:text-brand-700">All stays</a></li>
                        <li><a href="{{ route('search', ['type' => 'hotel']) }}" class="hover:text-brand-700">Hotels</a></li>
                        <li><a href="{{ route('search', ['type' => 'lodge']) }}" class="hover:text-brand-700">Lodges</a></li>
                        <li><a href="{{ route('search', ['type' => 'bed_and_breakfast']) }}" class="hover:text-brand-700">Bed &amp; breakfasts</a></li>
                    </ul>
                </div>

                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wider text-zinc-400">For hosts</h4>
                    <ul class="mt-4 space-y-2.5 text-sm text-zinc-600">
                        <li><a href="{{ route('partner.register') }}" class="hover:text-brand-700">List your property</a></li>
                        <li><a href="{{ route('partner.register') }}" class="hover:text-brand-700">Partner subscriptions</a></li>
                        @if (\App\Models\PlatformSetting::isLaunched())
                            <li><a href="{{ route('login') }}" class="hover:text-brand-700">Partner sign in</a></li>
                        @endif
                    </ul>
                </div>
            </div>
        </footer>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
