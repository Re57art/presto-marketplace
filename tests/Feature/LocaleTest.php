<?php

test('a supported locale is saved in the session', function (string $lang) {
    $this->post(route('setLocale', $lang))->assertRedirect();

    expect(session('locale'))->toBe($lang);
})->with(['it', 'en', 'es']);

test('an unsupported locale is rejected', function () {
    $this->post('/lang/xx')->assertNotFound();
    $this->post('/lang/'.urlencode('../../etc'))->assertNotFound();

    expect(session('locale'))->toBeNull();
});

test('an invalid locale already in the session falls back to the default', function () {
    $this->withSession(['locale' => 'not-a-locale'])->get('/')->assertOk();

    expect(app()->getLocale())->toBe(config('app.locale'));
});
