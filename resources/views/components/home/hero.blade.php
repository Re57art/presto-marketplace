<section class="card-login py-5">
    <div class="container">
        <div class="row align-items-center g-4">

            <div class="col-12 col-lg-5">
                <h1 class="display-5 mb-3">
                    {{ __('ui.heroTitle') }}<br>
                    <span class="text-secondary">{{ __('ui.heroSubtitle') }}</span>
                </h1>
                <p class="fs-5 mb-4">{{ __('ui.heroDescription') }}</p>
                @auth
                    <a href="{{ route('article.create') }}" class="btn btn-lg btn-secondary">
                        {{ __('ui.createArticle') }}
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-lg btn-secondary">
                        {{ __('ui.registerAndSell') }}
                    </a>
                @endauth
            </div>

            <div class="col-12 col-lg-7 text-center">
                <img src="{{ asset('img/hero_img_01.png') }}" class="img-fluid hero-img" alt="">
            </div>
        </div>
    </div>
</section>
