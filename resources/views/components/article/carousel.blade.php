@php $carouselId = 'article-carousel-'.$article->id; @endphp

@if($article->images->count())

    <div id="{{ $carouselId }}" class="carousel slide">

        <div class="carousel-inner rounded-3 border bg-body-tertiary">
            @foreach($article->images as $image)
                <div class="carousel-item ratio ratio-4x3 @if($loop->first) active @endif">
                    <img src="{{ $image->hasCrop(1200, 900) ? $image->getUrl(1200, 900) : $image->getUrl() }}" class="d-block w-100 h-100 object-fit-contain"
                         alt="{{ __('ui.imageAlt', ['number' => $loop->iteration, 'title' => $article->title]) }}">
                </div>
            @endforeach
        </div>

        @if($article->images->count() > 1)
            <button class="carousel-control-prev" type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">{{ __('ui.previous') }}</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">{{ __('ui.next') }}</span>
            </button>

            <div class="carousel-indicators article-thumbs position-static d-flex justify-content-start gap-2 m-0 mt-3">
                @foreach($article->images as $image)
                    <button type="button" data-bs-target="#{{ $carouselId }}" data-bs-slide-to="{{ $loop->index }}"
                            class="article-thumb rounded-2 border overflow-hidden p-0 @if($loop->first) active @endif"
                            @if($loop->first) aria-current="true" @endif
                            aria-label="{{ __('ui.imageAlt', ['number' => $loop->iteration, 'title' => $article->title]) }}">
                        <img src="{{ $image->hasCrop(400, 300) ? $image->getUrl(400, 300) : $image->getUrl() }}" class="w-100 h-100 object-fit-cover" alt="">
                    </button>
                @endforeach
            </div>
        @endif
    </div>
@else
    <div class="ratio ratio-4x3 rounded-3 border bg-body-tertiary">
        <div class="d-flex align-items-center justify-content-center">
            <i class="fa-solid fa-thumbtack-slash fs-5" aria-hidden="true"></i>
        </div>
    </div>
@endif
