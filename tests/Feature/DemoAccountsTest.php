<?php

use App\Models\User;
use Database\Seeders\UsersSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    config()->set('demo.enabled', true);
    foreach (['seller', 'revisor1', 'revisor2', 'admin'] as $role) {
        config()->set("demo.accounts.$role.password", "secret-$role-123456");
    }
});

test('the seeder creates only the four demo accounts with their roles and passwords', function () {
    $this->seed(UsersSeeder::class);

    expect(User::count())->toBe(4)
        ->and(User::where('email', 'admin@presto.it')->first())->is_admin->toBeTrue()->name->toBe('Elena Greco')
        ->and(User::where('email', 'revisor1@presto.it')->first()->is_revisor)->toBeTrue()
        ->and(User::where('email', 'demo@presto.it')->first())->is_revisor->toBeFalse()->is_admin->toBeFalse();

    expect(Hash::check('secret-admin-123456', User::where('email', 'admin@presto.it')->first()->password))->toBeTrue()
        ->and(User::whereNotNull('two_factor_secret')->count())->toBe(0);
});

test('without a configured password the account gets a random one, not a known one', function () {
    config()->set('demo.accounts.seller.password', null);
    $this->seed(UsersSeeder::class);

    $seller = User::where('email', 'demo@presto.it')->first();
    expect(Hash::check('password', $seller->password))->toBeFalse()
        ->and(Hash::check('', $seller->password))->toBeFalse();
});

test('the login page lists the demo accounts only in demo mode', function () {
    $this->get(route('login'))
        ->assertSee(__('ui.demoAccounts'))
        ->assertSee('revisor2@presto.it')
        ->assertSee('data-password="secret-admin-123456"', false);

    config()->set('demo.enabled', false);
    $this->get(route('login'))->assertDontSee(__('ui.demoAccounts'))->assertDontSee('secret-admin-123456');
});

test('demo accounts cannot enable two factor, change password or profile', function () {
    $this->seed(UsersSeeder::class);
    $admin = User::where('email', 'admin@presto.it')->first();

    $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'))->assertSessionHas('error', __('ui.demoAccountLocked'));
    $this->actingAs($admin)->put(route('user-password.update'), [
        'current_password' => 'secret-admin-123456', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!',
    ])->assertSessionHas('error');
    $this->actingAs($admin)->put(route('user-profile-information.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertSessionHas('error');

    $admin->refresh();
    expect($admin->two_factor_secret)->toBeNull()
        ->and($admin->email)->toBe('admin@presto.it')
        ->and(Hash::check('secret-admin-123456', $admin->password))->toBeTrue();

    $this->actingAs($admin)->get(route('settings'))->assertSee(__('ui.demoAccountLocked'))->assertSee('<fieldset disabled', false);
});

test('a password reset cannot be requested for a demo account', function () {
    $this->seed(UsersSeeder::class);

    $this->post(route('password.email'), ['email' => 'demo@presto.it'])->assertSessionHas('error', __('ui.demoAccountLocked'));
});

test('regular users are not affected by the demo lock', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'))->assertSessionMissing('error');

    expect($user->fresh()->two_factor_secret)->not->toBeNull();
});
