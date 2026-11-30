@props(['fixed' => false, 'icon' => 'fa-box-open', 'href' => null, 'action' => null])

<div {{ $attributes->class(['border border-2 border-dashed border-secondary-subtle bg-body-tertiary rounded-4 p-4 p-md-5 text-center', 'empty-state-fixed flex-shrink-0' => $fixed]) }}>
    <i class="fa-solid {{ $icon }} fs-2 text-secondary mb-3" aria-hidden="true"></i>
    <p class="mb-0">{{ $slot }}</p>
    @if($href && $action)
        <a href="{{ $href }}" class="btn btn-secondary mt-3">{{ $action }}</a>
    @endif
</div>
