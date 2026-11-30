<x-layouts.app>
    <section class="container my-5">

        <div class="mb-4">
            <h1 class="mb-0">{{ __("ui.{$category->name}") }}</h1>
        </div>

        <x-article.grid :articles="$articles">{{ __('ui.noArticles')}}</x-article.grid>

    </section>
</x-layouts.app>
