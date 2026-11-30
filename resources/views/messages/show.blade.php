<x-layouts.app :title="__('ui.messages')">
    <div class="container my-4 my-lg-5">
        <div class="row g-0 card-login rounded-3 overflow-hidden chat-shell">
            <aside class="col-lg-4 border-end d-none d-lg-flex flex-column" aria-label="{{ __('ui.messages') }}">
                <h1 class="fs-5 p-3 mb-0 border-bottom">{{ __('ui.messages') }}</h1>
                <div class="overflow-auto flex-grow-1">
                    <x-messages.conversation-list :conversations="$conversations" :user="$user" :active="$conversation->id"/>
                </div>
            </aside>
            <div class="col-12 col-lg-8 d-flex flex-column">
                <livewire:messages.conversation :conversation="$conversation"/>
            </div>
        </div>
    </div>
</x-layouts.app>
