<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

function passwordConfirmed(): array
{
    return ['auth.password_confirmed_at' => time()];
}

test('settings page requires authentication', function () {
    $this->get(route('settings'))->assertRedirect(route('login'));
});

test('settings page requires a verified email', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('settings'))
        ->assertRedirect(route('verification.notice'));
});

test('settings page renders for a verified user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings'))
        ->assertOk()
        ->assertSee($user->email)
        ->assertSee(route('user-profile-information.update'))
        ->assertSee(route('user-password.update'))
        ->assertSee(route('two-factor.enable'));
});

test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings'))
        ->put(route('user-profile-information.update'), [
            'name' => 'Nuovo Nome',
            'email' => $user->email,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings'))
        ->assertSessionHas('status', 'profile-information-updated');

    expect($user->fresh()->name)->toBe('Nuovo Nome');
});

test('password can be updated with the right current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'NuovaPassword123!',
            'password_confirmation' => 'NuovaPassword123!',
        ])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'password-updated');

    expect(Hash::check('NuovaPassword123!', $user->fresh()->password))->toBeTrue();
});

test('password is not updated with a wrong current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('settings'))
        ->put(route('user-password.update'), [
            'current_password' => 'sbagliata',
            'password' => 'NuovaPassword123!',
            'password_confirmation' => 'NuovaPassword123!',
        ])
        ->assertSessionHasErrorsIn('updatePassword', 'current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('enabling two factor authentication requires password confirmation', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('two-factor.enable'))
        ->assertRedirect(route('password.confirm'));
});

test('two factor authentication can be enabled and confirmed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->from(route('settings'))
        ->post(route('two-factor.enable'))
        ->assertSessionHas('status', 'two-factor-authentication-enabled');

    $user->refresh();
    expect($user->two_factor_secret)->not->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->get(route('settings'))
        ->assertOk()
        ->assertSee('<svg', false)
        ->assertSee(decrypt($user->two_factor_secret))
        ->assertSee(route('two-factor.confirm'));

    $code = app(Google2FA::class)->getCurrentOtp(decrypt($user->two_factor_secret));

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->from(route('settings'))
        ->post(route('two-factor.confirm'), ['code' => $code])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'two-factor-authentication-confirmed');

    $user->refresh();
    expect($user->two_factor_confirmed_at)->not->toBeNull();

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->get(route('settings'))
        ->assertSee($user->recoveryCodes()[0])
        ->assertSee(route('two-factor.regenerate-recovery-codes'))
        ->assertSee(route('two-factor.disable'));
});

test('two factor confirmation fails with a wrong code', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->post(route('two-factor.enable'));

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->from(route('settings'))
        ->post(route('two-factor.confirm'), ['code' => '000000'])
        ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

    expect($user->fresh()->two_factor_confirmed_at)->toBeNull();
});

test('recovery codes can be regenerated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(passwordConfirmed())->post(route('two-factor.enable'));
    $before = $user->fresh()->recoveryCodes();

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->from(route('settings'))
        ->post(route('two-factor.regenerate-recovery-codes'))
        ->assertSessionHas('status', 'recovery-codes-generated');

    expect($user->fresh()->recoveryCodes())->not->toBe($before);
});

test('two factor authentication can be disabled', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(passwordConfirmed())->post(route('two-factor.enable'));

    $this->actingAs($user)
        ->withSession(passwordConfirmed())
        ->from(route('settings'))
        ->delete(route('two-factor.disable'))
        ->assertSessionHas('status', 'two-factor-authentication-disabled');

    $user->refresh();
    expect($user->two_factor_secret)->toBeNull()
        ->and($user->two_factor_confirmed_at)->toBeNull();
});

test('confirm password view renders', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertSee(route('password.confirm'));
});

test('two factor challenge view renders', function () {
    $user = User::factory()->create();

    $this->withSession(['login.id' => $user->id])
        ->get(route('two-factor.login'))
        ->assertOk()
        ->assertSee(route('two-factor.login'))
        ->assertSee('recovery_code');
});

test('password reset views render', function () {
    $this->get(route('password.request'))->assertOk()->assertSee(route('password.email'));

    $this->get(route('password.reset', ['token' => 'token-di-prova', 'email' => 'mario@presto.test']))
        ->assertOk()
        ->assertSee('token-di-prova')
        ->assertSee('mario@presto.test');
});

test('settings links in the navbar point to the settings page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('homepage'))
        ->assertSee(route('settings'));
});
