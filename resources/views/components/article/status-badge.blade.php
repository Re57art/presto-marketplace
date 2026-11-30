@props(['article'])

@if($article->is_accepted === null)
    <span class="badge rounded-pill text-bg-info">{{ __('ui.listingUnderReview')}}</span>
@elseif($article->is_accepted === false)
    <span class="badge rounded-pill text-bg-danger">{{ __('ui.listingRejected')}}</span>
@elseif($article->hasPendingRevision())
    <span class="badge rounded-pill text-bg-warning">{{ __('ui.onlinePendingReviewEdit')}}</span>
@else
    <span class="badge rounded-pill text-bg-success">{{ __('ui.listingOnline')}}</span>
@endif
