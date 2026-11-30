<x-layouts.app :title="__('ui.resetPasswordTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded-5 shadow p-4 p-md-5">
                <h1 class="text-secondary">{{ __('ui.resetPasswordTitle') }}</h1>

                <form action="{{ route('password.update') }}" method="POST" class="mt-5">
                    @csrf
                    <input type="hidden" name="token" value="{{ $request->route('token') }}">
                    <div class="d-flex flex-column gap-3">
                        <x-ui.form-field name="email" label="{{ __('ui.Email') }}" type="email"
                                         :value="old('email', $request->email)" autocomplete="email" required/>

                        <x-ui.form-field name="password" label="{{ __('ui.newPassword') }}" type="password"
                                         autocomplete="new-password" required autofocus/>

                        <x-ui.form-field name="password_confirmation" label="{{ __('ui.ConfirmPassword') }}" type="password"
                                         autocomplete="new-password" required/>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.resetPassword') }}</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
