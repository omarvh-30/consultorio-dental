<?php

use App\Models\Paciente;
use App\Models\User;

test('ortodoncia conserva el flujo clínico, separa cobros y habilita el retratamiento al liquidar', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de prueba', 'es_ortodoncia' => true]);
    $expediente = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'ortodoncia']);
    $this->from($expediente);
    $this->get($expediente)->assertOk()->assertSeeText('Sin registros de ortodoncia')->assertSeeText('Nueva ortodoncia');

    $alta = [
        'paciente_id' => $paciente->id,
        'tipo_brackets' => 'metálicos convencional',
        'fecha_inicio' => today()->toDateString(),
        'diagnostico' => 'Diagnóstico de prueba',
        'costo_inicial' => '1000.00',
        'abono_inicial' => '600.00',
        'operacion' => (string) str()->uuid(),
    ];
    $this->post(route('ortodoncia.guardar'), array_replace($alta, ['abono_inicial' => '1000.01']))
        ->assertSessionHasErrorsIn('ortodoncia', 'abono_inicial');
    $this->post(route('ortodoncia.guardar'), $alta)->assertSessionHasNoErrors()->assertRedirect($expediente);
    $tratamiento = $paciente->ortodoncias()->sole();
    $this->post(route('ortodoncia.guardar'), $alta)->assertSessionHasErrorsIn('ortodoncia', 'tratamiento');

    $paso = fn ($campo) => $this->post(route('ortodoncia.marcarPaso'), [
        'ortodoncia_id' => $tratamiento->id,
        'campo' => $campo,
    ]);
    $paso('fecha_colocacion')->assertSessionHasErrorsIn('ortodoncia', 'paso');

    $cita = [
        'ortodoncia_id' => $tratamiento->id,
        'fecha' => today()->toDateString(),
        'arco_superior' => '0.018',
        'pago' => '450.00',
        'operacion' => (string) str()->uuid(),
    ];
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';
    $registrarCita = fn (array $datos) => $this->post(route('ortodoncia.cita.guardar'), $datos);
    $registrarCita($cita + ['firma' => $firma])->assertSessionHasErrorsIn('ortodoncia', 'cita');
    $paso('fecha_profilaxis')->assertSessionHasNoErrors();
    $paso('fecha_colocacion')->assertSessionHasNoErrors()
        ->assertSessionHas('ortodoncia_paso', 'arcos');
    $this->get($expediente)->assertOk()->assertSeeText('Registrar cita de arcos')
        ->assertSee('data-abrir-citas="tab-citas-seguimiento-ortodoncia-'.$tratamiento->id.'"', false)
        ->assertDontSeeText('Registrar retiro de brackets');
    $paso('fecha_retiro')->assertSessionHasErrorsIn('ortodoncia', 'paso');
    $paso('fecha_cierre_arcos')->assertSessionHasErrorsIn('ortodoncia', 'paso');

    $registrarCita($cita)->assertSessionHasErrorsIn('ortodoncia', 'firma')
        ->assertSessionHas('ortodoncia_modal', 'seguimiento-ortodoncia-'.$tratamiento->id);
    $registrarCita($cita + ['firma' => 'inválida'])->assertSessionHasErrorsIn('ortodoncia', 'firma');
    $registrarCita($cita + ['firma' => $firma])->assertSessionHasNoErrors()
        ->assertRedirect($expediente)->assertSessionMissing('ortodoncia_modal');
    $registrarCita($cita + ['firma' => $firma])->assertSessionHasNoErrors();
    expect($tratamiento->citas()->sole()->firma)->toBe($firma);
    expect($tratamiento->saldoInicial()->isEqualTo('400.00'))->toBeTrue();

    $this->get($expediente)->assertOk()->assertSeeText('Ortodoncia activa')
        ->assertSeeText('Cobrado en revisiones: $450.00')
        ->assertSeeText('Ver firma')->assertSeeText('Finalizar etapa de arcos')
        ->assertDontSeeText('Nuevo retratamiento');

    $paso('fecha_cierre_arcos')->assertSessionHasNoErrors()->assertSessionHas('ortodoncia_paso', 'retiro');
    $this->get($expediente)->assertOk()->assertSeeText('Registrar retiro de brackets')
        ->assertDontSeeText('Registrar cita de arcos')->assertSeeText('Ver citas de arcos');
    $registrarCita(array_replace($cita, ['operacion' => (string) str()->uuid(), 'firma' => $firma]))
        ->assertSessionHasErrorsIn('ortodoncia', 'cita');
    $paso('fecha_retiro')->assertSessionHasNoErrors();
    $paso('fecha_retenedores')->assertSessionHasNoErrors();
    $paso('fecha_fin')->assertSessionHasErrorsIn('ortodoncia', 'cierre');
    $registrarCita(array_replace($cita, ['operacion' => (string) str()->uuid(), 'firma' => $firma]))
        ->assertSessionHasErrorsIn('ortodoncia', 'cita');

    $abono = ['importe' => '400.00', 'operacion' => (string) str()->uuid()];
    $rutaAbono = route('ortodoncia.abonar', $tratamiento);
    $this->post($rutaAbono, array_replace($abono, ['importe' => '400.01']))->assertSessionHasErrorsIn('ortodoncia', 'importe');
    $this->post($rutaAbono, $abono)->assertSessionHasNoErrors();
    $this->post($rutaAbono, $abono)->assertSessionHasNoErrors();
    expect($tratamiento->abonos()->count())->toBe(2);
    $paso('fecha_fin')->assertSessionHasNoErrors();
    $this->get($expediente)->assertOk()->assertSeeText('Nuevo retratamiento');

    $this->post(route('ortodoncia.guardar'), array_replace($alta, [
        'costo_inicial' => '1200.00', 'abono_inicial' => null, 'operacion' => (string) str()->uuid(),
    ]))->assertSessionHasNoErrors();

    $retratamiento = $paciente->ortodoncias()->where('estado', 'activo')->sole();
    expect($retratamiento->citas()->count())->toBe(0)
        ->and($retratamiento->saldoInicial()->isEqualTo('1200.00'))->toBeTrue();
    expect($tratamiento->refresh()->estado)->toBe('finalizado')
        ->and($tratamiento->citas()->count())->toBe(1);
    $this->get($expediente)->assertOk()->assertSeeText('Historial de ortodoncia')
        ->assertSee('id="seguimiento-ortodoncia-'.$tratamiento->id.'"', false)
        ->assertSee('id="seguimiento-ortodoncia-'.$retratamiento->id.'"', false);
    $this->get(route('ortodoncia.timeline.pdf', $tratamiento))->assertOk()
        ->assertDownload('Timeline_Ortodoncia_Paciente de prueba.pdf');
});

