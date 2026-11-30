<x-layouts.app :title="__('ui.confirmPasswordTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded-5 shadow p-4 p-md-5">
                <h1 class="text-secondary">{{ __('ui.confirmPasswordTitle') }}</h1>
                <p class="lead mt-4">{{ __('ui.confirmPasswordText') }}</p>

                <form action="{{ route('password.confirm') }}" method="POST" class="mt-4">
                    @csrf
                    <div class="d-flex flex-column gap-3">
                        <x-ui.form-field name="password" label="{{ __('ui.Password') }}" type="password"
                                         autocomplete="current-password" required autofocus/>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.confirm') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
