<x-layouts.app :title="$article->title">

    <div class="container my-4 my-lg-5">

        @php
            $previous = url()->previous();
            $back = str_starts_with($previous, url('/')) && $previous !== url()->current() ? $previous : route('article.index');
        @endphp
        <a href="{{ $back }}" class="d-inline-block small text-body-secondary text-decoration-none mb-4">
            <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i>{{ __('ui.back') }}
        </a>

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

            @if(auth()->user()?->is_admin)
                <section class="col-12 col-lg-7" aria-labelledby="article-history">
                    <h2 id="article-history" class="fs-5 mb-3">{{ __('ui.reviewHistory') }}</h2>
                    @php $logs = $article->reviewLogs()->reorder()->oldest('id')->with('user')->get(); @endphp
                    @if($logs->isEmpty())
                        <p class="small text-body-secondary mb-0">{{ __('ui.noHistory') }}</p>
                    @else
                        <ol class="list-unstyled border-start ps-3 mb-0">
                            @foreach($logs as $log)
                                <li class="mb-2">
                                    <span class="fw-semibold">{{ __('ui.log_'.$log->action) }}</span>
                                    <span class="small text-body-secondary">
                                        · {{ $log->user?->name ?? __('ui.deletedUser') }}
                                        · <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->translatedFormat('j F Y, H:i') }}</time>
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endif

        </div>

    </div>

</x-layouts.app>
