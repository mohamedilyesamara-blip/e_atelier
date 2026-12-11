<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin {--name=} {--email=} {--password=}')]
#[Description('Crée un compte administrateur (ou donne les droits d’administration à un compte existant)')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email de connexion', required: true);
        $existing = User::where('email', $email)->first();

        if ($existing) {
            $existing->forceFill(['is_admin' => true])->save();
            $this->components->info("{$existing->email} est maintenant administrateur.");

            return self::SUCCESS;
        }

        $name = $this->option('name') ?: text('Nom affiché', required: true);
        $plainPassword = $this->option('password') ?: password('Mot de passe (8 caractères minimum)', required: true);

        $validator = Validator::make(
            ['email' => $email, 'password' => $plainPassword],
            ['email' => ['email'], 'password' => ['min:8']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => $plainPassword]);
        $user->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();

        $this->components->info("Administrateur {$user->email} créé. Connexion sur /admin.");

        return self::SUCCESS;
    }
}
