@props(['images', 'title'])

<div class="d-flex flex-column gap-4">
    @forelse($images as $key => $image)
        <figure class="mb-0">
            <div class="ratio ratio-4x3 rounded-3 border bg-body-tertiary overflow-hidden">
                <img src="{{ $image->getUrl() }}" class="object-fit-contain w-100 h-100"
                     alt="{{ __('ui.imageAlt', ['number' => $loop->iteration, 'title' => $title]) }}">
            </div>
            <figcaption>
                @if($images->count() > 1)
                    <p class="small text-body-secondary mt-2 mb-0">{{ __('ui.imageCount', ['number' => $loop->iteration, 'total' => $images->count()]) }}</p>
                @endif
                <x-revisor.image-analysis :image="$image"/>
            </figcaption>
        </figure>
    @empty
        <div class="ratio ratio-4x3 rounded-3 border bg-body-tertiary">
            <div class="d-flex flex-column align-items-center justify-content-center gap-2">
                <i class="fa-solid fa-thumbtack-slash fs-4" aria-hidden="true"></i>
                <p class="mb-0">{{ __('ui.noImagesUploaded') }}</p>
            </div>
        </div>
    @endforelse
</div>
