<?php

use App\Models\Paciente;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->paciente = Paciente::create(['nombre' => 'Paciente de prueba', 'es_protesis' => true]);
    $this->protesis = $this->paciente->protesis()->create([
        'tipo' => 'superior',
        'fecha_inicio' => '2026-11-15',
        'estado' => 'en_proceso',
        'costo_total' => '1000.75',
    ]);
    $this->datos = [
        'fecha' => '2026-12-02',
        'tipo_evento' => 'impresion',
        'descripcion' => 'Impresión de prueba',
    ];
    $this->firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l2sAAAAASUVORK5CYII=';
});

test('registra el pago y la firma juntos y actualiza el saldo', function () {
    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos + [
        'pago' => '350.75',
        'firma' => $this->firma,
    ])
        ->assertSessionHasNoErrors();

    $seguimiento = $this->protesis->seguimientos()->sole();

    expect($seguimiento->pago)->toBe('350.75')
        ->and($seguimiento->firma)->toBe($this->firma);

    $this->get(route('pacientes.odontograma', $this->paciente))
        ->assertOk()
        ->assertSee('Impresión de prueba')
        ->assertSee('$1,000.75')
        ->assertSee('$350.75')
        ->assertSee('$650.00')
        ->assertSee('Firmado')
        ->assertDontSee('Pendiente de firma');
});

test('no registra un paso ni un pago si falta la firma o si es inválida', function (?string $firma) {
    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos + [
        'pago' => '350.75',
        'firma' => $firma,
    ])->assertSessionHasErrorsIn('protesisSeguimiento', 'firma');

    expect($this->protesis->seguimientos()->exists())->toBeFalse();
})->with([null, 'data:image/png;base64,dGV4dG8=']);

test('rechaza un pago negativo, demasiado grande o con más de dos decimales', function (string $pago) {
    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos + ['pago' => $pago, 'firma' => $this->firma])
        ->assertSessionHasErrorsIn('protesisSeguimiento', 'pago');

    expect($this->protesis->seguimientos()->exists())->toBeFalse();
})->with(['-1', '100000000', '0.001']);

test('conserva los seguimientos antiguos y exige firma para un paso nuevo sin pago', function () {
    $seguimientoAnterior = $this->protesis->seguimientos()->create([
        'fecha' => '2026-11-15',
        'tipo_evento' => 'control',
    ]);

    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos)
        ->assertSessionHasErrorsIn('protesisSeguimiento', 'firma');

    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos + ['firma' => $this->firma])
        ->assertSessionHasNoErrors();

    $this->patch(route('protesis.seguimiento.firma', $seguimientoAnterior), ['firma' => $this->firma])
        ->assertSessionHas('error');

    expect($seguimientoAnterior->fresh()->firma)->toBeNull()
        ->and($this->protesis->seguimientos()->where('pago', 0)->count())->toBe(2)
        ->and($this->protesis->seguimientos()->whereNotNull('firma')->sole()->firma)->toBe($this->firma);

    $this->get(route('pacientes.odontograma', $this->paciente))
        ->assertOk()
        ->assertSee('Control')
        ->assertSee('Sin pago registrado');
});

test('guarda una firma válida una sola vez y la muestra en el historial de una prótesis cerrada', function () {
    $seguimiento = $this->protesis->seguimientos()->create($this->datos + ['pago' => '400.00']);
    $ruta = route('protesis.seguimiento.firma', $seguimiento);

    $this->patch($ruta, ['firma' => 'data:image/png;base64,'.base64_encode('texto')])
        ->assertSessionHasErrorsIn('protesisFirma', 'firma');
    expect($seguimiento->fresh()->firma)->toBeNull();

    $this->patch($ruta, ['firma' => $this->firma])->assertSessionHasNoErrors();
    $this->patch($ruta, ['firma' => $this->firma])->assertSessionHas('error');

    $this->protesis->update(['estado' => 'finalizada', 'fecha_termino' => '2026-12-02']);

    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos + [
        'pago' => '10.00',
        'firma' => $this->firma,
    ])
        ->assertSessionHas('error');

    expect($seguimiento->fresh()->firma)->toBe($this->firma)
        ->and($seguimiento->fresh()->pago)->toBe('400.00')
        ->and($this->protesis->seguimientos()->count())->toBe(1);

    $this->get(route('pacientes.odontograma', $this->paciente))
        ->assertOk()
        ->assertSee('$400.00')
        ->assertSee('Firmado')
        ->assertSee($this->firma)
        ->assertDontSee($ruta);
});

test('pide el costo total al registrar una prótesis nueva', function () {
    $paciente = Paciente::create(['nombre' => 'Paciente nuevo']);
    $ruta = route('protesis.store', $paciente);
    $datos = ['tipo' => 'parcial', 'fecha_inicio' => '2026-11-15'];

    $this->post($ruta, $datos)->assertSessionHasErrorsIn('protesisNueva', 'costo_total');
    expect($paciente->protesis()->exists())->toBeFalse();

    $this->post($ruta, $datos + ['costo_total' => '950.25'])
        ->assertSessionHasNoErrors();

    expect($paciente->protesis()->sole()->costo_total)->toBe('950.25');
});

test('rechaza pagos por encima del saldo y solo finaliza con el importe completo', function () {
    $this->protesis->update(['costo_total' => '0.30']);
    $rutaPago = route('protesis.seguimiento.store', $this->protesis);
    $rutaFinalizar = route('protesis.finalizar', $this->protesis);
    $paso = $this->datos + ['firma' => $this->firma];
    $cierre = ['fecha_termino' => '2026-12-02'];

    $this->post($rutaPago, $paso + ['pago' => '0.29'])->assertSessionHasNoErrors();
    $this->post($rutaFinalizar, $cierre)->assertSessionHas('error');
    $this->post($rutaPago, $paso + ['pago' => '0.02'])->assertSessionHasErrorsIn('protesisSeguimiento', 'pago');

    expect($this->protesis->fresh()->estado)->toBe('en_proceso')
        ->and($this->protesis->seguimientos()->count())->toBe(1);

    $this->post($rutaPago, $paso + ['pago' => '0.01'])->assertSessionHasNoErrors();
    $this->post($rutaFinalizar, $cierre)->assertSessionHas('success');

    expect($this->protesis->fresh()->estado)->toBe('finalizada');
});

test('define el costo de una prótesis existente sin perder sus pagos', function () {
    $this->protesis->update(['costo_total' => null]);
    $this->protesis->seguimientos()->create($this->datos + ['pago' => '350.75', 'firma' => $this->firma]);
    $rutaCosto = route('protesis.costo', $this->protesis);

    $this->post(route('protesis.finalizar', $this->protesis), ['fecha_termino' => '2026-12-02'])
        ->assertSessionHas('error');
    $this->post(route('protesis.seguimiento.store', $this->protesis), $this->datos + [
        'firma' => $this->firma,
        'pago' => '10.00',
    ])->assertSessionHasErrorsIn('protesisSeguimiento', 'pago');
    $this->patch($rutaCosto, ['costo_total' => '300.00'])->assertSessionHasErrorsIn('protesisCosto', 'costo_total');
    $this->patch($rutaCosto, ['costo_total' => '500.00'])->assertSessionHas('success');
    $this->patch($rutaCosto, ['costo_total' => '450.00'])->assertSessionHas('error');

    expect($this->protesis->fresh()->costo_total)->toBe('500.00')
        ->and((string) $this->protesis->fresh()->saldoPendiente())->toBe('149.25')
        ->and($this->protesis->seguimientos()->count())->toBe(1);
});
