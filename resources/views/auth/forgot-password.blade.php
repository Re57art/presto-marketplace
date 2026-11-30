<x-layouts.app :title="__('ui.forgotPasswordTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded-5 shadow p-4 p-md-5">
                <h1 class="text-secondary">{{ __('ui.forgotPasswordTitle') }}</h1>
                <p class="lead mt-4">{{ __('ui.forgotPasswordText') }}</p>

                @if (session('status'))
                    <div class="alert alert-success" role="status">{{ session('status') }}</div>
                @endif

                <form action="{{ route('password.email') }}" method="POST" class="mt-4">
                    @csrf
                    <div class="d-flex flex-column gap-3">
                        <x-ui.form-field name="email" label="{{ __('ui.Email') }}" type="email"
                                         :value="old('email')" autocomplete="email" required autofocus/>

                        <div class="mt-3 d-flex flex-wrap gap-3 justify-content-between align-items-center">
                            <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.sendResetLink') }}</button>
                            <a href="{{ route('login') }}">{{ __('ui.backToLogin') }}</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
