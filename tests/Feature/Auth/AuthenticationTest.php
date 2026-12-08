<?php

use App\Models\User;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect(route('login'));
});

test('the browser session expires 24 hours after sign-in even with activity', function () {
    $user = User::factory()->create();
    $inicio = now()->startOfSecond();
    $this->travelTo($inicio);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'password',
        'remember' => true,
    ])->assertSessionHas('login_expires_at', $inicio->copy()->addHours(24)->getTimestamp())
        ->assertCookieMissing(auth()->guard()->getRecallerName());

    $this->travelTo($inicio->copy()->addHours(24)->subSecond());
    $this->getJson('/sesion/estado')->assertOk();

    $this->travelTo($inicio->copy()->addHours(24));
    $this->getJson('/sesion/estado')->assertUnauthorized();
    $this->assertGuest();
});
