<?php

use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component {
    public bool $open = false;

    #[Computed]
    public function items()
    {
        return Auth::user()->notifications()->latest()->take(8)->get();
    }

    #[Computed]
    public function unreadCount(): int
    {
        return Auth::user()->unreadNotifications()->count();
    }

    public function openNotification(string $id): void
    {
        $notification = Auth::user()->notifications()->whereKey($id)->first();

        if (! $notification) {
            return;
        }

        $notification->markAsRead();
        $this->open = false;

        if (! empty($notification->data['url'])) {
            $this->redirect($notification->data['url'], navigate: true);
        }
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
        unset($this->items, $this->unreadCount);
    }
};
?>

<div class="relative" x-data="{ menu: false }" @click.away="menu = false">
    <button type="button" @click="menu = !menu" class="relative flex size-10 items-center justify-center rounded-xl border border-zinc-200 text-zinc-600 transition hover:border-brand-200 hover:text-brand-700">
        <x-ui.icon name="bell" class="size-5" />
        @if ($this->unreadCount > 0)
            <span class="absolute -right-1 -top-1 flex min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">
                {{ $this->unreadCount > 9 ? '9+' : $this->unreadCount }}
            </span>
        @endif
    </button>

    <div x-show="menu" x-transition.origin.top.right style="display: none;"
         class="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-[var(--shadow-float)]">
        <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3">
            <p class="text-sm font-semibold text-ink-900">Notifications</p>
            @if ($this->unreadCount > 0)
                <button type="button" wire:click="markAllAsRead" class="text-xs font-semibold text-brand-700 hover:underline">Mark all read</button>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto">
            @forelse ($this->items as $notification)
                @php
                    $data = $notification->data;
                    $unread = $notification->read_at === null;
                    $tone = match ($data['tone'] ?? 'info') {
                        'success' => 'bg-emerald-50 text-emerald-600',
                        'warning' => 'bg-amber-50 text-amber-600',
                        'danger' => 'bg-red-50 text-red-600',
                        default => 'bg-brand-50 text-brand-700',
                    };
                @endphp
                <button type="button" wire:click="openNotification('{{ $notification->id }}')"
                        class="flex w-full items-start gap-3 border-b border-zinc-50 px-4 py-3 text-left transition hover:bg-zinc-50 {{ $unread ? 'bg-brand-50/30' : '' }}">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg {{ $tone }}">
                        <x-ui.icon :name="$data['icon'] ?? 'bell'" class="size-4" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-ink-900">{{ $data['title'] ?? 'Notification' }}</span>
                        <span class="mt-0.5 block line-clamp-2 text-xs leading-relaxed text-zinc-500">{{ $data['message'] ?? '' }}</span>
                        <span class="mt-1 block text-[10px] uppercase tracking-wide text-zinc-400">{{ $notification->created_at->diffForHumans() }}</span>
                    </span>
                    @if ($unread)
                        <span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-500"></span>
                    @endif
                </button>
            @empty
                <div class="px-4 py-10 text-center">
                    <x-ui.icon name="bell" class="mx-auto size-7 text-zinc-300" />
                    <p class="mt-2 text-sm text-zinc-500">You are all caught up.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
