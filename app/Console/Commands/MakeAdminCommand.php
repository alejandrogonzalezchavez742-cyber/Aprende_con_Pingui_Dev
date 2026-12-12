<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Único camino para crear un administrador: no existe registro público.
 */
class MakeAdminCommand extends Command
{
    protected $signature = 'pingui:admin {email} {--name=Administrador} {--password= : Si se omite se pide de forma oculta}';

    protected $description = 'Crea (o promueve) un usuario administrador de Pingui Dev';

    public function handle(): int
    {
        $password = $this->option('password') ?: $this->secret('Contraseña (mín. 12 caracteres, letras, números y símbolos)');

        $validator = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password, 'name' => $this->option('name')],
            [
                'email' => ['required', 'email', 'max:255'],
                'name' => ['required', 'string', 'max:80'],
                'password' => ['required', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $this->argument('email')]);
        $user->name = $this->option('name');
        $user->password = $password;
        $user->forceFill(['is_admin' => true, 'email_verified_at' => now()])->save();

        $this->info("Administrador listo: {$user->email}");

        return self::SUCCESS;
    }
}
