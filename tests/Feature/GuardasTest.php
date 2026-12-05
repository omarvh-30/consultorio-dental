<?php

use App\Models\Guarda;
use App\Models\Paciente;
use App\Models\User;

test('cada guarda conserva sus etapas y firmas y cobra las revisiones por separado', function () {
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente ficticio']);
    $expediente = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']);
    $fecha = today()->toDateString();
    $alta = ['tipo' => 'ambos', 'fecha_inicio' => $fecha, 'costo_total' => '1200.00'];
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';

    $this->post(route('guardas.store', $paciente), $alta)->assertSessionHasNoErrors()->assertRedirect($expediente);
    $guarda = $paciente->guardas()->sole();
    expect($paciente->refresh()->es_guardas)->toBeTrue();

    $this->post(route('guardas.store', $paciente), $alta)
        ->assertSessionHasErrorsIn('nuevaGuarda', 'guarda_activo');
    expect($paciente->guardas()->count())->toBe(1);
    $this->get(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']))
        ->assertOk()->assertSeeText('Guardas gnatológicas')->assertDontSee('id="modalNuevoGuarda"', false);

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
        ->assertSeeText('Tratamiento de Guardas gnatológicas')
        ->assertSeeText('Guarda activa')
        ->assertSeeText('Activa')
        ->assertSeeText('Registro y seguimiento clínico de guardas gnatológicas')
        ->assertDontSeeText('En proceso')
        ->assertDontSee('value="revision"', false);
    $this->patch(route('guardas.finalizar', $guarda))->assertSessionHasErrors('cierre');
    $registrar('abono', '101')->assertSessionHasErrors('importe');
    $registrar('abono', '100')->assertSessionHasNoErrors()
        ->assertRedirect($expediente)->assertSessionMissing('guarda_seguimiento');
    $this->patch(route('guardas.finalizar', $guarda))->assertSessionHasNoErrors()->assertRedirect($expediente);
    $this->get($expediente)->assertOk()
        ->assertSeeText('Inactiva')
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
        ->assertSeeText('Historial de guardas')
        ->assertSee('data-seguimiento-seleccionado', false)
        ->assertSeeText('Cobro de revisión')
        ->assertSeeText('Ver firma')
        ->assertSeeText('Fabricación')
        ->assertDontSeeText('Próxima revisión')
        ->assertSeeText('Finalizado');
    $this->get(route('guardas.pdf', $guarda))->assertOk()->assertDownload('guarda-paciente-ficticio.pdf');
    $this->get(route('guardas.pdf', ['guarda' => $guarda, 'view' => 1]))
        ->assertOk()->assertHeader('Content-Disposition', 'inline; filename=guarda-paciente-ficticio.pdf');
    $this->get(route('pacientes.index', ['tipo' => 'guardas']))->assertOk()
        ->assertSeeText($paciente->nombre)
        ->assertSee('record-pill--guarda', false);
    $this->get(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'guardas']))
        ->assertOk()
        ->assertSeeText('Historial de guardas');
});
