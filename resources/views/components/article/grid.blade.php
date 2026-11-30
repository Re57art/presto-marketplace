@props(['articles'])

<div class="row gx-3 gx-lg-4 gy-4 gy-lg-5">
    @forelse($articles as $article)
        <div class="col-6 col-md-4 col-lg-3">
            <x-article.card :article="$article" fluid/>
        </div>
    @empty
        <div class="col-12">
            <x-ui.empty-state icon="fa-magnifying-glass" :href="route('article.index')" :action="__('ui.allArticles')">{{ $slot }}</x-ui.empty-state>
        </div>
    @endforelse
</div>

<div class="d-flex justify-content-center mt-5">
    {{ $articles->links() }}
</div>
