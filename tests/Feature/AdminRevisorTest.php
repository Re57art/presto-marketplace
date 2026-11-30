<?php

use App\Mail\BecomeRevisor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

function signedConfirm(string $token): string
{
    return URL::temporarySignedRoute('admin.confirmRevisor', now()->addDay(), ['token' => $token], absolute: false);
}

test('the email link uses a random token, not the user id, and only works signed', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();
    $token = $user->createRevisorRequestToken();

    expect(signedConfirm($token))->not->toContain('/'.$user->id.'?')
        ->and($user->fresh()->revisor_request_token)->toBe(hash('sha256', $token))->not->toBe($token);

    $this->actingAs($admin)->get(route('admin.confirmRevisor', $token))->assertForbidden();
    $this->actingAs($admin)->get(signedConfirm($token))->assertOk()->assertSee($user->email);
    $this->actingAs($admin)->get(signedConfirm('wrong-token'))->assertOk()->assertSee(__('ui.revisorRequestNotFound'));

    $expired = signedConfirm($token);
    $this->travel(2)->days();
    $this->actingAs($admin)->get($expired)->assertForbidden();
});

test('an admin promotes the applicant once, then the token is gone', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();
    $token = $user->createRevisorRequestToken();

    $this->actingAs($admin)->post(route('admin.makeRevisor', $token))->assertRedirect(route('homepage'));
    expect($user->fresh())->is_revisor->toBeTrue()->revisor_request_token->toBeNull();

    $this->actingAs($admin)->post(route('admin.makeRevisor', $token))->assertSessionHas('error', __('ui.revisorRequestNotFound'));
});

test('a stored hash cannot be used as the token', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();
    $user->createRevisorRequestToken();

    $this->actingAs($admin)->post(route('admin.makeRevisor', $user->fresh()->revisor_request_token))->assertSessionHas('error');
    expect($user->fresh()->is_revisor)->toBeFalse();
});

test('applying stores a hashed token and the email carries a signed token link', function () {
    Mail::fake();
    User::factory()->create(['is_admin' => true]);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('revisor.becomeMail'), [
        'why' => 'Mi piace aiutare la community',
        'curriculum' => UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 cv'),
    ]);

    expect($user->fresh()->revisor_request_token)->toHaveLength(64);
    Mail::assertQueued(BecomeRevisor::class, function ($mail) use ($user) {
        $html = $mail->render();

        return str_contains($html, '/admin/candidature/'.$mail->token.'?expires=') && str_contains($html, 'signature=')
            && hash('sha256', $mail->token) === $user->fresh()->revisor_request_token;
    });
});

test('non admins get a 404 on admin pages', function (?bool $revisor) {
    $user = User::factory()->create(['is_revisor' => (bool) $revisor]);
    $target = User::factory()->create();

    $token = $target->createRevisorRequestToken();
    $this->actingAs($user)->get(URL::signedRoute('admin.confirmRevisor', ['token' => $token], absolute: false))->assertNotFound();
    $this->actingAs($user)->post(route('admin.makeRevisor', $token))->assertNotFound();

    expect($target->fresh()->is_revisor)->toBeFalse();
})->with([false, true]);

test('guests are sent to login from admin and revisor pages', function () {
    $target = User::factory()->create();

    $this->get(route('admin.confirmRevisor', 'token'))->assertRedirect(route('login'));
    $this->get(route('revisor.index'))->assertRedirect(route('login'));
});

test('non revisors get a 404 on the revisor dashboard', function () {
    $this->actingAs(User::factory()->create())->get(route('revisor.index'))->assertNotFound();
});
