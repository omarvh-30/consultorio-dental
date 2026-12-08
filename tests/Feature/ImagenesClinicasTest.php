<?php

use App\Models\Paciente;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('guarda fotos directamente en su tratamiento y actualiza la galería por fragmento', function () {
    $disco = Storage::fake('imagenes_local');
    $paciente = Paciente::create(['nombre' => 'Paciente de imágenes']);
    $tratamiento = $paciente->guardas()->create([
        'nombre_aparato' => 'Hyrax', 'tipo' => 'superior', 'fecha_inicio' => today(), 'costo_total' => 1200,
    ]);
    $limpieza = $paciente->limpiezas()->create([
        'fecha_inicio' => today(), 'costo_total' => 700, 'estado' => 'activa',
    ]);
    $clave = 'guardas:'.$tratamiento->id;
    $alta = route('imagenes-clinicas.store', $paciente);
    $galeria = route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'imagenes']);
    $descriptores = ['archivo' => UploadedFile::fake()->image('foto.png'), 'miniatura' => UploadedFile::fake()->image('miniatura.jpg')];
    $datos = $descriptores + ['tipo' => 'foto', 'descripcion' => 'Foto de inicio', 'diente' => '36'];

    $this->post($alta, [])->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create());
    $this->get($galeria)->assertOk()
        ->assertSeeText('Imágenes clínicas')->assertSeeText('Radiografías')->assertSeeText('Fotos clínicas')
        ->assertSeeText('¿A qué pertenece?')->assertDontSeeText('Vincular imagen')
        ->assertSee('id="imagen-clinica-diente" type="text"', false)
        ->assertDontSeeText('Expediente general')->assertDontSee('optgroup label="Limpiezas"', false)
        ->assertSee('optgroup label="Aparatos ortopédicos"', false)
        ->assertSeeText('Hyrax · #'.$tratamiento->id.' · '.today()->format('d/m/Y').' · Activo');

    $this->postJson($alta, $datos)->assertUnprocessable()->assertJsonValidationErrors('destino');
    $this->postJson($alta, $descriptores + ['tipo' => 'foto', 'destino' => 'diente'])
        ->assertUnprocessable()->assertJsonValidationErrors('diente');
    $this->postJson($alta, $datos + ['destino' => 'limpiezas:'.$limpieza->id])
        ->assertUnprocessable()->assertJsonValidationErrors('destino');
    $this->postJson($alta, $datos + ['destino' => 'expediente'])
        ->assertUnprocessable()->assertJsonValidationErrors('destino');
    $this->postJson($alta, $datos + ['destino' => $clave, 'etapa' => 'antes'])->assertCreated();
    $inicio = $paciente->imagenesClinicas()->sole();
    expect($inicio->vinculos()->sole()->tratamiento)->toBe($clave);
    $disco->assertExists([$inicio->rutaVista(), $inicio->rutaMiniatura()]);

    $this->postJson($alta, $descriptores + [
        'tipo' => 'foto', 'destino' => $clave, 'etapa' => 'despues', 'descripcion' => 'Foto final',
    ])->assertCreated();
    $this->postJson($alta, $descriptores + [
        'tipo' => 'foto', 'destino' => 'diente', 'diente' => '36', 'descripcion' => 'Foto del diente',
    ])->assertCreated()->assertJsonPath('filtro', 'diente');

    $this->get($galeria.'&_galeria=1&tratamiento='.$clave)
        ->assertOk()->assertDontSee('name="viewport"', false)->assertDontSeeText('Foto del diente')
        ->assertSeeTextInOrder(['Comparación del tratamiento', 'Antes', 'Después', 'Foto de inicio', 'Foto final']);
    $this->get($galeria.'&_galeria=1&tratamiento=limpiezas:'.$limpieza->id)->assertNotFound();
    $this->get($galeria.'&_galeria=1&tratamiento=diente')
        ->assertOk()->assertSeeText('Foto del diente')->assertSeeText('Diente 36')->assertDontSeeText('Foto final');

    $url = route('imagenes-clinicas.archivo', [$paciente, $inicio, 'vista']);
    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
    $otroPaciente = Paciente::create(['nombre' => 'Otro paciente']);
    $this->get(route('imagenes-clinicas.archivo', [$otroPaciente, $inicio, 'vista']))->assertNotFound();
    $this->postJson(route('imagenes-clinicas.store', $otroPaciente), $datos + ['destino' => $clave])
        ->assertUnprocessable()->assertJsonValidationErrors('destino');
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('conserva la imagen hasta 5 MB y limita a 2 MB la versión optimizada', function () {
    $disco = Storage::fake('imagenes_local');
    $this->actingAs(User::factory()->create());
    $paciente = Paciente::create(['nombre' => 'Paciente de radiografía']);
    $alta = route('imagenes-clinicas.store', $paciente);
    $datos = [
        'tipo' => 'radiografia', 'destino' => 'diente', 'diente' => '36',
        'miniatura' => UploadedFile::fake()->image('miniatura.jpg', 400, 300),
    ];

    $this->postJson($alta, $datos + ['archivo' => UploadedFile::fake()->image('excede.png')->size(5121)])
        ->assertUnprocessable()->assertJsonValidationErrors('archivo');
    $this->postJson($alta, $datos + ['optimizada' => '1', 'archivo' => UploadedFile::fake()->image('rad.jpg')->size(2049)])
        ->assertUnprocessable()->assertJsonValidationErrors('archivo');

    $original = UploadedFile::fake()->image('radiografia.png', 2800, 2000);
    $contenido = file_get_contents($original->getPathname());
    $corte = intdiv(strlen($contenido), 2);
    $this->postJson($alta, $datos + ['partes' => [
        UploadedFile::fake()->createWithContent('parte.bin', substr($contenido, 0, $corte)),
        UploadedFile::fake()->createWithContent('parte.bin', substr($contenido, $corte)),
    ]])->assertCreated();
    $imagen = $paciente->imagenesClinicas()->sole();
    expect($disco->get($imagen->rutaVista()))->toBe($contenido);
    expect($imagen->original)->toBeNull();
    expect($disco->allFiles())->toHaveCount(2);

    $this->postJson($alta, $datos + [
        'optimizada' => '1', 'archivo' => UploadedFile::fake()->image('optimizada.jpg', 2000, 1400),
    ])->assertCreated();
    $optimizada = $paciente->imagenesClinicas()->latest('id')->firstOrFail();
    expect($disco->size($optimizada->rutaVista()))->toBeLessThanOrEqual(2 * 1024 * 1024);

    $estudio = array_replace($datos, ['destino' => 'estudio']) + ['archivo' => $original];
    $this->postJson($alta, $estudio)->assertUnprocessable()->assertJsonValidationErrors('tipo_radiografia');
    $this->postJson($alta, $estudio + ['tipo_radiografia' => 'panoramica'])
        ->assertCreated()->assertJsonPath('filtro', 'radiografias');
    $radiografia = $paciente->imagenesClinicas()->latest('id')->firstOrFail();
    expect($radiografia->tipo_radiografia)->toBe('panoramica');
    expect($radiografia->diente)->toBeNull();
    $this->get(route('pacientes.odontograma', ['paciente' => $paciente, 'tab' => 'imagenes', 'tratamiento' => 'radiografias', '_galeria' => 1]))
        ->assertOk()->assertSeeText('Panorámica');

    $antigua = $paciente->imagenesClinicas()->create([
        'tipo' => 'radiografia', 'ruta' => 'version-anterior', 'bytes' => strlen($contenido), 'original' => 'original-anterior.png',
    ]);
    $disco->put('original-anterior.png', $contenido);
    $disco->put('version-anterior.jpg', file_get_contents($datos['miniatura']->getPathname()));
    $this->get(route('imagenes-clinicas.archivo', [$paciente, $antigua, 'original']))->assertOk();
    $this->get(route('imagenes-clinicas.archivo', [$paciente, $antigua, 'vista']))->assertOk();

    $this->delete(route('pacientes.destroy', $paciente))->assertRedirect(route('pacientes.index'));
    expect($disco->allFiles())->toBeEmpty();
});
