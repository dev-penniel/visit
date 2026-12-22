<?php

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Notifications\LaunchAnnouncement;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('layouts.portal')] #[Title('Registered users - BookStay')] class extends Component {
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;

    public string $edit_name = '';

    public string $edit_email = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function stats(): array
    {
        return [
            'total' => User::query()->where('role', UserRole::Customer)->count(),
            'new_this_week' => User::query()
                ->where('role', UserRole::Customer)
                ->where('created_at', '>=', now()->subWeek())
                ->count(),
            'launched' => PlatformSetting::isLaunched(),
            'launched_at' => PlatformSetting::launchedAt(),
            'announced_at' => PlatformSetting::launchAnnouncementSentAt(),
        ];
    }

    #[Computed]
    public function users()
    {
        return User::query()
            ->where('role', UserRole::Customer)
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->where(fn ($inner) => $inner
                    ->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term));
            })
            ->latest()
            ->paginate(14);
    }

    public function startEdit(int $userId): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        $user = User::query()
            ->where('role', UserRole::Customer)
            ->findOrFail($userId);

        $this->editingId = $user->id;
        $this->edit_name = $user->name;
        $this->edit_email = $user->email;
        $this->resetValidation();
    }

    public function cancelEdit(): void
    {
        $this->editingId = null;
        $this->edit_name = '';
        $this->edit_email = '';
        $this->resetValidation();
    }

    public function updateUser(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        $user = User::query()
            ->where('role', UserRole::Customer)
            ->findOrFail($this->editingId);

        $this->edit_name = trim($this->edit_name);
        $this->edit_email = Str::lower(trim($this->edit_email));

        $validated = $this->validate([
            'edit_name' => ['required', 'string', 'max:255'],
            'edit_email' => [
                'bail',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (User::withTrashed()
                        ->where('id', '!=', $user->id)
                        ->whereRaw('LOWER(email) = ?', [Str::lower((string) $value)])
                        ->exists()) {
                        $fail('This email address is already registered.');
                    }
                },
            ],
        ], [
            'edit_name.required' => 'Please enter a full name.',
            'edit_email.required' => 'Please enter an email address.',
            'edit_email.email' => 'Please enter a valid email address.',
            'edit_email.unique' => 'This email address is already registered.',
        ]);

        $user->update([
            'name' => $validated['edit_name'],
            'email' => $validated['edit_email'],
        ]);

        ActivityLog::record('user.updated', 'Registered user '.$user->name.' updated', $user);

        unset($this->users);
        $this->cancelEdit();

        \Flux\Flux::toast(variant: 'success', text: 'Registered user updated.');
    }

    public function delete(int $userId): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        $user = User::query()
            ->where('role', UserRole::Customer)
            ->findOrFail($userId);

        $name = $user->name;
        $user->delete();

        ActivityLog::record('user.deleted', 'Registered user '.$name.' removed', $user);

        if ($this->editingId === $userId) {
            $this->cancelEdit();
        }

        unset($this->users, $this->stats);

        \Flux\Flux::toast(variant: 'success', text: $name.' was removed from registered users.');
    }

    public function sendLaunchAnnouncement(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);

        $users = User::query()
            ->where('role', UserRole::Customer)
            ->get();

        if ($users->isEmpty()) {
            \Flux\Flux::toast(variant: 'danger', text: 'There are no registered users to notify.');

            return;
        }

        $now = now();

        Notification::send($users, new LaunchAnnouncement);

        if (! PlatformSetting::isLaunched()) {
            PlatformSetting::set('launched_at', $now->toDateTimeString());
        }

        PlatformSetting::set('launch_announcement_sent_at', $now->toDateTimeString());

        ActivityLog::record('launch.announced', 'Launch announcement sent to '.$users->count().' registered users');

        unset($this->stats);

        \Flux\Flux::toast(variant: 'success', text: 'Launch announcement sent to '.$users->count().' registered users.');
    }
};
?>

@php
    $stats = $this->stats;
    $users = $this->users;
@endphp

