<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('amigo-secreto:admin {email : E-mail do organizador}')]
#[Description('Cria a conta do organizador do amigo secreto')]
class CreateSecretSantaAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:254']])->fails()) {
            $this->error('Informe um e-mail válido.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('Já existe uma conta com este e-mail.');

            return self::FAILURE;
        }

        $password = $this->secret('Senha do organizador (mínimo de 12 caracteres)');

        if (! is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('Use uma senha com pelo menos 12 caracteres e no máximo 72 bytes.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Repita a senha')) {
            $this->error('As senhas digitadas são diferentes.');

            return self::FAILURE;
        }

        $admin = new User(['name' => 'Organizador', 'email' => $email, 'password' => $password]);
        $admin->is_admin = true;
        $admin->save();

        $this->info('Conta criada. Acesse o painel com o e-mail e a senha escolhidos.');

        return self::SUCCESS;
    }
}
