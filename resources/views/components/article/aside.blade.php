<div class="card-login rounded-3 p-4 article-aside">

    <a href="{{ route('article.byCategory', $article->category) }}" class="small text-body-secondary text-decoration-none">{{ __("ui.{$article->category->name}") }}</a>
    <p class="fw-bold fs-2 lh-sm my-1">{{ number_format($article->price, 2, ',', '.') }} €</p>
    <h1 class="fs-4 fw-semibold mb-2">{{ $article->title }}</h1>

    <p class="small text-body-secondary mb-4">
        <a href="{{ route('article.search', ['city' => $article->city]) }}" class="text-body-secondary text-decoration-none">{{ $article->city }}</a>
        <span aria-hidden="true">·</span>
        @if ($article->delivery_shipping)
            <span class="text-success-emphasis"><i class="fa-solid fa-truck-fast me-1" aria-hidden="true"></i>{{ __('ui.shippingShort') }}</span>
        @else
            {{ __('ui.pickupShort') }}
        @endif
    </p>

    <div class="d-grid gap-2">
        @guest
            <a href="{{ route('login') }}" class="btn btn-lg btn-primary">{{ __('ui.contactTheSeller') }}</a>
        @elseif(auth()->id() === $article->user_id)
            <a href="{{ route('messages.index') }}" class="btn btn-lg btn-outline-secondary">{{ __('ui.seeYourConversations') }}</a>
        @else
            <form action="{{ route('messages.start', $article) }}" method="POST" class="d-grid">
                @csrf
                <button type="submit" class="btn btn-lg btn-primary">{{ __('ui.contactTheSeller') }}</button>
            </form>
        @endguest

        <livewire:favorite-button
            :article="$article"
            variant="aside"
            :key="'favorite-aside-'.$article->id"/>
    </div>

    <hr class="my-4">

    <div class="d-flex align-items-center gap-3">
        <span class="avatar rounded-circle bg-secondary-subtle text-secondary-emphasis fw-bold d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
            {{ mb_strtoupper(mb_substr($article->user->name, 0, 1)) }}
        </span>
        <div class="min-w-0">
            <p class="small text-body-secondary mb-0">{{ __('ui.soldBy') }}</p>
            <p class="fw-semibold mb-0 text-truncate">{{ $article->user->name }}</p>
        </div>
    </div>

    <p class="small text-body-secondary d-flex gap-2 mt-4 mb-0">
        <i class="fa-solid fa-shield-halved mt-1" aria-hidden="true"></i>
        <span><span class="fw-semibold">{{ __('ui.shopSafely') }}.</span> {{ __('ui.doNotSendAdvancePaymentsOutsideThePlatform') }}</span>
    </p>
</div>
