<?php

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

test('registering queues the verification email', function () {
    Notification::fake();

    $this->post(route('register'), [
        'name' => 'Mario Rossi',
        'email' => 'mario@presto.test',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $user = User::where('email', 'mario@presto.test')->firstOrFail();

    Notification::assertSentTo($user, VerifyEmail::class);
    expect(new VerifyEmail)->toBeInstanceOf(ShouldQueue::class);
});
