<section class="container py-4 my-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h2 class="mb-1">{{ __('ui.latestArticles') }}</h2>
            <p class="mb-0">{{ __('ui.browseLatestArticles') }}</p>
        </div>
        <a href="{{ route('article.index') }}" class="btn btn-outline-secondary">{{ __('ui.viewAll') }}</a>
    </div>

    @if($articles->isNotEmpty())
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            @foreach($articles as $article)
                <div class="col">
                    <x-article.card :article="$article" fluid/>
                </div>
            @endforeach
        </div>
    @else
        <x-ui.empty-state icon="fa-box-open" :href="route('article.create')" :action="__('ui.createArticle')">
            {{ __('ui.noArticlesYet') }}
        </x-ui.empty-state>
    @endif
</section>
