<?php

use App\Support\EnvFile;

test('it reads, updates and appends keys without touching the rest of the file', function () {
    $path = tempnam(sys_get_temp_dir(), 'env');
    file_put_contents($path, "APP_NAME=Presto\nDEMO_MODE=false\nDEMO_PASSWORD_ADMIN=\n");
    $env = new EnvFile($path);

    $env->set('DEMO_MODE', 'true');
    $env->set('DEMO_PASSWORD_ADMIN', 'abc123');
    $env->set('NEW_KEY', 'value');

    expect($env->get('DEMO_MODE'))->toBe('true')
        ->and($env->get('DEMO_PASSWORD_ADMIN'))->toBe('abc123')
        ->and($env->get('APP_NAME'))->toBe('Presto')
        ->and($env->get('MISSING'))->toBeNull()
        ->and(substr_count(file_get_contents($path), 'DEMO_MODE='))->toBe(1)
        ->and(file_get_contents($path))->toContain("NEW_KEY=value\n");

    unlink($path);
});
