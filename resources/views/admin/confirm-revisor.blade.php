<x-layouts.app :title="__('ui.confirmRevisorTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded shadow p-5">
                <h1 class="text-secondary">{{ __('ui.confirmRevisorTitle') }}</h1>

                @if($user->is_revisor)
                    <p class="lead mt-4">{{ __('ui.alreadyRevisor', ['name' => $user->name]) }}</p>
                    <a href="{{ route('homepage') }}" class="btn btn-primary btn-orange-accedi mt-3">{{ __('ui.backHome') }}</a>
                @else
                    <p class="lead mt-4">{{ __('ui.confirmRevisorText', ['name' => $user->name, 'email' => $user->email]) }}</p>

                    <form action="{{ route('admin.makeRevisor', $user) }}" method="POST" class="mt-4">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.makeRevisor') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
