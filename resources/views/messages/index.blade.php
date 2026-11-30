<x-layouts.app :title="__('ui.messages')">
    <div class="container my-5">

        <div class="mb-4">
            <h1>{{ __('ui.messages') }}</h1>
            <p class="mb-0">{{ __('ui.messagesSubtitle') }}</p>
        </div>


        @if($conversations->isEmpty())
            <x-ui.empty-state icon="fa-comment-dots" :href="route('article.index')" :action="__('ui.allArticles')">
                {{ __('ui.noConversationsYet') }}
            </x-ui.empty-state>
        @else
            <div class="card-login rounded-3 overflow-hidden">
                <x-messages.conversation-list :conversations="$conversations" :user="$user"/>
            </div>

            @if($conversations->hasPages())
                <div class="d-flex justify-content-center mt-5">
                    {{ $conversations->links() }}
                </div>
            @endif
        @endif
    </div>
</x-layouts.app>
