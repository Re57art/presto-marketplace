<?php

use App\Models\Conversation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component {

    #[Locked]
    public ?int $activeId = null;

    #[Computed]
    public function conversations(): Collection
    {
        return Conversation::inboxFor(Auth::user())->limit(50)->get();
    }

    #[On('conversation-updated')]
    public function refreshList(): void
    {
        unset($this->conversations);
    }
};

?>

<div wire:poll.5s.visible>
    @if($this->conversations->isEmpty())
        <p class="small text-body-secondary p-3 mb-0">{{ __('ui.noConversationsYet') }}</p>
    @else
        <x-messages.conversation-list :conversations="$this->conversations" :user="auth()->user()" :active="$activeId"/>
    @endif
</div>
