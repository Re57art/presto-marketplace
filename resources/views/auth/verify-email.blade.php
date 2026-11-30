<x-layouts.app :title="__('ui.verifyEmailTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded shadow p-5">
                <h1 class="text-secondary">{{ __('ui.verifyEmailTitle') }}</h1>

                <p class="lead mt-4">{{ __('ui.verifyEmailText') }}</p>

                @if (session('status') === 'verification-link-sent')
                    <div class="alert alert-success mt-3">{{ __('ui.verifyEmailSent') }}</div>
                @endif

                <form action="{{ route('verification.send') }}" method="POST" class="mt-4">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.verifyEmailResend') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
