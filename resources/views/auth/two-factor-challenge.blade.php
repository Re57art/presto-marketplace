@php
    $useRecovery = $errors->has('recovery_code');
@endphp

<x-layouts.app :title="__('ui.twoFactorChallengeTitle')">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 my-5 mx-auto card-login rounded-5 shadow p-4 p-md-5">
                <h1 class="text-secondary">{{ __('ui.twoFactorChallengeTitle') }}</h1>

                <ul class="nav nav-pills mt-4" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button @class(['nav-link', 'active' => ! $useRecovery]) id="tab-code" type="button" role="tab"
                                data-bs-toggle="pill" data-bs-target="#pane-code" aria-controls="pane-code"
                                aria-selected="{{ $useRecovery ? 'false' : 'true' }}">
                            {{ __('ui.useAuthCode') }}
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button @class(['nav-link', 'active' => $useRecovery]) id="tab-recovery" type="button" role="tab"
                                data-bs-toggle="pill" data-bs-target="#pane-recovery" aria-controls="pane-recovery"
                                aria-selected="{{ $useRecovery ? 'true' : 'false' }}">
                            {{ __('ui.useRecoveryCode') }}
                        </button>
                    </li>
                </ul>

                <div class="tab-content mt-4">
                    <div @class(['tab-pane fade', 'show active' => ! $useRecovery]) id="pane-code" role="tabpanel" aria-labelledby="tab-code">
                        <p>{{ __('ui.twoFactorChallengeText') }}</p>
                        <form action="{{ route('two-factor.login') }}" method="POST">
                            @csrf
                            <div class="d-flex flex-column gap-3">
                                <x-ui.form-field name="code" label="{{ __('ui.twoFactorCode') }}"
                                                 inputmode="numeric" autocomplete="one-time-code"/>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.Login') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <div @class(['tab-pane fade', 'show active' => $useRecovery]) id="pane-recovery" role="tabpanel" aria-labelledby="tab-recovery">
                        <p>{{ __('ui.twoFactorChallengeRecoveryText') }}</p>
                        <form action="{{ route('two-factor.login') }}" method="POST">
                            @csrf
                            <div class="d-flex flex-column gap-3">
                                <x-ui.form-field name="recovery_code" label="{{ __('ui.recoveryCode') }}" autocomplete="off"/>
                                <div class="mt-3">
                                    <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.Login') }}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
