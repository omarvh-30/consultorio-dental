<?php

use App\Models\Paciente;
use App\Models\User;
use App\Support\ConsultaAgenda;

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
        ->assertSeeText('Atender consulta')
        ->assertSee(ConsultaAgenda::odontograma($programada, ['agenda_origen' => 'lista']))
        ->assertDontSee(route('citas.atender', $programada))
        ->assertSee(route('citas.cancelar', $programada))
        ->assertSeeText('Ver nota clínica')
        ->assertSee(ConsultaAgenda::odontograma($atendida, ['agenda_origen' => 'lista']))
        ->assertDontSee(route('citas.atender', $atendida))
        ->assertDontSee(route('citas.cancelar', $atendida))
        ->assertDontSee(route('citas.edit', $atendida));

    $this->get(route('citas.show', $atendida))
        ->assertOk()
        ->assertSeeText('Diagnóstico ficticio')
        ->assertSeeText('Procedimiento ficticio')
        ->assertSeeText('Sin firma registrada');
});

test('los formularios conservan sus rutas, campos y valores al editar', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create([
        'nombre' => 'Paciente de edición',
        'fecha_nacimiento' => '1995-08-20',
        'alergias' => 'Ejemplo de alergia',
    ]);
    $cita = $paciente->citas()->create([
        'estado' => 'programada',
        'fecha_hora' => '2026-12-04 09:30:00',
        'motivo' => 'Motivo de edición',
        'observaciones' => 'Observación de edición',
    ]);

    $this->get(route('pacientes.create'))
        ->assertOk()
        ->assertSee('action="'.route('pacientes.store').'"', false)
        ->assertSee('name="alergias"', false)
        ->assertSee('name="es_protesis"', false);

    $this->get(route('pacientes.edit', $paciente))
        ->assertOk()
        ->assertSee('action="'.route('pacientes.update', $paciente).'"', false)
        ->assertSee('name="_method" value="PUT"', false)
        ->assertSee('value="1995-08-20"', false)
        ->assertSeeText('Ejemplo de alergia')
        ->assertSeeInOrder(['record-form__titulo--flotante', 'Guardar paciente', 'name="es_ortodoncia"'], false);

    $this->get(route('citas.create'))
        ->assertOk()
        ->assertSee('action="'.route('citas.store').'"', false)
        ->assertSee('name="paciente_id"', false)
        ->assertDontSee('name="estado"', false)
        ->assertSeeInOrder(['record-form__titulo--flotante', 'Guardar cita', 'name="paciente_id"'], false);

    $this->get(route('citas.edit', $cita))
        ->assertOk()
        ->assertSee('action="'.route('citas.update', $cita).'"', false)
        ->assertSee('name="_method" value="PUT"', false)
        ->assertSee('value="2026-12-04T09:30"', false)
        ->assertSee('value="programada" selected', false)
        ->assertSeeText('Observación de edición')
        ->assertSeeInOrder(['record-form__titulo--flotante', 'Guardar cita', 'name="paciente_id"'], false);
});

test('el historial muestra las citas más recientes primero y conserva sus notas clínicas', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de historial', 'alergias' => 'Antecedente de prueba']);

    $this->get(route('pacientes.historial', $paciente))
        ->assertOk()
        ->assertSeeText('Este paciente aún no tiene citas registradas.');

    $anterior = $paciente->citas()->create([
        'estado' => 'atendida',
        'fecha_hora' => '2026-12-03 10:00:00',
        'motivo' => 'Consulta anterior',
    ]);
    $anterior->evolucion()->create(['diagnostico' => 'Diagnóstico de prueba', 'procedimiento' => 'Procedimiento de prueba']);
    $reciente = $paciente->citas()->create([
        'estado' => 'programada',
        'fecha_hora' => '2026-12-04 09:30:00',
        'motivo' => 'Consulta reciente',
        'observaciones' => 'Observaciones de la visita reciente',
    ]);
    $antigua = $paciente->citas()->create([
        'estado' => 'atendida', 'fecha_hora' => '2026-12-01 12:00:00', 'motivo' => 'Consulta con nota anterior',
    ]);
    $antigua->evolucion()->create(['diagnostico' => 'Diagnóstico anterior', 'procedimiento' => 'Procedimiento anterior']);

    $this->get(route('pacientes.historial', $paciente))
        ->assertOk()
        ->assertSeeTextInOrder([
            'Citas y notas clínicas', 'Consulta reciente', 'Programada', 'Observaciones de la visita reciente',
            'Consulta anterior', 'Atendida', 'Diagnóstico de prueba', 'Consulta con nota anterior', 'Diagnóstico anterior',
            'Datos del paciente', 'Datos generales y contacto', 'Información médica', 'Antecedente de prueba',
        ])
        ->assertDontSeeText('Última cita con nota clínica')
        ->assertDontSee(route('citas.pdf', $anterior))
        ->assertSee(route('citas.show', $reciente))
        ->assertSee(ConsultaAgenda::odontograma($anterior, ['agenda_origen' => 'paciente']));
});

