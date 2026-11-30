@props(['article'])

<div>
    <p class="small text-body-secondary mb-1">{{ __("ui.{$article->category->name}") }}</p>
    <p class="fw-bold fs-2 lh-sm mb-1">{{ number_format($article->price, 2, ',', '.') }} €</p>
    <h2 class="fs-4 fw-semibold mb-2">{{ $article->title }}</h2>
    <p class="small mb-3 {{ $article->delivery_shipping ? 'text-success-emphasis' : 'text-body-secondary' }}">
        <span class="text-body-secondary">{{ $article->city }}</span>
        <span class="text-body-secondary" aria-hidden="true">·</span>
        @if($article->delivery_shipping)
            <i class="fa-solid fa-truck-fast me-1" aria-hidden="true"></i>{{ __('ui.shippingShort') }}
        @else
            {{ __('ui.pickupShort') }}
        @endif
    </p>
    <p class="article-description mb-0">{{ $article->description }}</p>
</div>
