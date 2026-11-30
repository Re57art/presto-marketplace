<x-layouts.app>
    <div class="container my-5">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1>{{ __('ui.myListings') }}</h1>
                <p class=" mb-0">
                    {{ __('ui.manageListings') }}
                </p>
            </div>

            <a href="{{ route('article.create') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>{{ __('ui.newListing') }}
            </a>
        </div>

        <x-ui.alerts/>

        <div class="row gx-3 gx-lg-4 gy-4 gy-lg-5">
            @forelse ($articles as $article)
                <div class="col-12 col-sm-6 col-lg-4">
                    <x-article.owner-card :article="$article"/>
                </div>
            @empty
                <div class="col-12">
                    <x-ui.empty-state icon="fa-tag" :href="route('article.create')" :action="__('ui.createArticle')">{{ __('ui.noListingsYet') }}</x-ui.empty-state>
                </div>
            @endforelse
        </div>
    </div>
</x-layouts.app>