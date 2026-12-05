<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

test('public registration is closed even on a new installation', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.test',
        'password' => 'example-password',
        'password_confirmation' => 'example-password',
    ])->assertNotFound();

    $this->assertGuest();
    $this->assertDatabaseCount('users', 0);
});

test('the console creates the first dentist only', function () {
    $this->artisan('consultorio:crear-dentista')
        ->expectsQuestion('Nombre del dentista', 'Dentista de prueba')
        ->expectsQuestion('Correo electrónico', 'dentista@example.test')
        ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'example-password')
        ->expectsQuestion('Confirma la contraseña', 'example-password')
        ->assertSuccessful();

    $user = User::query()->sole();
    expect($user->is_active)->toBeTrue();
    expect(Hash::check('example-password', $user->password))->toBeTrue();

    $this->artisan('consultorio:crear-dentista')->assertFailed();
    $this->assertDatabaseCount('users', 1);
});

test('revoking a developer preserves their account and removes their access', function () {
    $dentist = User::factory()->create();
    $developer = User::factory()->create(['remember_token' => str()->random(60)]);
    config(['session.driver' => 'database']);

    foreach ([$dentist, $developer] as $user) {
        DB::table('sessions')->insert([
            'id' => 'test-session-'.$user->id,
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => time(),
        ]);
    }

    $this->artisan('consultorio:deshabilitar-usuario', ['email' => $developer->email])
        ->assertSuccessful();

    expect($developer->refresh()->is_active)->toBeFalse();
    expect($developer->remember_token)->toBeNull();
    $this->assertDatabaseMissing('sessions', ['user_id' => $developer->id]);
    $this->assertDatabaseHas('sessions', ['user_id' => $dentist->id]);

    $this->artisan('consultorio:deshabilitar-usuario', ['email' => $dentist->email])
        ->assertFailed();

    $this->post('/login', ['email' => $developer->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();

    $this->actingAs($developer)->get(route('dashboard'))->assertRedirect(route('login'));
    $this->assertGuest();

    $this->post('/login', ['email' => $dentist->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($dentist);
});
