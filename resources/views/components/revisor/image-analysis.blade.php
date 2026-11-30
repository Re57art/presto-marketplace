@props(['image'])

@php
    $checks = ['adult' => 'safeSearchAdult', 'violence' => 'safeSearchViolence', 'spoof' => 'safeSearchSpoof', 'racy' => 'safeSearchRacy', 'medical' => 'safeSearchMedical'];
    $flagged = $image->adult ? $image->flaggedSafeSearch() : [];
@endphp

<div class="mt-2 small">
    @if(! $image->adult)
        <p class="d-flex align-items-center gap-2 text-body-secondary mb-0" role="status">
            <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
            {{ __('ui.analysisNotReady') }}
            <a href="{{ request()->fullUrl() }}" class="link-secondary">{{ __('ui.reloadPage') }}</a>
        </p>
    @elseif($image->analysisUnavailable())
        <p class="text-body-secondary mb-0">
            <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ __('ui.analysisUnavailable') }}
        </p>
    @elseif($flagged)
        <p class="fw-semibold text-warning-emphasis mb-1">
            <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>{{ __('ui.safeSearchFlagged', ['items' => collect($flagged)->map(fn ($c) => __('ui.'.$checks[$c]))->join(', ')]) }}
        </p>
    @else
        <p class="fw-semibold text-success-emphasis mb-1">
            <i class="fa-solid fa-circle-check me-1" aria-hidden="true"></i>{{ __('ui.safeSearchClean') }}
        </p>
    @endif

    @if($image->adult && ! $image->analysisUnavailable())
        <ul class="list-inline text-body-secondary mb-1">
            @foreach($checks as $field => $key)
                <li class="list-inline-item me-3">
                    <i class="{{ $image->{$field}->icon() }} me-1" aria-hidden="true"></i>{{ __('ui.'.$key) }}
                </li>
            @endforeach
        </ul>
    @endif

    <p class="text-body-secondary mb-0 {{ $image->analysisUnavailable() ? 'd-none' : '' }}">
        @forelse($image->labels ?? [] as $label)
            <span class="me-2">#{{ $label }}</span>
        @empty
            {{ __('ui.noLabels') }}
        @endforelse
    </p>
</div>
