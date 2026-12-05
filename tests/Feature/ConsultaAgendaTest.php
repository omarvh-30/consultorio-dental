<?php

use App\Models\Paciente;
use App\Models\User;
use App\Support\ConsultaAgenda;

test('la cita se consulta y documenta antes de marcarla como atendida, conservando la agenda', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente ficticio para consulta']);
    $otro = Paciente::create(['nombre' => 'Otro paciente ficticio']);
    $cita = $paciente->citas()->create([
        'fecha_hora' => now(),
        'motivo' => 'Consulta de prueba',
        'estado' => 'programada',
    ]);
    $contexto = ['agenda_origen' => 'calendario', 'agenda_fecha' => today()->toDateString(), 'agenda_vista' => 'timeGridDay'];
    $consulta = ConsultaAgenda::odontograma($cita, $contexto);
    $regreso = route('citas.calendario', ['fecha' => $contexto['agenda_fecha'], 'vista' => 'timeGridDay']);

    $this->get(route('citas.calendario', ['fecha' => $contexto['agenda_fecha'], 'vista' => 'timeGridDay']))
        ->assertOk()->assertSeeText('Calendario')->assertSeeText('Lista');
    $this->getJson(route('citas.json'))
        ->assertJsonPath('0.extendedProps.consulta', ConsultaAgenda::odontograma($cita));
    $this->get(route('pacientes.show', $paciente))
        ->assertOk()->assertSeeText('Citas de hoy')->assertSeeText('Atender consulta')->assertSeeText('Agendar cita');
    $this->get(route('pacientes.odontograma', ['paciente' => $otro, 'cita' => $cita->id]))->assertNotFound();
    $this->get($consulta)->assertOk()->assertSeeText('Registrar nota clínica')
        ->assertSeeText('Marcar como atendida')->assertSeeText('Consulta de prueba')
        ->assertSee($regreso);
    expect($cita->refresh()->estado)->toBe('programada');

    $nota = ['desde_consulta' => 1, 'diagnostico' => 'Diagnóstico de prueba', 'procedimiento' => 'Procedimiento de prueba'] + $contexto;
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';
    $this->from($consulta)->post(route('evolucion.store', $cita), $nota)
        ->assertRedirect($consulta)->assertSessionHasErrors('firma_base64');
    $this->get($consulta)->assertOk()->assertSeeText('La firma del paciente es obligatoria.');
    $this->post(route('evolucion.store', $cita), $nota + ['firma_base64' => $firma])
        ->assertSessionHasNoErrors()->assertRedirect($consulta);
    $this->get($consulta)->assertOk()->assertSeeText('Ver nota clínica')->assertSeeText('Diagnóstico de prueba');
    expect($cita->refresh()->estado)->toBe('programada');
    $this->post(route('evolucion.store', $cita), $nota + ['firma_base64' => $firma])->assertSessionHasErrors('diagnostico');
    expect($cita->evolucion()->count())->toBe(1);

    $this->patch(route('citas.atender', $cita), ['desde_consulta' => 1] + $contexto)->assertRedirect($consulta);
    expect($cita->refresh()->estado)->toBe('atendida');
    $this->get($consulta)->assertOk()->assertSeeText('Atendida')->assertDontSeeText('Marcar como atendida')->assertSee($regreso);
});

test('la cita nueva desde la ficha conserva al paciente y regresa a su ficha', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente para agendar']);
    $alta = route('citas.create.paciente', ['paciente' => $paciente, 'agenda_origen' => 'paciente']);
    $this->get($alta)->assertOk()->assertSee('value="'.$paciente->id.'"', false)
        ->assertSee('name="agenda_origen" value="paciente"', false);

    $this->from($alta)->post(route('citas.store'), [
        'paciente_id' => $paciente->id,
        'agenda_origen' => 'paciente',
        'fecha_hora' => now()->format('Y-m-d H:i'),
        'motivo' => 'Revisión',
    ])->assertRedirect(route('pacientes.show', $paciente));
    expect($paciente->citas()->sole()->estado)->toBe('programada');
});

test('el seguimiento de ortodoncia enlaza la visita de la misma fecha y conserva el contexto', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de ortodoncia', 'es_ortodoncia' => true]);
    $cita = $paciente->citas()->create(['fecha_hora' => now(), 'motivo' => 'Arcos', 'estado' => 'programada']);
    $tratamiento = $paciente->ortodoncias()->create([
        'tipo_brackets' => 'alineadores',
        'fecha_inicio' => today()->subDays(2),
        'diagnostico' => 'Diagnóstico ficticio',
        'fecha_profilaxis' => today()->subDays(2),
        'fecha_colocacion' => today()->subDay(),
        'costo_inicial' => '100',
    ]);
    $contexto = ['agenda_origen' => 'lista', 'agenda_filtros' => ['q' => 'ortodoncia', 'estado' => 'programada']];
    $consulta = ConsultaAgenda::odontograma($cita, $contexto);
    $destino = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'ortodoncia', 'cita' => $cita->id, ...$contexto]);
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';
    $this->from($consulta)->post(route('ortodoncia.cita.guardar'), [
        'ortodoncia_id' => $tratamiento->id,
        'fecha' => today()->toDateString(),
        'arco_superior' => '0.018', 'pago' => '200', 'firma' => $firma,
        'operacion' => (string) str()->uuid(),
    ])->assertSessionHasNoErrors()->assertRedirect($destino);

    expect($tratamiento->citas()->sole()->cita_id)->toBe($cita->id);
    $this->get($destino)->assertOk()->assertSeeText('Seguimientos de esta cita')
        ->assertSee(route('citas.index', $contexto['agenda_filtros']));
    $this->get(route('pacientes.historial', $paciente))->assertOk()->assertSeeText('Seguimientos de esta cita');
});
