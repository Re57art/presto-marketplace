@props(['article', 'fluid' => false])

<div class="{{ $fluid ? 'h-100 w-100' : '' }}">
    <div class="card article-card position-relative h-100 border-0 rounded-4 overflow-hidden {{ $fluid ? 'w-100' : 'article-card-fixed' }}">

        <div class="position-relative">
            <x-article.card-image :article="$article"/>
            <span class="price-tag-wrap position-absolute z-2">
                <span class="price-tag position-relative d-inline-block text-primary fs-5 lh-sm text-nowrap">{{ number_format($article->price, 2, ',', '.') }} €</span>
            </span>
        </div>
        <livewire:favorite-button
                :article="$article"
                variant="card"
                :key="'favorite-card-' . $article->id"
                class="position-absolute top-0 end-0 m-2 z-3 favorite-button"/>

        <div class="card-body d-flex flex-column pt-4">
            <h3 class="card-title fs-5 article-card-title">
                <a href="{{ route('article.show', $article) }}"
                   class="stretched-link text-body">{{ $article->title }}</a>
            </h3>
            <div class="d-flex align-items-center gap-2 small text-body mt-auto">
                <a href="{{ route('article.search', ['city' => $article->city]) }}"
                   class="text-truncate text-decoration-none text-body position-relative z-2">
                    <i class="fa-solid fa-location-dot me-1" aria-hidden="true"></i>{{ $article->city }}
                </a>
                <span aria-hidden="true">|</span>
                <a href="{{ route('article.byCategory', $article->category) }}"
                   class="fst-italic fw-bold text-decoration-none text-body position-relative z-2 flex-shrink-0">{{ __("ui.{$article->category->name}") }}</a>
            </div>
        </div>
    </div>
</div>
