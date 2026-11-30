<?php

test('google vision credentials come from config, not putenv', function () {
    expect(config('services.google_vision.credentials'))->toBe(base_path('google_credential.json'));

    foreach (glob(app_path('Jobs/*.php')) as $job) {
        expect(file_get_contents($job))->not->toContain('putenv(');
    }
});
