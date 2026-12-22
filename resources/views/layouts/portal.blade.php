@props(['title' => null])

@php
    $user = auth()->user();
    $business = $user?->currentBusiness();
    $subscription = $business?->activeSubscription();

    $links = match (true) {
        $user?->isPlatformAdmin() => [
            ['label' => 'Overview', 'icon' => 'home', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
            ['label' => 'Businesses', 'icon' => 'building', 'route' => 'admin.businesses.index', 'active' => 'admin.businesses.*'],
            ['label' => 'Platform bookings', 'icon' => 'calendar', 'route' => 'admin.bookings.index', 'active' => 'admin.bookings.*'],
            ['label' => 'Subscription payments', 'icon' => 'credit-card', 'route' => 'admin.subscription-payments.index', 'active' => 'admin.subscription-payments.*'],
            ['label' => 'Subscription plans', 'icon' => 'sparkles', 'route' => 'admin.plans.index', 'active' => 'admin.plans.*'],
            ['label' => 'Customers', 'icon' => 'users', 'route' => 'admin.customers.index', 'active' => 'admin.customers.*'],
            ['label' => 'Registered users', 'icon' => 'mail', 'route' => 'admin.registrations.index', 'active' => 'admin.registrations.*'],
            ['label' => 'Activity log', 'icon' => 'shield', 'route' => 'admin.activity.index', 'active' => 'admin.activity.*'],
            ['label' => 'Platform settings', 'icon' => 'cog', 'route' => 'admin.settings.edit', 'active' => 'admin.settings.*'],
        ],
        $user?->isBusinessAdmin() => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'partner.dashboard', 'active' => 'partner.dashboard'],
            ['label' => 'Properties', 'icon' => 'building', 'route' => 'partner.properties.index', 'active' => 'partner.properties.*'],
            ['label' => 'Bookings', 'icon' => 'calendar', 'route' => 'partner.bookings.index', 'active' => 'partner.bookings.*'],
            ['label' => 'Booking calendar', 'icon' => 'clock', 'route' => 'partner.calendar', 'active' => 'partner.calendar'],
            ['label' => 'Payments', 'icon' => 'receipt', 'route' => 'partner.payments.index', 'active' => 'partner.payments.*'],
            ['label' => 'Reports', 'icon' => 'chart', 'route' => 'partner.reports', 'active' => 'partner.reports'],
            ['label' => 'Subscription', 'icon' => 'credit-card', 'route' => 'partner.subscription.index', 'active' => 'partner.subscription.*'],
            ['label' => 'Staff & users', 'icon' => 'users', 'route' => 'partner.staff.index', 'active' => 'partner.staff.*'],
            ['label' => 'Business profile', 'icon' => 'cog', 'route' => 'partner.profile.edit', 'active' => 'partner.profile.*'],
        ],
        default => [
            ['label' => 'Dashboard', 'icon' => 'home', 'route' => 'account.dashboard', 'active' => 'account.dashboard'],
            ['label' => 'My bookings', 'icon' => 'calendar', 'route' => 'account.bookings.index', 'active' => 'account.bookings.*'],
            ['label' => 'Profile settings', 'icon' => 'cog', 'route' => 'profile.edit', 'active' => 'profile.*'],
        ],
    };
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-ink-900" x-data="{ sidebar: false }">
        <div class="flex min-h-screen">
            <aside class="fixed inset-y-0 left-0 z-50 w-72 -translate-x-full border-r border-zinc-200 bg-white transition-transform duration-200 lg:translate-x-0"
                   :class="sidebar ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
                <div class="flex h-16 items-center justify-between border-b border-zinc-100 px-5">
                    <a href="{{ $user?->dashboardUrl() ?? route('home') }}" class="flex items-center gap-2.5">
                        <x-brand-mark />
                        <span class="text-lg font-bold tracking-tight text-ink-900">Book<span class="text-brand-600">Stay</span></span>
                    </a>
                    <button type="button" class="rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100 lg:hidden" @click="sidebar = false">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <div class="px-4 pt-5">
                    <p class="px-2 text-[10px] font-bold uppercase tracking-widest text-zinc-400">
                        {{ $user?->isPlatformAdmin() ? 'Platform administration' : ($user?->isBusinessAdmin() ? 'Business workspace' : 'My account') }}
                    </p>

                    @if ($business && $user?->isBusinessAdmin())
                        <div class="mt-3 rounded-xl border border-zinc-200 bg-zinc-50/70 p-3">
                            <p class="text-xs text-zinc-500">Signed in as</p>
                            <p class="mt-0.5 line-clamp-1 text-sm font-semibold text-ink-900">{{ $business->name }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                <x-ui.status-badge :status="$business->status" />
                                @if ($subscription)
                                    <span class="badge bg-brand-50 text-brand-700 ring-1 ring-brand-100">{{ $subscription->plan->name }}</span>
                                @else
                                    <span class="badge-danger">No plan</span>
                                @endif
                            </div>
                        </div>
                    @endif

                    <nav class="mt-5 space-y-1">
                        @foreach ($links as $link)
                            <a href="{{ route($link['route']) }}"
                               class="sidebar-link {{ request()->routeIs($link['active']) ? 'sidebar-link-active' : '' }}">
                                <x-ui.icon :name="$link['icon']" class="size-5 shrink-0" />
                                <span>{{ $link['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="mt-6 border-t border-zinc-100 px-4 py-4">
                    <a href="{{ route('home') }}" class="sidebar-link">
                        <x-ui.icon name="search" class="size-5 shrink-0" />
                        <span>View marketplace</span>
                    </a>

                    <div class="mt-3 flex items-center gap-3 rounded-xl bg-zinc-50 p-3">
                        <span class="flex size-9 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white">
                            {{ initials($user?->name ?? 'B') }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ $user?->name }}</p>
                            <p class="truncate text-xs text-zinc-500">{{ $user?->role->label() }}</p>
                        </div>
                        <livewire:pages::logout-button
                            button-class="rounded-lg p-1.5 text-zinc-400 hover:bg-white hover:text-red-600"
                            label=""
                            icon="logout"
                            title="Sign out"
                        />
                    </div>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col lg:pl-72">
                <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-zinc-200 bg-white/95 px-4 backdrop-blur sm:px-6">
                    <div class="flex items-center gap-3">
                        <button type="button" class="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 lg:hidden" @click="sidebar = true">
                            <x-ui.icon name="menu" class="size-5" />
                        </button>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">{{ now()->format('l, d F Y') }}</p>
                            <p class="text-sm font-semibold text-ink-900">{{ $title ?? 'Dashboard' }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <livewire:pages::notifications-dropdown />

                        <a href="{{ $user?->dashboardUrl() }}" class="hidden items-center gap-2 rounded-xl border border-zinc-200 px-3 py-2 text-sm font-medium text-zinc-600 hover:border-brand-200 hover:text-brand-700 sm:flex">
                            <span class="flex size-6 items-center justify-center rounded-full bg-brand-600 text-[10px] font-bold text-white">{{ initials($user?->name ?? 'B') }}</span>
                            {{ $user?->name }}
                        </a>
                    </div>
                </header>

                <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    @if (session('success'))
                        <div class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            <x-ui.icon name="check-circle" class="mt-0.5 size-5 shrink-0" />
                            <p>{{ session('success') }}</p>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-5 flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            <x-ui.icon name="alert" class="mt-0.5 size-5 shrink-0" />
                            <p>{{ session('error') }}</p>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>

        <div class="fixed inset-0 z-40 bg-ink-900/40 lg:hidden" x-show="sidebar" x-transition.opacity @click="sidebar = false" style="display: none;"></div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
