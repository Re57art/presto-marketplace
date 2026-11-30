<x-layouts.app :title="$article->title">

    <div class="container my-4 my-lg-5">

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('homepage') }}" class="link-secondary">{{ __('ui.home') }}</a></li>
                <li class="breadcrumb-item"><a href="{{ route('article.byCategory', $article->category) }}" class="link-secondary">{{ __("ui.{$article->category->name}") }}</a></li>
                <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $article->title }}</li>
            </ol>
        </nav>

        <div class="row g-4 g-xl-5">

            <div class="col-12 col-lg-7">
                <x-article.carousel :article="$article"/>
            </div>

            <div class="col-12 col-lg-5">
                <x-article.aside :article="$article"/>
            </div>

            <section class="col-12 col-lg-7" aria-labelledby="article-description">
                <h2 id="article-description" class="fs-5 mb-2">{{ __('ui.formDescription') }}</h2>
                <p class="mb-2 article-description">{{ $article->description }}</p>
                <p class="small text-body-secondary mb-0">{{ __('ui.publishedOn', ['date' => $article->created_at->translatedFormat('j F Y')]) }}</p>
            </section>

        </div>

    </div>

</x-layouts.app>
