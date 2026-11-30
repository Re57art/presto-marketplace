@props(['article'])

@php
    [$color, $label] = match (true) {
        $article->is_accepted === null => ['text-info-emphasis', 'ui.listingUnderReview'],
        $article->is_accepted === false => ['text-danger-emphasis', 'ui.listingRejected'],
        $article->hasPendingRevision() => ['text-warning-emphasis', 'ui.onlinePendingReviewEdit'],
        default => ['text-success-emphasis', 'ui.listingOnline'],
    };
@endphp

<span {{ $attributes->class(['small fw-semibold', $color]) }}>
    <i class="fa-solid fa-circle fa-2xs me-1" aria-hidden="true"></i>{{ __($label) }}
</span>
