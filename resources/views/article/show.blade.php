<x-layouts.app :title="$article->title">

    <div class="container my-5">

        <div class="row g-4 g-lg-5">

            <div class="col-12 col-lg-7">
                <div class="position-relative">
                    <x-article.carousel :article="$article"/>
                    <span class="price-tag-wrap position-absolute z-2">
                        <span class="price-tag position-relative d-inline-block text-primary fs-3 lh-sm text-nowrap">{{ number_format($article->price, 2, ',', '.') }} €</span>
                    </span>
                </div>
            </div>

            <div class="col-12 col-lg-5 d-flex flex-column gap-4">
                <div class="pt-3 pt-lg-0">
                    <x-article.details :article="$article" :show-meta="false" :show-price="false"/>
                </div>
                <x-article.aside :article="$article"/>
            </div>

        </div>

    </div>

</x-layouts.app>
