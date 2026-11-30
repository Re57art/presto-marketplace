@props(['article'])

@php $image = $article->images->first(); @endphp

@if($image)
    <img src="{{ $image->hasCrop(400, 300) ? $image->getUrl(400, 300) : $image->getUrl() }}"
         class="w-100 article-card-img object-fit-cover" alt="{{ $article->title }}">
@else
    <div class="w-100 article-card-img d-flex align-items-center justify-content-center bg-body-secondary">
        <i class="fa-solid fa-thumbtack-slash fs-5" aria-hidden="true"></i>
    </div>
@endif
