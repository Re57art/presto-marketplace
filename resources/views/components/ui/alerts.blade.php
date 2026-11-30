@if(session()->hasAny(['success', 'error', 'message']))
    <div class="container my-3 d-flex justify-content-center" role="status">
        @if(session()->has('success'))
            <div class="alert alert-success mb-0">
                {{ session('success') }}
            </div>
        @elseif(session()->has('error'))
            <div class="alert alert-danger mb-0">
                {{ session('error') }}
            </div>
        @else
            <div class="alert alert-info mb-0">
                {{ session('message') }}
            </div>
        @endif
    </div>
@endif
