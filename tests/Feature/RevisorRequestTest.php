<?php

use App\Mail\BecomeRevisor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function revisorRequest(array $overrides = []): array
{
    return [
        'why' => 'Mi piace aiutare la community',
        'curriculum' => UploadedFile::fake()->createWithContent('cv.pdf', '%PDF-1.4 cv'),
        ...$overrides,
    ];
}

test('the revisor request is queued to each admin with the CV attached and nothing kept on disk', function () {
    Mail::fake();
    Storage::fake('local');
    $admins = User::factory()->count(2)->create(['is_admin' => true]);
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('revisor.becomeMail'), revisorRequest())->assertRedirect(route('homepage'));

    Mail::assertQueuedCount(2);
    foreach ($admins as $admin) {
        Mail::assertQueued(BecomeRevisor::class, fn (BecomeRevisor $mail) => $mail->hasTo($admin->email)
            && count($mail->to) === 1
            && $mail->user->is($user)
            && base64_decode($mail->curriculum) === '%PDF-1.4 cv');
    }

    expect(Storage::disk('local')->allFiles())->toBeEmpty();
});

test('without admins the request goes to the configured address', function () {
    Mail::fake();
    config()->set('mail.admin_address', 'fallback@presto.test');

    $this->actingAs(User::factory()->create())->post(route('revisor.becomeMail'), revisorRequest());

    Mail::assertQueued(BecomeRevisor::class, fn (BecomeRevisor $mail) => $mail->hasTo('fallback@presto.test'));
});

test('only valid requests count towards the limit', function () {
    Mail::fake();
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->actingAs($user)->post(route('revisor.becomeMail'), revisorRequest(['why' => '']));
    }

    foreach (range(1, 3) as $i) {
        $this->actingAs($user)->post(route('revisor.becomeMail'), revisorRequest())->assertSessionHasNoErrors();
    }
    Mail::assertQueuedCount(3);

    $this->actingAs($user)->post(route('revisor.becomeMail'), revisorRequest())->assertSessionHas('error');
    Mail::assertQueuedCount(3);
});

test('the CV must be a document', function () {
    Mail::fake();

    $this->actingAs(User::factory()->create())->post(route('revisor.becomeMail'), [
        'why' => 'Mi piace aiutare la community',
        'curriculum' => UploadedFile::fake()->create('cv.php', 10, 'application/x-php'),
    ])->assertSessionHasErrors('curriculum');

    Mail::assertNothingQueued();
});

test('the mail attaches the CV with its original name', function () {
    $mail = new BecomeRevisor(User::factory()->create(), 'Motivazione', null, '%PDF-1.4 cv', 'cv.pdf', 'token');

    $mail->assertHasAttachedData('%PDF-1.4 cv', 'cv.pdf');
});
