<x-layouts.app :title="__('ui.messages')">
    <div class="container my-4 my-lg-5">
        <div class="row g-0 card-login rounded-3 overflow-hidden chat-shell">
            <aside class="col-12 col-lg-4 border-end d-flex flex-column" aria-label="{{ __('ui.messages') }}">
                <h1 class="fs-5 p-3 mb-0 border-bottom">{{ __('ui.messages') }}</h1>
                <div class="overflow-auto flex-grow-1">
                    <livewire:messages.inbox/>
                </div>
            </aside>
            <div class="col-lg-8 d-none d-lg-flex flex-column align-items-center justify-content-center text-center p-5">
                <i class="fa-regular fa-comments fs-1 text-secondary mb-3" aria-hidden="true"></i>
                <p class="text-body-secondary mb-0">{{ __('ui.selectConversation') }}</p>
            </div>
        </div>
    </div>
</x-layouts.app>