<div class="space-y-5">
    <x-ui.page-header title="Registered users" subtitle="Visitors who signed up for launch updates. Manage their details and send the official launch announcement.">
        <a href="{{ route('admin.customers.index') }}" class="btn-ghost">
            <x-ui.icon name="users" class="size-4" /> Customers
        </a>
    </x-ui.page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Registered users" :value="$stats['total']" icon="users" hint="Everyone who signed up for launch updates" />
        <x-ui.stat label="New this week" :value="$stats['new_this_week']" icon="sparkles" tone="sky" hint="Signups in the last 7 days" />
        <x-ui.stat
            label="Public sign-in"
            :value="$stats['launched'] ? 'Enabled' : 'Disabled'"
            icon="shield"
            :tone="$stats['launched'] ? 'emerald' : 'brand'"
            :hint="$stats['launched_at'] ? 'Launched '.$stats['launched_at']->format('d M Y H:i') : 'Opens when the launch announcement is sent'"
        />
        <x-ui.stat
            label="Last announcement"
            :value="$stats['announced_at']?->format('d M Y') ?? 'Not sent yet'"
            icon="mail"
            tone="sand"
            :hint="$stats['announced_at']?->format('H:i') ?? 'Send the launch email to all registered users'"
        />
    </div>

    <section class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-black text-white">
                    <x-ui.icon name="mail" class="size-5" />
                </span>
                <div>
                    <h2 class="section-title">Launch announcement</h2>
                    <p class="mt-1 max-w-2xl text-xs leading-relaxed text-zinc-500">
                        Send an email to every registered user letting them know the platform is officially live. This also enables public sign-in for existing accounts.
                    </p>
                    @if ($stats['launched'])
                        <p class="mt-2 text-xs font-semibold text-emerald-700">Public sign-in is currently enabled.</p>
                    @else
                        <p class="mt-2 text-xs font-semibold text-zinc-500">The platform is currently in pre-launch mode and public sign-in is disabled.</p>
                    @endif
                </div>
            </div>

            <button
                type="button"
                wire:click="sendLaunchAnnouncement"
                wire:loading.attr="disabled"
                onclick="if (! confirm('Send the launch announcement to all registered users and enable public sign-in?')) return;"
                class="btn-primary"
            >
                <span wire:loading.remove wire:target="sendLaunchAnnouncement">
                    <x-ui.icon name="mail" class="mr-1.5 inline size-4" />
                    {{ $stats['announced_at'] ? 'Resend launch announcement' : 'Send launch announcement' }}
                </span>
                <span wire:loading wire:target="sendLaunchAnnouncement">Sending&hellip;</span>
            </button>
        </div>
    </section>

    <div class="card p-4">
        <div class="relative max-w-md">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-zinc-400" />
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name or email" class="field py-2 pl-9">
        </div>
    </div>

    @if ($users->isEmpty())
        <x-ui.empty title="No registered users match" description="New signups from the coming soon page will appear here." icon="users" />
    @else
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email address</th>
                            <th>Registered</th>
                            <th>Account status</th>
                            <th class="text-right"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr wire:key="registered-user-{{ $user->id }}">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-black text-[11px] font-bold text-white">
                                            {{ initials($user->name) }}
                                        </span>
                                        <p class="line-clamp-1 text-sm font-semibold text-ink-900">{{ $user->name }}</p>
                                    </div>
                                </td>
                                <td class="text-xs text-zinc-600">{{ $user->email }}</td>
                                <td>
                                    <p class="text-xs font-medium text-ink-900">{{ $user->created_at->format('d M Y') }}</p>
                                    <p class="text-[11px] text-zinc-400">{{ $user->created_at->diffForHumans() }}</p>
                                </td>
                                <td>
                                    @if ($user->password === null)
                                        <span class="badge-warning">Awaiting launch</span>
                                    @else
                                        <span class="badge-success">Active</span>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="startEdit({{ $user->id }})"
                                            class="btn-ghost btn-sm"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="delete({{ $user->id }})"
                                            onclick="if (! confirm('Remove this registered user?')) return;"
                                            class="btn-ghost btn-sm text-red-600 hover:border-red-200 hover:bg-red-50"
                                        >
                                            Remove
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        {{ $users->links('partials.pagination') }}
    @endif

    @if ($editingId)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-ink-900/40 p-4 sm:items-center" wire:key="edit-registered-user-{{ $editingId }}">
            <div class="card max-h-[90vh] w-full max-w-md overflow-y-auto p-5" @click.outside="$wire.cancelEdit()">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="section-title">Edit registered user</h2>
                        <p class="mt-1 text-xs text-zinc-500">Update the name or email address for this signup.</p>
                    </div>
                    <button type="button" wire:click="cancelEdit" class="text-zinc-400 hover:text-zinc-700" aria-label="Close">
                        <x-ui.icon name="x" class="size-5" />
                    </button>
                </div>

                <form wire:submit="updateUser" class="mt-5 space-y-4">
                    <div>
                        <label for="edit_name" class="field-label">Full Name</label>
                        <input id="edit_name" type="text" wire:model="edit_name" required class="field">
                        @error('edit_name') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit_email" class="field-label">Email Address</label>
                        <input id="edit_email" type="email" wire:model="edit_email" required class="field">
                        @error('edit_email') <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="cancelEdit" class="btn-ghost">Cancel</button>
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="updateUser">Save changes</span>
                            <span wire:loading wire:target="updateUser">Saving&hellip;</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