test('se pueden actualizar costos de un tratamiento previo conservando sus citas', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente anterior']);
    $tratamiento = $paciente->ortodoncia()->create([
        'tipo_brackets' => 'Metálicos', 'fecha_inicio' => today(), 'fecha_colocacion' => today(),
        'fecha_retiro' => today(), 'fecha_retenedores' => today(),
    ]);
    $tratamiento->citas()->create(['arco_inferior' => '0.016']);
    $expediente = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'ortodoncia']);

    $this->get($expediente)->assertOk()->assertSeeText('Sin definir')
        ->assertSeeText('Sin firma registrada')->assertSeeText('0.016')
        ->assertSeeText('Ver citas de arcos')->assertDontSeeText('Finalizar etapa de arcos');
    $this->post(route('ortodoncia.marcarPaso'), ['ortodoncia_id' => $tratamiento->id, 'campo' => 'fecha_fin'])
        ->assertSessionHasErrorsIn('ortodoncia', 'cierre');
    $this->post(route('ortodoncia.abonar', $tratamiento), [
        'costo_inicial' => '800.00', 'importe' => '800.00', 'operacion' => (string) str()->uuid(),
    ])->assertSessionHasNoErrors()->assertRedirect($expediente);

    expect($tratamiento->refresh()->saldoInicial()->isZero())->toBeTrue()
        ->and($tratamiento->citas()->sole()->pago)->toBeNull();
});
