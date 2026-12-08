<?php

use App\Models\Paciente;
use App\Models\User;

test('la verificación de sesión requiere autenticación y entrega el token sin caché', function () {
    $estado = route('sesion.estado');
    $this->getJson($estado)->assertUnauthorized();

    $usuario = User::factory()->create();
    $this->actingAs($usuario)->getJson($estado)
        ->assertOk()->assertJsonPath('usuario', $usuario->id)->assertJsonStructure(['csrf'])
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('los formularios clínicos devuelven la redirección confirmada y rechazan una sesión de otra cuenta', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);
    $cabeceras = ['X-Formulario-Clinico' => '1', 'X-Formulario-Usuario' => (string) $usuario->id];
    $alta = route('pacientes.store');

    $this->postJson($alta, [], $cabeceras)->assertUnprocessable()->assertJsonValidationErrors('nombre');
    $this->postJson($alta, ['nombre' => 'Paciente de otra sesión'], array_replace($cabeceras, ['X-Formulario-Usuario' => '0']))
        ->assertUnauthorized();
    $this->postJson($alta, ['nombre' => 'Paciente guardado con confirmación'], $cabeceras)
        ->assertOk()->assertJsonPath('redireccion', route('pacientes.index'))
        ->assertSessionHas('success');
    expect(Paciente::count())->toBe(1);
});

test('abrir marcar-paso como página vuelve a una vista segura sin cambiar el tratamiento', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de recuperación']);
    $tratamiento = $paciente->ortodoncias()->create([
        'tipo_brackets' => 'metálicos convencional', 'fecha_inicio' => today(),
    ]);
    $this->from(route('pacientes.odontograma', $paciente))
        ->get(route('ortodoncia.marcarPaso', ['ortodoncia_id' => $tratamiento->id, 'campo' => 'fecha_profilaxis']))
        ->assertRedirect(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'ortodoncia']))
        ->assertSessionHas('aviso_guardado');
    expect($tratamiento->refresh()->fecha_profilaxis)->toBeNull();
});
