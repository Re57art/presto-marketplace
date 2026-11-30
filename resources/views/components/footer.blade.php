<footer class="bg-secondary text-white mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <p class="h3 mb-3">Presto<span class="text-primary">.it</span></p>
                <p class="mb-0 col-lg-10">{{ __('ui.footerDescription') }}</p>
            </div>

            <nav class="col-6 col-lg-3 offset-lg-1" aria-labelledby="footer-explore">
                <h2 id="footer-explore" class="fs-6 fw-bold mb-3">{{ __('ui.explore') }}</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    <li><a href="{{ route('article.index') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.allArticles') }}</a></li>
                    <li><a href="{{ route('howItWorks') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.howItWorks') }}</a></li>
                    <li><a href="{{ route('revisor.become') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.becomeRevisor') }}</a></li>
                </ul>
            </nav>

            <nav class="col-6 col-lg-3" aria-labelledby="footer-account">
                <h2 id="footer-account" class="fs-6 fw-bold mb-3">{{ __('ui.account') }}</h2>
                <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                    @auth
                        <li><a href="{{ route('article.create') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.createArticle') }}</a></li>
                        <li><a href="{{ route('article.myArticles') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.myListings') }}</a></li>
                        <li><a href="{{ route('favorites.index') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.favorites') }}</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.login') }}</a></li>
                        <li><a href="{{ route('register') }}" class="link-light link-underline-opacity-0 link-underline-opacity-100-hover">{{ __('ui.signUp') }}</a></li>
                    @endauth
                </ul>
            </nav>
        </div>

        <p class="border-top border-white border-opacity-25 mt-5 pt-4 mb-0 small">© {{ date('Y') }} Presto.it</p>
    </div>
</footer>
