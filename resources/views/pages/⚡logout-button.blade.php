<?php

use App\Livewire\Actions\Logout;
use Livewire\Component;

new class extends Component
{
    public string $label = 'Sign out';

    public string $buttonClass = 'btn-primary btn-sm';

    public string $icon = '';

    public string $title = '';

    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect(route('home'), navigate: true);
    }
};
?>

<button type="button" wire:click="logout" @class([$buttonClass]) @if ($title !== '') title="{{ $title }}" @endif>
    @if ($icon !== '')
        <x-ui.icon :name="$icon" class="size-5" />
    @endif
    @if ($label !== '')
        <span>{{ $label }}</span>
    @endif
</button>
