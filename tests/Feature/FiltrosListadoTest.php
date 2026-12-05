<?php

use App\Models\Paciente;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('encuentra pacientes por nombre, teléfono o correo y combina la búsqueda con el tipo', function () {
    $protesis = Paciente::create([
        'nombre' => 'Lucía Méndez',
        'telefono' => '5551234567',
        'email' => 'contacto@ejemplo.test',
        'es_protesis' => true,
        'es_ortodoncia' => true,
    ]);
    $general = Paciente::create(['nombre' => 'Ana Méndez']);

    foreach (['Lucía', '1234567', 'ejemplo.test'] as $termino) {
        $this->get(route('pacientes.index', ['q' => $termino]))
            ->assertOk()
            ->assertViewHas('pacientes', fn ($resultados) => $resultados->modelKeys() === [$protesis->id]);
    }

    $this->get(route('pacientes.index', ['q' => 'Méndez', 'tipo' => 'general']))
        ->assertOk()
        ->assertViewHas('pacientes', fn ($resultados) => $resultados->modelKeys() === [$general->id]);
});

test('busca citas por paciente o motivo sin incluir citas de otro estado o periodo', function () {
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(10, 0));

    $paciente = Paciente::create(['nombre' => 'Lucía Méndez']);
    $otraPaciente = Paciente::create(['nombre' => 'Ana Pérez']);
    $crearCita = fn ($persona, $fecha, $motivo, $estado = 'programada') => $persona->citas()->create([
        'fecha_hora' => $fecha,
        'motivo' => $motivo,
        'estado' => $estado,
    ]);
    $porNombre = $crearCita($paciente, '2026-12-04 00:00:00', 'Control');
    $porMotivo = $crearCita($otraPaciente, '2026-12-04 23:59:59', 'Revisión Méndez');
    $lunes = $crearCita($paciente, '2026-11-30 00:00:00', 'Limpieza');
    $crearCita($paciente, '2026-12-04 12:00:00', 'Control', 'cancelada');
    $crearCita($otraPaciente, '2026-12-04 16:00:00', 'Sin coincidencia');
    $crearCita($paciente, '2026-11-29 23:59:59', 'Antes de esta semana');
    $crearCita($paciente, '2026-12-07 00:00:00', 'Después de esta semana');

    $filtros = ['q' => 'Méndez', 'estado' => 'programada'];

    $this->get(route('citas.index', $filtros + ['periodo' => 'hoy']))
        ->assertOk()
        ->assertViewHas('citas', fn ($resultados) => $resultados->modelKeys() === [$porMotivo->id, $porNombre->id]);

    $this->get(route('citas.index', $filtros + ['periodo' => 'semana']))
        ->assertOk()
        ->assertViewHas('citas', fn ($resultados) => $resultados->modelKeys() === [$porMotivo->id, $porNombre->id, $lunes->id]);

    $this->get(route('citas.index', $filtros + ['periodo' => 'hoy', 'fecha' => '2026-11-30']))
        ->assertOk()
        ->assertViewHas('citas', fn ($resultados) => $resultados->modelKeys() === [$lunes->id])
        ->assertViewHas('filtros', $filtros + ['fecha' => '2026-11-30']);
});

test('la búsqueda en vivo devuelve el resumen y las filas filtradas', function (string $modulo) {
    $coincide = Paciente::create(['nombre' => 'Paciente Luna']);
    $otro = Paciente::create(['nombre' => 'Paciente Sol']);

    $coincide->citas()->create([
        'fecha_hora' => '2026-12-04 10:00:00',
        'motivo' => 'Control',
        'estado' => 'programada',
    ]);
    $otro->citas()->create([
        'fecha_hora' => '2026-12-04 11:00:00',
        'motivo' => 'Revisión',
        'estado' => 'programada',
    ]);

    $this->get(route($modulo . '.index', ['q' => 'Luna', '_listado' => '1']))
        ->assertOk()
        ->assertSee('id="buscar-' . $modulo . '-resumen"', false)
        ->assertSee('id="buscar-' . $modulo . '-resultados"', false)
        ->assertSee('Paciente Luna')
        ->assertDontSee('Paciente Sol')
        ->assertDontSee('data-live-search', false);
})->with(['pacientes', 'citas']);
