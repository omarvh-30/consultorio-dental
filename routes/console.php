<?php

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password as PasswordRule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('consultorio:crear-dentista', function (): int {
    if (User::query()->exists()) {
        $this->error('La instalación ya tiene una cuenta registrada.');

        return Command::FAILURE;
    }

    $data = [
        'name' => trim((string) $this->ask('Nombre del dentista')),
        'email' => strtolower(trim((string) $this->ask('Correo electrónico'))),
        'password' => $this->secret('Contraseña (mínimo 12 caracteres)', false),
        'password_confirmation' => $this->secret('Confirma la contraseña', false),
    ];
    $validator = Validator::make($data, [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'password' => ['required', 'confirmed', PasswordRule::min(12)],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return Command::FAILURE;
    }

    $created = Cache::store('database')->lock('consultorio:cuentas', 30)->block(5, function () use ($validator) {
        if (User::query()->exists()) {
            return false;
        }

        User::create($validator->validated());

        return true;
    });

    if (! $created) {
        $this->error('La instalación ya tiene una cuenta registrada.');

        return Command::FAILURE;
    }

    $this->info('Cuenta del dentista creada.');

    return Command::SUCCESS;
})->purpose('Crea la primera cuenta del consultorio desde la consola');

Artisan::command('consultorio:deshabilitar-usuario {email}', function (): int {
    $email = strtolower(trim($this->argument('email')));

    return Cache::store('database')->lock('consultorio:cuentas', 30)->block(5, fn () => DB::transaction(function () use ($email) {
        $user = User::query()->where('email', $email)->lockForUpdate()->first();

        if (! $user) {
            $this->error('No se encontró una cuenta con ese correo.');

            return Command::FAILURE;
        }

        if ($user->is_active && User::query()->where('is_active', true)->count() === 1) {
            $this->error('Debe quedar al menos una cuenta activa.');

            return Command::FAILURE;
        }

        $user->forceFill(['is_active' => false, 'remember_token' => null])->save();
        Password::deleteToken($user);

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->getKey())
                ->delete();
        }

        $this->info('Cuenta deshabilitada y acceso revocado.');

        return Command::SUCCESS;
    }));
})->purpose('Revoca el acceso de una cuenta y conserva su registro');
