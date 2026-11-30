@props(['article'])

<div class="article-card h-100 d-flex flex-column">
    <div class="position-relative rounded-3 overflow-hidden">
        <x-article.card-image :article="$article"/>
    </div>

    <div class="d-flex flex-column flex-grow-1 pt-2">
        <x-article.status-badge :article="$article"/>
        <p class="fw-bold fs-5 lh-sm my-1">{{ number_format($article->price, 2, ',', '.') }} €</p>
        <h2 class="fs-6 fw-normal lh-sm article-card-title mb-1">
            @if($article->is_accepted)
                <a href="{{ route('article.show', $article) }}" class="text-body text-decoration-none">{{ $article->title }}</a>
            @else
                {{ $article->title }}
            @endif
        </h2>
        <p class="small text-body-secondary article-card-title mb-3">{{ $article->description }}</p>

        <div class="d-flex gap-2 mt-auto">
            <a href="{{ route('article.edit', $article) }}" class="btn btn-sm btn-secondary">
                <i class="fa-solid fa-pen me-1" aria-hidden="true"></i>{{ __('ui.edit')}}
            </a>
            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                    data-bs-target="#delete-article-{{ $article->id }}">
                <i class="fa-solid fa-trash me-1" aria-hidden="true"></i>{{ __('ui.delete')}}
            </button>
        </div>
    </div>
</div>

<div class="modal fade" id="delete-article-{{ $article->id }}" tabindex="-1"
     aria-labelledby="delete-article-label-{{ $article->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4">
            <div class="modal-header border-0">
                <h2 class="modal-title fs-5" id="delete-article-label-{{ $article->id }}">{{ __('ui.deleteTitle') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('ui.close') }}"></button>
            </div>
            <div class="modal-body">
                {{ __('ui.deleteConfirm', ['title' => $article->title]) }}
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('ui.cancel') }}</button>
                <form action="{{ route('article.destroy', $article) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-primary">{{ __('ui.delete') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
