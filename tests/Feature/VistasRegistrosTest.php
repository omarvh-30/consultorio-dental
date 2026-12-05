<?php

use App\Models\Paciente;
use App\Models\User;

test('la ficha del paciente conserva los datos clínicos y los accesos de consulta', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create([
        'nombre' => 'Paciente de prueba',
        'contacto_emergencia' => 'Contacto de prueba',
        'alergias' => 'Dato clínico de prueba',
        'es_ortodoncia' => true,
        'es_protesis' => true,
    ]);

    $this->get(route('pacientes.show', $paciente))
        ->assertOk()
        ->assertSeeText('Paciente de prueba')
        ->assertSeeText('Contacto de prueba')
        ->assertSeeText('Dato clínico de prueba')
        ->assertSeeText('Ortodoncia')
        ->assertSeeText('Prótesis')
        ->assertSee(route('pacientes.historial', $paciente))
        ->assertSee(route('pacientes.odontograma', $paciente));
});

test('el listado de citas muestra las acciones que corresponden a su estado', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente ficticio']);
    $programada = $paciente->citas()->create(['estado' => 'programada', 'fecha_hora' => now(), 'motivo' => 'Consulta']);
    $atendida = $paciente->citas()->create(['estado' => 'atendida', 'fecha_hora' => now(), 'motivo' => 'Control']);
    $atendida->evolucion()->create(['diagnostico' => 'Diagnóstico ficticio', 'procedimiento' => 'Procedimiento ficticio']);

    $this->get(route('citas.index', ['_listado' => 1]))
        ->assertOk()
        ->assertSee(route('citas.atender', $programada))
        ->assertSee(route('citas.cancelar', $programada))
        ->assertSeeText('Ver nota clínica')
        ->assertSee(route('evolucion.create', $atendida))
        ->assertDontSee(route('citas.atender', $atendida))
        ->assertDontSee(route('citas.cancelar', $atendida))
        ->assertDontSee(route('citas.edit', $atendida));

    $this->get(route('citas.show', $atendida))
        ->assertOk()
        ->assertSeeText('Diagnóstico ficticio')
        ->assertSeeText('Procedimiento ficticio')
        ->assertSeeText('Sin firma registrada');
});
