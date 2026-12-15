<?php

use App\Models\Paciente;
use App\Models\User;
use Illuminate\Support\Str;

test('el menú encuentra al paciente y abre el mismo formulario con regreso a resúmenes', function () {
    $usuario = User::factory()->create();
    $paciente = Paciente::create(['nombre' => 'Paciente de búsqueda']);
    Paciente::create(['nombre' => 'Otro paciente fuera del filtro']);
    $menu = route('resumenes-clinicos.index');
    $seleccionar = route('resumenes-clinicos.seleccionar');
    $formulario = route('pacientes.resumenes.create', ['paciente' => $paciente, 'origen' => 'menu']);
    $this->get($menu)->assertRedirect(route('login'));
    $this->get($seleccionar.'?_listado=1')->assertRedirect(route('login'));
    $this->actingAs($usuario);
    $this->get($menu)->assertOk()->assertSee($seleccionar)->assertSeeText('Oficios emitidos')
        ->assertDontSeeText('Seleccionar paciente');
    $this->get($seleccionar)->assertOk()->assertSeeText('Seleccionar paciente')->assertSee($formulario);
    $this->get(route('resumenes-clinicos.seleccionar', ['q' => 'bús', '_listado' => 1]))
        ->assertOk()->assertSeeText($paciente->nombre)->assertSee('id="paciente-resumen-resultados"', false)
        ->assertSee($formulario)->assertDontSeeText('Oficios emitidos')
        ->assertDontSeeText('Otro paciente fuera del filtro');
    $this->get($seleccionar.'?q=inexistente')->assertOk()->assertSeeText('No se encontraron pacientes.');
    $this->get($formulario)->assertOk()->assertSee('name="origen" value="menu"', false);
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';
    $this->post(route('pacientes.resumenes.store', $paciente), [
        'solicitud' => (string) Str::uuid(),
        'destinatario' => 'Institución de ejemplo',
        'resumen' => 'Texto reservado del oficio.',
        'origen' => 'menu',
        'firma_base64' => $firma,
    ])->assertRedirect($menu);
    $documento = $paciente->resumenesClinicos()->sole();
    $this->get($menu)->assertOk()->assertSeeText('Resumen firmado y guardado.')
        ->assertSeeText('Institución de ejemplo')->assertDontSeeText('Texto reservado del oficio.')
        ->assertSee(route('pacientes.resumenes.pdf', [$paciente, $documento]))
        ->assertSee(route('pacientes.resumenes.pdf', [$paciente, $documento, 'descargar' => 1]))
        ->assertDontSeeText('Copiar como nuevo');
});

test('el resumen se previsualiza sin guardarlo y se conserva el mismo PDF cuando se firma', function () {
    $usuario = User::factory()->create(['name' => 'Odontóloga de prueba']);
    $paciente = Paciente::create(['nombre' => 'Paciente para oficio']);
    $otroPaciente = Paciente::create(['nombre' => 'Otro paciente']);
    $index = route('pacientes.resumenes.index', $paciente);
    $store = route('pacientes.resumenes.store', $paciente);
    $datos = [
        'solicitud' => (string) Str::uuid(),
        'resumen' => "Primera valoración.\nSeguimiento de prueba.",
    ];

    $this->get($index)->assertRedirect(route('login'));
    $this->actingAs($usuario);
    $this->get(route('pacientes.historial', $paciente))->assertOk()->assertSee($index)
        ->assertSeeTextInOrder(['Ficha del paciente', 'Resumen clínico', 'Odontograma'])
        ->assertDontSee('id="historial-resumenes"', false);
    $this->get(route('pacientes.resumenes.create', $paciente))
        ->assertOk()->assertSeeText('Vista previa del PDF')->assertSeeText($usuario->name);
    $this->get($index)->assertOk()->assertSeeText('Sin resúmenes clínicos emitidos.');

    $textoLargo = str_repeat(
        "Se realizó una valoración odontológica inicial y se registró la evolución del tratamiento. Se informó al paciente sobre el plan de seguimiento y se agendó su próxima revisión.\n\n",
        25,
    );
    $preview = $this->post(route('pacientes.resumenes.vista-previa', $paciente), ['resumen' => $textoLargo])
        ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    expect($preview)->toStartWith('%PDF-')->toContain('/MediaBox [0.000 0.000 612.000 792.000]');
    expect(preg_match_all('/\/Type\s*\/Page\b/', $preview))->toBeGreaterThan(2);
    $this->assertDatabaseCount('resumenes_clinicos', 0);

    $this->postJson($store, $datos)->assertUnprocessable()->assertJsonValidationErrors('firma_base64');
    $this->postJson($store, $datos + ['firma_base64' => 'invalida'])
        ->assertUnprocessable()->assertJsonValidationErrors('firma_base64');
    $firma = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aVb0AAAAASUVORK5CYII=';
    $headers = ['X-Formulario-Clinico' => '1', 'X-Formulario-Usuario' => (string) $usuario->id];
    $this->postJson($store, $datos + ['firma_base64' => $firma], $headers)
        ->assertOk()->assertJsonPath('redireccion', $index);
    $this->post($store, $datos + ['firma_base64' => $firma])->assertRedirect($index);

    $documento = $paciente->resumenesClinicos()->sole();
    expect($documento->odontologo)->toBe($usuario->name)
        ->and($documento->destinatario)->toBe('A quien corresponda');
    $this->get($index)->assertOk()->assertSeeText('Copiar como nuevo')->assertSeeText('A quien corresponda');

    $url = route('pacientes.resumenes.pdf', [$paciente, $documento]);
    $pdf = $this->get($url)->assertOk()->assertHeader('Content-Disposition', 'inline; filename=resumen-clinico-'.$documento->id.'.pdf')->getContent();
    expect($pdf)->toStartWith('%PDF-')->toContain('/MediaBox [0.000 0.000 612.000 792.000]')->not->toBe($preview);
    $usuario->update(['name' => 'Nombre actualizado']);
    $paciente->update(['nombre' => 'Nombre actualizado del paciente']);
    $descarga = $this->get($url.'?descargar=1')
        ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=resumen-clinico-'.$documento->id.'.pdf');
    expect($descarga->getContent())->toBe($pdf);
    expect($descarga->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');

    $this->get(route('pacientes.resumenes.copiar', [$paciente, $documento]))
        ->assertOk()->assertSeeText('Primera valoración.')->assertDontSee($datos['solicitud']);
    $this->get(route('pacientes.resumenes.pdf', [$otroPaciente, $documento]))->assertNotFound();
    $this->get(route('pacientes.resumenes.copiar', [$otroPaciente, $documento]))->assertNotFound();
    $this->assertDatabaseCount('resumenes_clinicos', 1);
});
