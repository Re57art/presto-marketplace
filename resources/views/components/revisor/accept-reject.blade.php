@props(['acceptAction', 'rejectAction', 'token' => null])

<div class="d-grid gap-2">
    <form action="{{ $acceptAction }}" method="POST" class="d-grid">
        @csrf
        @method('PATCH')
        @if($token)
            <input type="hidden" name="token" value="{{ $token }}">
        @endif
        <button class="btn btn-lg btn-secondary">
            <i class="fa-solid fa-check me-2" aria-hidden="true"></i>{{ __('ui.accept') }}
        </button>
    </form>

    <form action="{{ $rejectAction }}" method="POST" class="d-grid">
        @csrf
        @method('PATCH')
        @if($token)
            <input type="hidden" name="token" value="{{ $token }}">
        @endif
        <button class="btn btn-outline-danger">
            <i class="fa-solid fa-xmark me-2" aria-hidden="true"></i>{{ __('ui.reject') }}
        </button>
    </form>
</div>
