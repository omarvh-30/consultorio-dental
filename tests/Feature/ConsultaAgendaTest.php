<?php

use App\Models\Paciente;
use App\Models\User;
use App\Support\ConsultaAgenda;

test('la cita se consulta y documenta antes de marcarla como atendida, conservando la agenda', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente ficticio para consulta', 'es_guardas' => true]);
    $otro = Paciente::create(['nombre' => 'Otro paciente ficticio']);
    $cita = $paciente->citas()->create([
        'fecha_hora' => now(),
        'motivo' => 'Consulta de prueba',
        'observaciones' => 'Observación de la visita',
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
        ->assertSee('consulta-cita--programada', false)
        ->assertSee('consulta-cita__encabezado--estado', false)
        ->assertSee('consulta-historial__lista', false)
        ->assertSeeTextInOrder(['Paciente ficticio para consulta', 'Aparatos ortopédicos', 'Datos de la cita', 'Fecha y hora', 'Motivo', 'Consulta de prueba', 'Observaciones', 'Observación de la visita', 'Nota clínica'])
        ->assertSeeText('Sin nota clínica')
        ->assertSee('modal-dialog-centered', false)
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
    $this->get($consulta)->assertOk()
        ->assertSeeInOrder(['id="consulta-confirmacion"', 'id="consulta-cita"', 'id="consulta-nota-registrada"'], false)
        ->assertSeeText('Diagnóstico de prueba')->assertSee('src="'.$firma.'"', false)
        ->assertDontSee('data-bs-target="#consulta-nota"', false)->assertDontSeeText('Sin nota clínica');
    expect($cita->refresh()->estado)->toBe('programada');
    $this->post(route('evolucion.store', $cita), $nota + ['firma_base64' => $firma])->assertSessionHasErrors('diagnostico');
    expect($cita->evolucion()->count())->toBe(1);

    $this->patch(route('citas.atender', $cita), ['desde_consulta' => 1] + $contexto)->assertRedirect($consulta);
    expect($cita->refresh()->estado)->toBe('atendida');
    $this->get($consulta)->assertOk()->assertSee('consulta-cita--atendida', false)
        ->assertSeeText('Diagnóstico de prueba')->assertDontSeeText('Registrar nota clínica')
        ->assertDontSeeText('Marcar como atendida')->assertSee($regreso);

    $sinNota = $paciente->citas()->create([
        'fecha_hora' => today()->subDay(), 'motivo' => 'Cita anterior', 'estado' => 'atendida',
    ]);
    $respuesta = $this->get(ConsultaAgenda::odontograma($sinNota, $contexto))->assertOk()
        ->assertSee('consulta-cita--atendida', false)->assertSeeText('Sin nota clínica')
        ->assertSeeText('Registrar nota clínica');
    $panelNota = str($respuesta->getContent())->after('id="consulta-nota-registrada"')->before('</section>');
    expect((string) $panelNota)->not->toContain('Diagnóstico de prueba');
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

test('el historial breve muestra cuatro citas y el PDF de la cita aparece solo al seleccionarla en el odontograma', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente PDF']);
    $citas = collect(range(1, 5))->map(fn ($i) => $paciente->citas()->create([
        'fecha_hora' => today()->subDays($i),
        'motivo' => "Motivo de visita #{$i}",
        'estado' => $i === 2 ? 'programada' : 'atendida',
        'observaciones' => 'Detalles de la cita',
    ]));
    $atendida = $citas[0];
    $programada = $citas[1];
    foreach ([$atendida, $programada] as $cita) {
        $cita->evolucion()->create(['diagnostico' => 'Diagnóstico de prueba', 'procedimiento' => 'Procedimiento de prueba']);
    }

    $consulta = ConsultaAgenda::odontograma($atendida);
    $this->get($consulta)->assertOk()
        ->assertSeeText('Odontograma clínico')
        ->assertSeeTextInOrder(['Motivo de visita #1', 'Motivo de visita #2', 'Motivo de visita #3', 'Motivo de visita #4'])
        ->assertDontSeeText('Motivo de visita #5')
        ->assertSeeText('Este paciente tiene más citas registradas.')
        ->assertSeeText('Ir al historial del paciente')
        ->assertSee(route('citas.pdf', $atendida))
        ->assertDontSee(route('citas.pdf', $programada));
    $this->get(route('pacientes.odontograma', $paciente))->assertOk()
        ->assertDontSee(route('citas.pdf', $atendida));
    $this->get(route('pacientes.historial', $paciente))->assertOk()
        ->assertSeeText('Motivo de visita #5')->assertDontSee(route('citas.pdf', $atendida));

    $this->get(route('citas.pdf', $atendida))->assertOk()
        ->assertDownload("cita-{$atendida->id}-paciente-pdf.pdf");
    $this->get(route('citas.pdf', ['cita' => $atendida, 'view' => 1]))
        ->assertOk()->assertHeader('Content-Disposition', "inline; filename=cita-{$atendida->id}-paciente-pdf.pdf");
    $this->get(route('citas.pdf', $programada))->assertNotFound();
    $this->get(route('citas.pdf', $citas[2]))->assertNotFound();
});

test('cancelar desde el odontograma conserva la cita seleccionada y deshabilita la nota y el PDF', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de cancelación']);
    $cita = $paciente->citas()->create(['fecha_hora' => now(), 'motivo' => 'Revisión', 'estado' => 'programada']);
    $cita->evolucion()->create(['diagnostico' => 'Nota previa', 'procedimiento' => 'Procedimiento previo']);
    $contexto = ['agenda_origen' => 'calendario', 'agenda_fecha' => today()->toDateString(), 'agenda_vista' => 'timeGridDay'];
    $consulta = ConsultaAgenda::odontograma($cita, $contexto);

    $this->get($consulta)->assertOk()->assertSeeText('Confirmar cancelación');
    $this->patch(route('citas.cancelar', $cita), ['desde_consulta' => 1] + $contexto)->assertRedirect($consulta);
    expect($cita->refresh()->estado)->toBe('cancelada');
    $this->get($consulta)->assertOk()
        ->assertSee('consulta-cita--cancelada', false)->assertSeeText('Se canceló la cita.')
        ->assertDontSeeText('Registrar nota clínica')->assertDontSee(route('citas.pdf', $cita));
    $this->get(route('citas.pdf', $cita))->assertNotFound();
    expect($cita->evolucion()->exists())->toBeTrue();
});

test('el historial completo conserva las notas anteriores al límite del historial breve', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de historial breve']);
    foreach (range(1, 6) as $dias) {
        $paciente->citas()->create(['fecha_hora' => today()->subDays($dias), 'motivo' => "Visita #{$dias}", 'estado' => 'atendida']);
    }
    $cita = $paciente->citas()->create([
        'fecha_hora' => today()->subDays(7), 'motivo' => 'Consulta con evolución', 'estado' => 'atendida',
    ]);
    $cita->evolucion()->create(['diagnostico' => 'Diagnóstico destacado', 'procedimiento' => 'Procedimiento destacado']);

    $this->get(route('pacientes.odontograma', $paciente))->assertOk()
        ->assertSeeTextInOrder(['Visita #1', 'Visita #2', 'Visita #3', 'Visita #4'])
        ->assertDontSeeText('Visita #5')
        ->assertDontSeeText('Diagnóstico destacado');
    $this->get(route('pacientes.historial', $paciente))->assertOk()
        ->assertSeeTextInOrder(['Visita #1', 'Visita #5', 'Consulta con evolución', 'Diagnóstico destacado']);
});
