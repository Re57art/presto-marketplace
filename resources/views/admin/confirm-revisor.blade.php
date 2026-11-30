<x-layouts.app :title="__('ui.confirmRevisorTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto">
                <div class="card-login rounded-3 p-4 p-md-5">
                    <h1 class="fs-3">{{ __('ui.confirmRevisorTitle') }}</h1>

                    @if(! $user)
                        <p class="mt-3">{{ __('ui.revisorRequestNotFound') }}</p>
                        <a href="{{ route('homepage') }}" class="btn btn-outline-secondary mt-2">{{ __('ui.backHome') }}</a>
                    @else
                        <p class="mt-3">{{ __('ui.confirmRevisorText', ['name' => $user->name, 'email' => $user->email]) }}</p>

                        <form action="{{ route('admin.makeRevisor', $token) }}" method="POST" class="mt-4">
                            @csrf
                            <button type="submit" class="btn btn-primary">{{ __('ui.makeRevisor') }}</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
