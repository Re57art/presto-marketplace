<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EnvFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DemoPasswords extends Command
{
    protected $signature = 'demo:passwords {--fresh : Genera nuove password anche per gli account che ne hanno già una}';

    protected $description = 'Genera le password degli account demo nel .env, attiva la modalità demo e aggiorna gli utenti esistenti';

    public function handle(): int
    {
        $envPath = $this->laravel->environmentFilePath();

        if (! is_file($envPath)) {
            $this->components->error('File .env non trovato: copia .env.example in .env e riprova.');

            return self::FAILURE;
        }

        $env = new EnvFile($envPath);
        $env->set('DEMO_MODE', 'true');
        $rows = [];

        foreach (config('demo.accounts') as $role => $account) {
            $key = 'DEMO_PASSWORD_'.strtoupper($role);
            $password = $this->option('fresh') ? null : $env->get($key);
            $password = $password ?: Str::password(24, symbols: false);

            $env->set($key, $password);
            $updated = $this->updateUser($account['email'], $password);

            $rows[] = [$role, $account['email'], $password, $updated ? 'aggiornato' : 'al prossimo seed'];
        }

        $this->table(['Ruolo', 'Email', 'Password', 'Utente'], $rows);
        $this->components->info('Fatto. Le credenziali compaiono anche nella pagina di login.');

        return self::SUCCESS;
    }

    private function updateUser(string $email, string $password): bool
    {
        if (! Schema::hasTable('users')) {
            return false;
        }

        $user = User::where('email', $email)->first();
        $user?->forceFill(['password' => $password])->save();

        return $user !== null;
    }
}
