<?php

use App\Models\Guarda;
use App\Models\Paciente;
use App\Models\User;

test('cada guarda conserva sus etapas y firmas y cobra las revisiones por separado', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente ficticio']);
    $expediente = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']);
    $fecha = today()->toDateString();
    $alta = ['nombre_aparato' => 'Guarda gnatológica', 'tipo' => 'ambos', 'fecha_inicio' => $fecha, 'costo_total' => '1200.00'];
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';

    $this->post(route('guardas.store', $paciente), $alta)->assertSessionHasNoErrors()->assertRedirect($expediente);
    $guarda = $paciente->guardas()->sole();
    expect($paciente->refresh()->es_guardas)->toBeTrue();

    $this->post(route('guardas.store', $paciente), $alta)
        ->assertSessionHasErrorsIn('nuevaGuarda', 'guarda_activo');
    expect($paciente->guardas()->count())->toBe(1);
    $this->get(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']))
        ->assertOk()->assertSeeText('Aparatos ortopédicos')->assertDontSee('id="modalNuevoGuarda"', false);

    $seguimiento = route('guardas.seguimiento', $guarda);
    $registrar = fn ($tipo, $importe, $operacion = null) => $this->post($seguimiento, [
        'tipo' => $tipo, 'importe' => $importe, 'fecha' => $fecha, 'firma' => $firma,
        'operacion' => $operacion ?? (string) str()->uuid(),
    ]);

    $registrar('entrega', '0')->assertSessionHasErrors('tipo');
    $this->post($seguimiento, ['tipo' => 'impresiones', 'fecha' => $fecha, 'importe' => '0', 'operacion' => (string) str()->uuid()])
        ->assertSessionHasErrors('firma')
        ->assertSessionHas('guarda_seguimiento', $guarda->id);

    $registrar('impresiones', '0')->assertSessionHasNoErrors()
        ->assertRedirect($expediente)->assertSessionMissing('guarda_seguimiento');
    $registrar('fabricacion', '300')->assertSessionHasErrors('tipo');
    $guarda->seguimientos()->create([
        'tipo' => 'fabricacion', 'importe' => '300', 'fecha' => $fecha, 'firma' => $firma,
        'operacion' => (string) str()->uuid(),
    ]);
    $registrar('entrega', '800')->assertSessionHasNoErrors();
    $registrar('revision', '250')->assertSessionHasErrors('tipo');
    $this->get($expediente)->assertOk()
        ->assertSee('data-bs-target="#seguimiento-guarda-'.$guarda->id.'"', false)
        ->assertSeeText('Aparatos ortopédicos')
        ->assertSeeText('Aparato activo')
        ->assertSeeText('Activo')
        ->assertSeeText('Registro y seguimiento clínico de aparatos ortopédicos')
        ->assertDontSeeText('En proceso')
        ->assertDontSee('value="revision"', false);
    $this->patch(route('guardas.finalizar', $guarda))->assertSessionHasErrors('cierre');
    $registrar('abono', '101')->assertSessionHasErrors('importe');
    $registrar('abono', '100')->assertSessionHasNoErrors()
        ->assertRedirect($expediente)->assertSessionMissing('guarda_seguimiento');
    $this->patch(route('guardas.finalizar', $guarda))->assertSessionHasNoErrors()->assertRedirect($expediente);
    $this->get($expediente)->assertOk()
        ->assertSeeText('Inactivo')
        ->assertSee('id="modalNuevoGuarda"', false);

    $this->post(route('guardas.store', $paciente), $alta + ['observaciones' => 'Reposición'])->assertSessionHasNoErrors();
    $otro = $paciente->guardas()->whereKeyNot($guarda->id)->sole();
    $registrar('revision', '0')->assertSessionHasErrors('importe');
    $operacion = (string) str()->uuid();
    $registrar('revision', '250', $operacion)->assertSessionHasNoErrors()
        ->assertRedirect($expediente)->assertSessionMissing('guarda_seguimiento');
    $registrar('revision', '250', $operacion)->assertSessionHasNoErrors();

    $guardado = Guarda::with('seguimientos')->findOrFail($guarda->id);
    expect($guardado->saldo()->isZero())->toBeTrue();
    expect($guardado->cobradoEnRevisiones()->isEqualTo(250))->toBeTrue();
    $revision = $guardado->seguimientos->sole('tipo', 'revision');
    expect($revision->fecha->toDateString())->toBe($fecha);
    expect($revision->firma)->toBe($firma);
    expect($otro->saldo()->isEqualTo(1200))->toBeTrue();

    $this->get(route('guardas.show', $guarda))
        ->assertRedirect($expediente)
        ->assertSessionHas('guarda_seguimiento', $guarda->id);
    $this->get($expediente)
        ->assertOk()
        ->assertSeeText('Historial de aparatos')
        ->assertSee('data-seguimiento-seleccionado', false)
        ->assertSeeText('Cobro de revisión')
        ->assertSeeText('Ver firma')
        ->assertSeeText('Fabricación')
        ->assertDontSeeText('Próxima revisión')
        ->assertSeeText('Finalizado');
    $this->get(route('guardas.pdf', $guarda))->assertOk()->assertDownload("aparato-paciente-ficticio-{$guarda->id}.pdf");
    $this->get(route('guardas.pdf', ['guarda' => $guarda, 'view' => 1]))
        ->assertOk()->assertHeader('Content-Disposition', "inline; filename=aparato-paciente-ficticio-{$guarda->id}.pdf");
    $this->get(route('pacientes.index', ['tipo' => 'guardas']))->assertOk()
        ->assertSeeText($paciente->nombre)
        ->assertSee('record-pill--guarda', false);
    $this->get(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']))
        ->assertOk()
        ->assertSeeText('Historial de aparatos');
});

test('acepta el tipo de aparato escrito y permite otro después de entregar y liquidar el primero', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de prueba', 'es_guardas' => true]);
    $alta = route('guardas.store', $paciente);
    $expediente = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']);
    $fecha = today()->toDateString();
    $datos = ['fecha_inicio' => $fecha, 'costo_total' => '1000'];

    $this->get($expediente)->assertOk()
        ->assertSee('type="text" name="nombre_aparato"', false)
        ->assertDontSeeText('Administrar catálogo')
        ->assertDontSee('name="variante_aparato_id"', false);
    $this->post($alta, $datos + ['nombre_aparato' => '   '])
        ->assertSessionHasErrorsIn('nuevaGuarda', 'nombre_aparato');
    $this->post($alta, $datos + ['nombre_aparato' => str_repeat('a', 101)])
        ->assertSessionHasErrorsIn('nuevaGuarda', 'nombre_aparato');
    $this->post($alta, $datos + ['nombre_aparato' => '  Hyrax pediátrico  '])
        ->assertSessionHasNoErrors();
    $primero = $paciente->guardas()->sole();
    expect($primero->nombre_aparato)->toBe('Hyrax pediátrico');

    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';
    $registrar = fn ($tipo, $importe) => $this->post(route('guardas.seguimiento', $primero), [
        'tipo' => $tipo, 'importe' => $importe, 'fecha' => $fecha, 'firma' => $firma,
        'operacion' => (string) str()->uuid(),
    ]);
    $registrar('abono', '1000')->assertSessionHasNoErrors();
    $nuevo = $datos + ['nombre_aparato' => 'Lip bumper'];
    $this->post($alta, $nuevo)->assertSessionHasErrorsIn('nuevaGuarda', 'guarda_activo');
    $registrar('impresiones', '0')->assertSessionHasNoErrors();
    $registrar('entrega', '0')->assertSessionHasNoErrors();
    $this->post($alta, $nuevo)->assertSessionHasNoErrors();
    $registrar('revision', '200')->assertSessionHasNoErrors();

    expect($paciente->guardas()->whereNull('fecha_termino')->sole()->nombre_aparato)->toBe('Lip bumper');
    expect($primero->refresh()->fecha_termino->toDateString())->toBe($fecha);
    expect($primero->seguimientos()->where('tipo', 'revision')->sole()->firma)->toBe($firma);
    $this->get(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']))
        ->assertOk()->assertSeeText('Hyrax pediátrico')->assertSeeText('Lip bumper');
});
