<?php

use App\Models\Cita;
use App\Models\Paciente;
use App\Models\User;

test('el panel separa la agenda de hoy, la próxima cita y las evoluciones pendientes', function () {
    $this->actingAs(User::factory()->create());
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(12, 0));

    $paciente = Paciente::create(['nombre' => 'Paciente de prueba']);
    $crearCita = fn (string $fecha, string $estado) => $paciente->citas()->create([
        'fecha_hora' => $fecha,
        'motivo' => 'Consulta de prueba',
        'estado' => $estado,
    ]);

    $atendidaSinNota = $crearCita('2026-12-04 08:00:00', 'atendida');
    $atendidaConNota = $crearCita('2026-12-04 09:00:00', 'atendida');
    $atendidaConNota->evolucion()->create(['diagnostico' => 'Prueba', 'procedimiento' => 'Consulta', 'indicaciones' => 'Revisión']);
    $programada = $crearCita('2026-12-04 10:00:00', 'programada');
    $cancelada = $crearCita('2026-12-04 15:00:00', 'cancelada');
    $proxima = $crearCita('2026-12-05 09:00:00', 'programada');

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('citasHoy', fn ($citas) => $citas->modelKeys() === [
            $atendidaSinNota->id, $atendidaConNota->id, $programada->id, $cancelada->id,
        ])
        ->assertViewHas('citasPendientesHoy', fn ($citas) => $citas->modelKeys() === [$programada->id])
        ->assertViewHas('alertasEvolucionPendiente', fn ($citas) => $citas->modelKeys() === [$atendidaSinNota->id])
        ->assertViewHas('proximaCita', fn (Cita $cita) => $cita->is($proxima))
        ->assertSee('Sábado 5 de diciembre', false);
});

test('los indicadores del panel cuentan los tratamientos activos y los pacientes con guarda', function () {
    $this->actingAs(User::factory()->create());
    $activo = Paciente::create(['nombre' => 'Paciente activo', 'es_guardas' => true]);
    $cerrado = Paciente::create(['nombre' => 'Paciente con tratamiento terminado', 'es_ortodoncia' => true, 'es_protesis' => true]);
    $fecha = now()->toDateString();

    $activo->ortodoncia()->create(['tipo_brackets' => 'Metálicos', 'fecha_inicio' => $fecha, 'estado' => 'activo']);
    $cerrado->ortodoncia()->create(['tipo_brackets' => 'Metálicos', 'fecha_inicio' => $fecha, 'estado' => 'finalizado']);
    $activo->protesis()->create(['tipo' => 'superior', 'fecha_inicio' => $fecha, 'estado' => 'en_proceso', 'costo_total' => 100]);
    $cerrado->protesis()->create(['tipo' => 'superior', 'fecha_inicio' => $fecha, 'estado' => 'finalizada', 'costo_total' => 100]);
    $activo->guardas()->create(['tipo' => 'superior', 'fecha_inicio' => $fecha, 'costo_total' => 100]);
    $activo->guardas()->create(['tipo' => 'inferior', 'fecha_inicio' => $fecha, 'costo_total' => 100]);
    $activo->limpiezas()->create(['fecha_inicio' => $fecha, 'estado' => 'activa', 'costo_total' => 100]);
    $cerrado->limpiezas()->create(['fecha_inicio' => $fecha, 'estado' => 'finalizada', 'costo_total' => 100]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('totalPacientes', 2)
        ->assertViewHas('ortodonciaActiva', 1)
        ->assertViewHas('protesisActiva', 1)
        ->assertViewHas('limpiezasActivas', 1)
        ->assertViewHas('pacientesConGuarda', 1)
        ->assertSeeText('Pacientes con aparatos ortopédicos')
        ->assertSee('Sin citas próximas programadas.')
        ->assertSee('Hoy no hay citas registradas.')
        ->assertSee('Todo al día por hoy.');
});