test('registrar una nota clínica requiere la firma y la muestra en el detalle de la cita', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente para nota clínica']);
    $cita = $paciente->citas()->create([
        'estado' => 'atendida',
        'fecha_hora' => now(),
        'motivo' => 'Revisión de prueba',
    ]);
    $ruta = route('evolucion.create', $cita);
    $nota = ['diagnostico' => 'Diagnóstico de prueba', 'procedimiento' => 'Procedimiento de prueba'];
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';

    $this->get($ruta)
        ->assertOk()
        ->assertSee('id="formEvolucion"', false)
        ->assertSee('form="formEvolucion" id="guardarConFirma"', false)
        ->assertSeeText('Revisión de prueba');

    $this->from($ruta)
        ->post(route('evolucion.store', $cita), $nota)
        ->assertRedirect($ruta)
        ->assertSessionHasErrors('firma_base64');

    $this->assertDatabaseMissing('evolucion_clinicas', ['cita_id' => $cita->id]);

    $this->post(route('evolucion.store', $cita), $nota + ['firma_base64' => $firma])
        ->assertRedirect(route('citas.show', $cita));

    $this->get(route('citas.show', $cita))
        ->assertOk()
        ->assertSeeText('Diagnóstico de prueba')
        ->assertSee('src="'.$firma.'"', false);
});

test('el detalle solo muestra la evolución de su propia cita atendida y solo deja editar programadas', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de prueba']);
    $crear = fn ($estado, $motivo) => $paciente->citas()->create([
        'estado' => $estado, 'fecha_hora' => now(), 'motivo' => $motivo,
    ]);
    $programada = $crear('programada', 'Revisión programada');
    $cancelada = $crear('cancelada', 'Revisión cancelada');
    $atendida = $crear('atendida', 'Revisión atendida');
    $otra = $crear('atendida', 'Visita anterior');

    $nota = fn ($cita, $diagnostico) => $cita->evolucion()->create([
        'diagnostico' => $diagnostico, 'procedimiento' => 'Procedimiento clínico',
    ]);
    $nota($programada, 'Borrador de la cita programada');
    $nota($cancelada, 'Nota registrada antes de cancelar');
    $nota($atendida, 'Nota de la visita seleccionada');
    $nota($otra, 'Nota de otra visita');

    $this->get(route('citas.show', $cancelada))->assertOk()
        ->assertSeeText('Revisión cancelada')->assertDontSeeText('Evolución clínica')
        ->assertDontSeeText('Nota registrada antes de cancelar')->assertDontSeeText('Nota de otra visita')
        ->assertDontSeeText('Editar cita')->assertDontSeeText('Registrar nota clínica');
    $this->get(route('citas.show', $programada))->assertOk()
        ->assertSeeText('Editar cita')->assertDontSeeText('Borrador de la cita programada');
    $this->get(route('citas.show', $atendida))->assertOk()
        ->assertSeeText('Nota de la visita seleccionada')->assertDontSeeText('Nota de otra visita')
        ->assertDontSeeText('Editar cita');

    $cambios = [
        'estado' => 'programada', 'fecha_hora' => now()->format('Y-m-d H:i'), 'motivo' => 'Motivo actualizado',
        'paciente_id' => $paciente->id,
    ];
    foreach ([$cancelada, $atendida] as $cerrada) {
        $this->get(route('citas.edit', $cerrada))->assertForbidden();
        $this->put(route('citas.update', $cerrada), $cambios)->assertForbidden();
        expect($cerrada->refresh()->motivo)->not->toBe('Motivo actualizado');
    }
    $this->get(route('citas.edit', $programada))->assertOk();
    $this->put(route('citas.update', $programada), $cambios)->assertRedirect(route('citas.index'));
    expect($programada->refresh()->motivo)->toBe('Motivo actualizado');
});
