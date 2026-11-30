<x-layouts.app>
    <div class="container my-5">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1>{{ __('ui.myFavorites')}}</h1>

                <p class="mb-0">
                    {{ __('ui.hereYouCanFindAllSavedListings')}}
                </p>
            </div>
        </div>

        <x-ui.alerts/>

        <div class="row gx-3 gx-lg-4 gy-4 gy-lg-5">
            @forelse ($favorites as $article)
                <div class="col-6 col-md-4 col-lg-3">
                    <x-article.card
                        :article="$article"
                        fluid
                    />
                </div>
            @empty
                <div class="col-12">
                    <x-ui.empty-state icon="fa-carrot" :href="route('article.index')" :action="__('ui.allArticles')">
                        {{ __('ui.noFavoriteListingsYet')}}
                    </x-ui.empty-state>
                </div>
            @endforelse
        </div>

        @if ($favorites->hasPages())
            <div class="d-flex justify-content-center mt-5">
                {{ $favorites->links() }}
            </div>
        @endif

    </div>
</x-layouts.app>