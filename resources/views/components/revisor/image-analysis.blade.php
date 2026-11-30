<div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
    @forelse($image->labels ?? [] as $label)
        <span class="badge rounded-pill bg-dark">#{{ $label }}</span>
    @empty
        <span class="badge rounded-pill text-bg-light">{{ __('ui.noLabels') }}</span>
    @endforelse
</div>

<hr class="my-3">

@if($image->adult)
    <div class="row row-cols-3 row-cols-sm-5 g-3 justify-content-center text-center">
        <div class="col d-flex flex-column align-items-center gap-1">
            <i class="{{ $image->adult->icon() }} fs-5"></i>
            <p class="small mb-0">{{ __('ui.safeSearchAdult') }}</p>
        </div>

        <div class="col d-flex flex-column align-items-center gap-1">
            <i class="{{ $image->violence->icon() }} fs-5"></i>
            <p class="small mb-0">{{ __('ui.safeSearchViolence') }}</p>
        </div>

        <div class="col d-flex flex-column align-items-center gap-1">
            <i class="{{ $image->spoof->icon() }} fs-5"></i>
            <p class="small mb-0">{{ __('ui.safeSearchSpoof') }}</p>
        </div>

        <div class="col d-flex flex-column align-items-center gap-1">
            <i class="{{ $image->racy->icon() }} fs-5"></i>
            <p class="small mb-0">{{ __('ui.safeSearchRacy') }}</p>
        </div>

        <div class="col d-flex flex-column align-items-center gap-1">
            <i class="{{ $image->medical->icon() }} fs-5"></i>
            <p class="small mb-0">{{ __('ui.safeSearchMedical') }}</p>
        </div>
    </div>
@else
    <div class="d-flex align-items-center justify-content-center gap-2 small" role="status">
        <span class="spinner-border spinner-border-sm text-secondary" aria-hidden="true"></span>
        <span>{{ __('ui.analysisNotReady') }}</span>
        <a href="{{ request()->fullUrl() }}" class="link-secondary">{{ __('ui.reloadPage') }}</a>
    </div>
@endif
