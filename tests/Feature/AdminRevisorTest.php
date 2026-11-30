<?php

use App\Models\User;

test('promoting a user is not possible with a GET request', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();

    $this->actingAs($admin)->get(route('admin.confirmRevisor', $user))->assertOk();

    expect($user->fresh()->is_revisor)->toBeFalse();
});

test('an admin can promote a user with a POST request', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.makeRevisor', $user))->assertRedirect(route('homepage'));

    expect($user->fresh()->is_revisor)->toBeTrue();
});

test('non admins get a 404 on admin pages', function (?bool $revisor) {
    $user = User::factory()->create(['is_revisor' => (bool) $revisor]);
    $target = User::factory()->create();

    $this->actingAs($user)->get(route('admin.confirmRevisor', $target))->assertNotFound();
    $this->actingAs($user)->post(route('admin.makeRevisor', $target))->assertNotFound();

    expect($target->fresh()->is_revisor)->toBeFalse();
})->with([false, true]);

test('guests are sent to login from admin and revisor pages', function () {
    $target = User::factory()->create();

    $this->get(route('admin.confirmRevisor', $target))->assertRedirect(route('login'));
    $this->get(route('revisor.index'))->assertRedirect(route('login'));
});

test('non revisors get a 404 on the revisor dashboard', function () {
    $this->actingAs(User::factory()->create())->get(route('revisor.index'))->assertNotFound();
});
