<?php

test('a refused session database connection returns a temporary error for pages and forms', function () {
    config([
        'app.debug' => true,
        'session.driver' => 'database',
        'session.connection' => 'mysql_interrumpido',
        'database.connections.mysql_interrumpido' => array_replace(config('database.connections.mysql'), [
            'url' => null,
            'unix_socket' => sys_get_temp_dir().'/'.uniqid('sesion-mysql-', true).'.sock',
        ]),
    ]);

    $this->get('/login')->assertStatus(503)
        ->assertHeader('Retry-After', '3')
        ->assertSee('Conexión temporalmente interrumpida')
        ->assertDontSee('SQLSTATE');

    $this->getJson('/sesion/estado')->assertStatus(503)
        ->assertJsonPath('codigo', 'mysql_no_disponible')
        ->assertJsonMissingPath('exception');
});
