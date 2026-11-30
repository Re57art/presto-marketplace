@php $carouselId = 'article-carousel-'.$article->id; @endphp

@if($article->images->count())

    <div id="{{ $carouselId }}" class="carousel slide w-100">

        @if($article->images->count() > 1)
            <div class="carousel-indicators">
                @foreach($article->images as $image)
                    <button type="button" data-bs-target="#{{ $carouselId }}"
                            data-bs-slide-to="{{ $loop->index }}"
                            aria-label="{{ __('ui.imageAlt', ['number' => $loop->iteration, 'title' => $article->title]) }}"
                            @if($loop->first) class="active" aria-current="true" @endif>
                    </button>
                @endforeach
            </div>
        @endif

        <div class="carousel-inner rounded-4 overflow-hidden bg-white">
            @foreach($article->images as $image)
                <div class="carousel-item ratio ratio-4x3 @if($loop->first) active @endif">
                    <img src="{{ $image->getUrl() }}" class="d-block w-100 h-100 object-fit-contain"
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
        @endif
    </div>
@else
    <div class="ratio ratio-4x3 rounded-4 overflow-hidden bg-body-secondary">
        <div class="d-flex align-items-center justify-content-center">
            <i class="fa-solid fa-thumbtack-slash fs-5" aria-hidden="true"></i>
        </div>
    </div>
@endif
