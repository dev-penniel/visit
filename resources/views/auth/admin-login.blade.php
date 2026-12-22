<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 text-ink-900 antialiased">
        <div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden px-4 py-10">
            <div class="pointer-events-none absolute inset-0 -z-10">
                <div class="absolute -left-32 top-0 size-96 rounded-full bg-zinc-200/60 blur-3xl"></div>
                <div class="absolute -right-32 bottom-0 size-96 rounded-full bg-zinc-200/60 blur-3xl"></div>
            </div>

            <div class="w-full max-w-md">
                <livewire:black-logo />

                <div class="card p-6 sm:p-8">
                    <div class="text-center">
                        <span class="inline-flex items-center gap-2 rounded-full border border-zinc-200 bg-zinc-50 px-3 py-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-zinc-500">
                            Pre-launch access
                        </span>
                        <h1 class="mt-4 text-2xl font-semibold tracking-tight text-black">Administrator sign in</h1>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-500">
                            Manage launch registrations and announcements. Public sign-in opens at launch.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mt-5 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-sm text-zinc-700">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.login.store') }}" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="field-label">Email address</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                                placeholder="admin@example.com"
                                class="field @error('email') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror"
                            >
                            @error('email')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="field-label">Password</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Password"
                                class="field @error('password') border-red-400 focus:border-red-500 focus:ring-red-500/20 @enderror"
                            >
                            @error('password')
                                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-2 text-xs text-zinc-600">
                            <input type="checkbox" name="remember" value="1" class="size-4 rounded border-zinc-300 text-black focus:ring-black">
                            Remember me
                        </label>

                        <button type="submit" class="btn-primary w-full py-3">
                            Sign in
                            <x-ui.icon name="arrow-right" class="size-4" />
                        </button>
                    </form>
                </div>

                <p class="mt-5 text-center text-xs text-zinc-500">
                    <a href="{{ route('home') }}" class="font-semibold text-black hover:underline">Back to coming soon page</a>
                </p>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
