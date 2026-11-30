<x-layouts.app :title="__('ui.revisorDashboard')">
    <div class="container my-4 my-lg-5">
        <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
            <h1 class="mb-0">{{ __('ui.revisorDashboard') }}</h1>
            <ul class="list-inline text-body-secondary mb-0" aria-label="{{ __('ui.reviewQueue') }}">
                <li class="list-inline-item">
                    <strong class="text-body">{{ $pendingArticles }}</strong>
                    {{ trans_choice('ui.queueNewListings', $pendingArticles) }}
                </li>
                <li class="list-inline-item ms-3">
                    <strong class="text-body">{{ $pendingRevisions }}</strong>
                    {{ trans_choice('ui.queueEdits', $pendingRevisions) }}
                </li>
            </ul>
        </div>


        @if($undoable)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded-3 px-3 py-2 mb-4">
                <p class="small mb-0">
                    {{ __($undoable->action === \App\Models\ReviewLog::ACCEPTED ? 'ui.lastAccepted' : 'ui.lastRejected', ['title' => $undoable->article->title]) }}
                </p>
                <form action="{{ route('revisor.undo') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button class="btn btn-sm btn-outline-secondary">
                        <i class="fa-solid fa-rotate-left me-1" aria-hidden="true"></i>{{ __('ui.undo') }}
                    </button>
                </form>
            </div>
        @endif

        @php
            $item = $article_to_check ?? $revision_to_check;
            $isRevision = ! $article_to_check && $revision_to_check;
        @endphp

        @if($item)
            <div class="row g-4 g-xl-5">
                <div class="col-12 col-lg-7">
                    <x-revisor.image-review
                            :images="$isRevision ? $revision_to_check->proposedImages() : $article_to_check->images"
                            :title="$item->title"/>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="card-login rounded-3 p-4">
                        @if($isRevision)
                            <p class="small fw-semibold text-body-secondary mb-1">{{ __('ui.editToReview') }}</p>
                            <p class="small text-body-secondary mb-3">{{ __('ui.revisionNotice') }}</p>
                        @else
                            <p class="small fw-semibold text-body-secondary mb-3">{{ __('ui.newListingToReview') }}</p>
                        @endif

                        <x-article.details :article="$item"/>

                        <hr class="my-4">

                        @php $seller = $isRevision ? $revision_to_check->article->user : $article_to_check->user; @endphp
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <span class="avatar rounded-circle bg-secondary-subtle text-secondary-emphasis fw-bold d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">
                                {{ mb_strtoupper(mb_substr($seller->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0">
                                <p class="small text-body-secondary mb-0">{{ $isRevision ? __('ui.editedBy') : __('ui.publishedBy') }}</p>
                                <p class="fw-semibold mb-0 text-truncate">{{ $seller->name }}</p>
                            </div>
                        </div>

                        @if($isRevision)
                            <x-revisor.accept-reject
                                    :accept-action="route('revisor.acceptRevision', $revision_to_check)"
                                    :reject-action="route('revisor.rejectRevision', $revision_to_check)"
                                    :token="$revision_to_check->token"/>
                        @else
                            <x-revisor.accept-reject
                                    :accept-action="route('revisor.accept', $article_to_check)"
                                    :reject-action="route('revisor.reject', $article_to_check)"/>
                        @endif
                    </div>
                </div>
            </div>
        @else
            <x-ui.empty-state icon="fa-check-double">{{ __('ui.noArticlesToReview') }}</x-ui.empty-state>
        @endif
    </div>
</x-layouts.app>
