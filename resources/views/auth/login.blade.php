<x-layouts.app :title="__('ui.Login')">
    <div class="container">
        <div class="row justify-content-center g-4 my-5">
            <div class="col-lg-6">
                <div class="card-login rounded-3 p-4 p-md-5 h-100">
                <h1>{{ __('ui.Login') }}</h1>

                @if (session('status'))
                    <div class="alert alert-success mt-4" role="status">{{ session('status') }}</div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="mt-5">
                    @csrf
                    <div class="d-flex flex-column gap-3">

                        <x-ui.form-field name="email" label="{{ __('ui.Email') }}" type="email"/>

                        <div>
                            <x-ui.form-field name="password" label="{{ __('ui.Password') }}" type="password"/>
                            <a href="{{ route('password.request') }}" class="small">{{ __('ui.forgotPassword') }}</a>
                        </div>

                        <div class="mt-3 d-flex justify-content-between align-items-center">
                            <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.Login') }}</button>
                            <p class="m-0">{{ __('ui.DontHaveAccount') }} <a href="{{route('register')}}">{{ __('ui.Register') }}</a></p>
                        </div>
                    </div>
                </form>

                </div>
            </div>

            @if(config('demo.enabled'))
                <aside class="col-lg-4" aria-labelledby="demo-accounts">
                    <div class="demo-card rounded-3 p-4 h-100">
                        <p class="small fw-semibold text-secondary-emphasis mb-1">
                            <i class="fa-solid fa-flask me-1" aria-hidden="true"></i>Demo
                        </p>
                        <h2 id="demo-accounts" class="fs-5 mb-1">{{ __('ui.demoAccounts') }}</h2>
                        <p class="small text-body-secondary mb-3">{{ __('ui.demoAccountsText') }}</p>
                        <ul class="list-unstyled d-flex flex-column gap-2 mb-0">
                            @foreach(config('demo.accounts') as $role => $account)
                                @continue(! $account['password'])
                                <li>
                                    <button type="button" class="demo-account w-100 text-start d-flex align-items-center gap-3 border rounded-3 bg-body p-2"
                                            data-demo-login data-email="{{ $account['email'] }}" data-password="{{ $account['password'] }}"
                                            aria-pressed="false" aria-label="{{ __('ui.demoUseAs', ['role' => __('ui.demoRole_'.$role)]) }}">
                                        <span class="avatar-sm rounded-circle bg-secondary-subtle text-secondary-emphasis fw-bold d-flex align-items-center justify-content-center flex-shrink-0" aria-hidden="true">{{ mb_substr($account['name'], 0, 1) }}</span>
                                        <span class="min-w-0 flex-grow-1">
                                            <span class="d-block fw-semibold text-truncate">{{ $account['name'] }}</span>
                                            <span class="d-block small text-body-secondary text-truncate">{{ __('ui.demoRole_'.$role) }} · {{ $account['email'] }}</span>
                                        </span>
                                        <i class="fa-solid fa-arrow-right-to-bracket text-secondary flex-shrink-0 me-1" aria-hidden="true"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </aside>
            @endif
        </div>
    </div>
</x-layouts.app>
