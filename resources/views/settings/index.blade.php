@php
    $user = auth()->user();

    $statusMessages = [
        'profile-information-updated' => __('ui.profileUpdated'),
        'password-updated' => __('ui.passwordUpdated'),
        'two-factor-authentication-enabled' => __('ui.twoFactorEnabled'),
        'two-factor-authentication-confirmed' => __('ui.twoFactorConfirmed'),
        'two-factor-authentication-disabled' => __('ui.twoFactorDisabled'),
        'recovery-codes-generated' => __('ui.recoveryCodesGenerated'),
    ];
    $statusMessage = $statusMessages[session('status')] ?? null;

    $twoFactorPending = $user->two_factor_secret && ! $user->two_factor_confirmed_at;
    $twoFactorActive = $user->two_factor_secret && $user->two_factor_confirmed_at;

    $codesJustShown = in_array(session('status'), ['two-factor-authentication-confirmed', 'recovery-codes-generated']);
    // i codici di recupero sono sensibili: visibili solo se la password è stata confermata di recente, come fa Fortify
    $passwordRecentlyConfirmed = time() - session('auth.password_confirmed_at', 0) < config('auth.password_timeout', 10800);
@endphp

<x-layouts.app :title="__('ui.settings')">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto my-5">
                <h1 class="mb-4">{{ __('ui.settings') }}</h1>

                @if($statusMessage)
                    <div class="alert alert-success" role="status">{{ $statusMessage }}</div>
                @endif

                @if(auth()->user()->isDemoAccount())
                    <p class="small text-body-secondary border rounded-3 px-3 py-2">
                        <i class="fa-solid fa-lock me-1" aria-hidden="true"></i>{{ __('ui.demoAccountLocked') }}
                    </p>
                @endif

                <fieldset @disabled(auth()->user()->isDemoAccount())>
                <section class="card-login rounded-5 p-4 p-md-5 mt-4" aria-labelledby="profile-heading">
                    <h2 id="profile-heading" class="h4 text-secondary">{{ __('ui.profileInformation') }}</h2>
                    <p class="text-body-secondary">{{ __('ui.profileInformationText') }}</p>

                    <form action="{{ route('user-profile-information.update') }}" method="POST" class="mt-4">
                        @csrf
                        @method('PUT')
                        <div class="d-flex flex-column gap-3">
                            <x-ui.form-field name="name" label="{{ __('ui.Name') }}" bag="updateProfileInformation"
                                             :value="old('name', $user->name)" autocomplete="name" required/>

                            <div>
                                <x-ui.form-field name="email" label="{{ __('ui.Email') }}" type="email" bag="updateProfileInformation"
                                                 :value="old('email', $user->email)" autocomplete="email" required/>
                                <p class="form-text mb-0">{{ __('ui.emailChangeNotice') }}</p>
                            </div>

                            <div>
                                <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.save') }}</button>
                            </div>
                        </div>
                    </form>
                </section>

                <section class="card-login rounded-5 p-4 p-md-5 mt-4" aria-labelledby="password-heading">
                    <h2 id="password-heading" class="h4 text-secondary">{{ __('ui.updatePassword') }}</h2>
                    <p class="text-body-secondary">{{ __('ui.updatePasswordText') }}</p>

                    <form action="{{ route('user-password.update') }}" method="POST" class="mt-4">
                        @csrf
                        @method('PUT')
                        <div class="d-flex flex-column gap-3">
                            <x-ui.form-field name="current_password" label="{{ __('ui.currentPassword') }}" type="password"
                                             bag="updatePassword" autocomplete="current-password" required/>

                            <x-ui.form-field name="password" label="{{ __('ui.newPassword') }}" type="password"
                                             bag="updatePassword" autocomplete="new-password" required/>

                            <x-ui.form-field name="password_confirmation" label="{{ __('ui.ConfirmPassword') }}" type="password"
                                             bag="updatePassword" autocomplete="new-password" required/>

                            <div>
                                <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.save') }}</button>
                            </div>
                        </div>
                    </form>
                </section>

                <section class="card-login rounded-5 p-4 p-md-5 mt-4" aria-labelledby="two-factor-heading">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 id="two-factor-heading" class="h4 text-secondary mb-0">{{ __('ui.twoFactor') }}</h2>
                        @if($twoFactorActive)
                            <span class="small fw-semibold text-success-emphasis">
                                <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>{{ __('ui.active') }}
                            </span>
                        @else
                            <span class="small text-body-secondary">{{ __('ui.inactive') }}</span>
                        @endif
                    </div>
                    <p class="text-body-secondary mt-2">{{ __('ui.twoFactorText') }}</p>

                    @if($twoFactorPending)
                        <p class="fw-semibold mt-4">{{ __('ui.twoFactorPendingState') }}</p>

                        <div class="d-flex flex-column flex-md-row align-items-md-center gap-4 mt-3">
                            <div class="bg-white rounded-4 p-3 align-self-start">
                                {!! $user->twoFactorQrCodeSvg() !!}
                            </div>
                            <div>
                                <p class="small mb-1">{{ __('ui.setupKey') }}</p>
                                <code class="d-inline-block bg-white rounded-3 px-2 py-1 text-break user-select-all">{{ decrypt($user->two_factor_secret) }}</code>
                            </div>
                        </div>

                        <form action="{{ route('two-factor.confirm') }}" method="POST" class="mt-4">
                            @csrf
                            <div class="d-flex flex-column gap-3">
                                <x-ui.form-field name="code" label="{{ __('ui.twoFactorCode') }}" bag="confirmTwoFactorAuthentication"
                                                 inputmode="numeric" autocomplete="one-time-code" required/>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.confirm') }}</button>
                                    <button type="submit" form="two-factor-disable" class="btn btn-outline-secondary">{{ __('ui.cancel') }}</button>
                                </div>
                            </div>
                        </form>
                    @elseif($twoFactorActive)
                        <div class="mt-4">
                            <h3 class="h6 fw-semibold">{{ __('ui.recoveryCodes') }}</h3>
                            <p class="small text-body-secondary">{{ __('ui.recoveryCodesText') }}</p>

                            @if($codesJustShown || $passwordRecentlyConfirmed)
                                @unless($codesJustShown)
                                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse"
                                            data-bs-target="#recovery-codes" aria-expanded="false" aria-controls="recovery-codes">
                                        {{ __('ui.showRecoveryCodes') }}
                                    </button>
                                @endunless
                                <div id="recovery-codes" @class(['collapse', 'show' => $codesJustShown])>
                                    <ul class="list-unstyled row row-cols-2 g-2 bg-white rounded-4 p-3 mt-2 mb-0 font-monospace small">
                                        @foreach($user->recoveryCodes() as $recoveryCode)
                                            <li class="col">{{ $recoveryCode }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2 mt-4">
                            <form action="{{ route('two-factor.regenerate-recovery-codes') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-secondary">{{ __('ui.regenerateRecoveryCodes') }}</button>
                            </form>
                            <button type="submit" form="two-factor-disable" class="btn btn-outline-danger">{{ __('ui.disable') }}</button>
                        </div>
                    @else
                        <form action="{{ route('two-factor.enable') }}" method="POST" class="mt-4">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-orange-accedi">{{ __('ui.enable') }}</button>
                        </form>
                    @endif

                    @if($user->two_factor_secret)
                        <form id="two-factor-disable" action="{{ route('two-factor.disable') }}" method="POST" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </section>
                </fieldset>
            </div>
        </div>
    </div>
</x-layouts.app>
