<?php

use App\Models\User;
use App\Support\EnvFile;
use Database\Seeders\UsersSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->envDir = sys_get_temp_dir().'/presto-env-'.uniqid();
    mkdir($this->envDir);
    file_put_contents($this->envDir.'/.env', "APP_NAME=Presto\nDEMO_MODE=false\nDEMO_PASSWORD_SELLER=keep-me-123\nDEMO_PASSWORD_REVISOR1=\n");
    $this->app->useEnvironmentPath($this->envDir);
});

afterEach(function () {
    @unlink($this->envDir.'/.env');
    @rmdir($this->envDir);
});

test('it fills only the missing passwords, enables demo mode and updates existing users', function () {
    $this->seed(UsersSeeder::class);

    $this->artisan('demo:passwords')->assertSuccessful();

    $env = new EnvFile($this->envDir.'/.env');
    expect($env->get('DEMO_MODE'))->toBe('true')
        ->and($env->get('DEMO_PASSWORD_SELLER'))->toBe('keep-me-123')
        ->and($env->get('DEMO_PASSWORD_REVISOR1'))->toHaveLength(24)
        ->and($env->get('DEMO_PASSWORD_ADMIN'))->toHaveLength(24)
        ->and($env->get('APP_NAME'))->toBe('Presto');

    expect(Hash::check('keep-me-123', User::where('email', 'demo@presto.it')->first()->password))->toBeTrue()
        ->and(Hash::check($env->get('DEMO_PASSWORD_ADMIN'), User::where('email', 'admin@presto.it')->first()->password))->toBeTrue();
});

test('with --fresh every password is replaced', function () {
    $this->artisan('demo:passwords', ['--fresh' => true])->assertSuccessful();

    expect((new EnvFile($this->envDir.'/.env'))->get('DEMO_PASSWORD_SELLER'))->not->toBe('keep-me-123')->toHaveLength(24);
});

test('it fails clearly when there is no .env file', function () {
    unlink($this->envDir.'/.env');

    $this->artisan('demo:passwords')->assertFailed();
});
