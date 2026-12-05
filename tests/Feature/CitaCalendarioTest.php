<?php

use App\Models\Paciente;
use App\Models\User;

test('la agenda recibe la fecha, el estado y el motivo de cada cita', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de prueba']);
    $cita = $paciente->citas()->create([
        'fecha_hora' => '2026-12-02 10:30:00',
        'motivo' => 'Control de prótesis',
        'estado' => 'atendida',
    ]);

    $this->getJson(route('citas.json'))
        ->assertOk()
        ->assertJsonCount(1)
        ->assertJsonPath('0.title', $paciente->nombre)
        ->assertJsonPath('0.start', $cita->fecha_hora->toJSON())
        ->assertJsonPath('0.url', route('citas.show', $cita))
        ->assertJsonPath('0.extendedProps.estado', 'atendida')
        ->assertJsonPath('0.extendedProps.motivo', 'Control de prótesis');
});
