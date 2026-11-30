@props(['article', 'fluid' => false])

<div class="{{ $fluid ? 'h-100 w-100' : '' }}">
    <div class="article-card position-relative h-100 d-flex flex-column {{ $fluid ? 'w-100' : 'article-card-fixed' }}">

        <div class="position-relative rounded-3 overflow-hidden">
            <x-article.card-image :article="$article"/>
        </div>
        <livewire:favorite-button
                :article="$article"
                variant="card"
                :key="'favorite-card-' . $article->id"
                class="position-absolute top-0 end-0 m-2 z-3 favorite-button"/>

        <div class="d-flex flex-column flex-grow-1 pt-2">
            <a href="{{ route('article.byCategory', $article->category) }}"
               class="small text-body-secondary text-decoration-none text-truncate position-relative z-2">{{ __("ui.{$article->category->name}") }}</a>
            <p class="fw-bold fs-5 lh-sm my-1">{{ number_format($article->price, 2, ',', '.') }} €</p>
            <h3 class="fs-6 fw-normal lh-sm article-card-title mb-1">
                <a href="{{ route('article.show', $article) }}"
                   class="stretched-link text-body text-decoration-none">{{ $article->title }}</a>
            </h3>
            <p class="d-flex gap-1 small text-body-secondary mt-auto mb-0">
                <span class="text-truncate">{{ $article->city }}</span>
                <span aria-hidden="true">·</span>
                @if($article->delivery_shipping)
                    <span class="text-success-emphasis text-nowrap flex-shrink-0">
                        <i class="fa-solid fa-truck-fast me-1" aria-hidden="true"></i>{{ __('ui.shippingShort') }}
                    </span>
                @else
                    <span class="text-nowrap flex-shrink-0">{{ __('ui.pickupShort') }}</span>
                @endif
            </p>
        </div>
    </div>
</div>
