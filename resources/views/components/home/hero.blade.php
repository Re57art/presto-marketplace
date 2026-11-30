<section class="bg-body-tertiary border-bottom">
    <div class="container py-5">
        <div class="row align-items-center g-4">

            <div class="col-12 col-lg-5">
                <h1 class="display-6 fw-bolder mb-3">
                    {{ __('ui.heroTitle') }} {{ __('ui.heroSubtitle') }}
                </h1>
                <p class="fs-5 text-body-secondary mb-4">{{ __('ui.heroDescription') }}</p>
                <div class="d-flex flex-wrap gap-2">
                    @auth
                        <a href="{{ route('article.create') }}" class="btn btn-lg btn-primary">
                            <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>{{ __('ui.createArticle') }}
                        </a>
                    @else
                        <a href="{{ route('register') }}" class="btn btn-lg btn-primary">{{ __('ui.registerAndSell') }}</a>
                    @endauth
                    <a href="{{ route('howItWorks') }}" class="btn btn-lg btn-outline-secondary">{{ __('ui.howItWorks') }}</a>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="5000" data-bs-pause="false">
                    <div class="carousel-inner">
                        @foreach(['hero-casa', 'hero-tempo-libero', 'hero-tech'] as $img)
                            <div class="carousel-item @if($loop->first) active @endif">
                                <img src="{{ asset('img/illustrations/'.$img.'.svg') }}" class="d-block mx-auto w-100" alt="">
                            </div>
                        @endforeach
                    </div>
                    <button class="carousel-control-prev hero-carousel-control justify-content-start d-none d-md-flex" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                        <i class="fa-solid fa-circle-chevron-left fs-2" aria-hidden="true"></i>
                        <span class="visually-hidden">{{ __('ui.previous') }}</span>
                    </button>
                    <button class="carousel-control-next hero-carousel-control justify-content-end d-none d-md-flex" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                        <i class="fa-solid fa-circle-chevron-right fs-2" aria-hidden="true"></i>
                        <span class="visually-hidden">{{ __('ui.next') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container pt-5" aria-labelledby="home-categories">
    <h2 id="home-categories" class="fs-5 mb-3">{{ __('ui.browseCategories') }}</h2>
    <ul class="list-unstyled row row-cols-3 row-cols-sm-5 g-3 mb-0">
        @foreach($categories as $category)
            <li class="col col-lg">
                <a href="{{ route('article.byCategory', $category) }}"
                   class="category-tile d-flex flex-column align-items-center gap-2 text-center text-body text-decoration-none small h-100">
                    <span class="category-tile-icon d-flex align-items-center justify-content-center rounded-circle bg-secondary-subtle text-secondary-emphasis">
                        <i class="fa-solid {{ $category->icon() }} fs-5" aria-hidden="true"></i>
                    </span>
                    {{ __("ui.{$category->name}") }}
                </a>
            </li>
        @endforeach
    </ul>
</section>
