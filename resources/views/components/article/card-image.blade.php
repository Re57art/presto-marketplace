@props(['article'])

@php $image = $article->images->first(); @endphp

@if($image && $image->hasCrop(400, 300))
    <img src="{{ $image->getUrl(400, 300) }}" class="card-img-top article-card-img object-fit-cover"
         alt="{{ $article->title }}">
@elseif($image)
    <div class="card-img-top article-card-img d-flex flex-column align-items-center justify-content-center gap-2 bg-body-secondary placeholder-glow">
        <span class="spinner-border spinner-border-sm text-secondary" aria-hidden="true"></span>
        <span class="small">{{ __('ui.imageProcessing') }}</span>
    </div>
@else
    <div class="card-img-top article-card-img d-flex align-items-center justify-content-center bg-body-secondary">
        <i class="fa-solid fa-thumbtack-slash fs-5" aria-hidden="true"></i>
    </div>
@endif
