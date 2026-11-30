@php
    $flash = collect([
        'success' => ['fa-circle-check', 'text-success'],
        'message' => ['fa-circle-info', 'text-secondary'],
        'error' => ['fa-circle-exclamation', 'text-danger'],
    ])->filter(fn ($style, $key) => session()->has($key));
@endphp

@if($flash->isNotEmpty())
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        @foreach($flash as $key => [$icon, $color])
            <div class="toast align-items-center border" role="{{ $key === 'error' ? 'alert' : 'status' }}"
                 aria-live="{{ $key === 'error' ? 'assertive' : 'polite' }}" aria-atomic="true" data-autoshow>
                <div class="d-flex">
                    <div class="toast-body d-flex gap-2">
                        <i class="fa-solid {{ $icon }} {{ $color }} mt-1" aria-hidden="true"></i>
                        <span>{{ session($key) }}</span>
                    </div>
                    <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="{{ __('ui.close') }}"></button>
                </div>
            </div>
        @endforeach
    </div>
@endif
