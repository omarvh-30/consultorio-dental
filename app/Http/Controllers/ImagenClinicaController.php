<?php

namespace App\Http\Controllers;

use App\Models\ImagenClinica;
use App\Models\Paciente;
use App\Support\ArchivosClinicos;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ImagenClinicaController extends Controller
{
    public function store(Request $request, Paciente $paciente, ArchivosClinicos $archivos)
    {
        $tratamientos = ImagenClinica::tratamientos($paciente);
        $destino = $request->input('destino');
        $citaId = is_string($destino) && preg_match('/^cita:([1-9][0-9]*)$/D', $destino, $cita) ? $cita[1] : null;
        $maximo = $request->boolean('optimizada') ? ArchivosClinicos::MAXIMO_VISTA_MB : ArchivosClinicos::UMBRAL_MB;
        $esRadiografia = $request->input('tipo') === 'radiografia';
        $esDiente = $destino === 'diente';
        $clasificarRadiografia = $esRadiografia && !$esDiente;
        $destinos = ['diente', ...array_keys($tratamientos)];
        if ($esRadiografia) {
            $destinos[] = 'estudio';
        }

        if ($citaId && $paciente->citas()->whereKey($citaId)->exists()) {
            $destinos[] = $destino;
        }

        $datos = $request->validateWithBag('imagenClinica', [
            'tipo' => ['required', Rule::in(array_keys(ImagenClinica::TIPOS))],
            'destino' => ['required', 'string', Rule::in($destinos)],
            'etapa' => ['nullable', Rule::prohibitedIf(!is_string($destino) || !ImagenClinica::permiteEtapa($destino) || $request->input('tipo') !== 'foto'), Rule::in(array_keys(ImagenClinica::ETAPAS))],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'diente' => [Rule::excludeIf(!$esDiente), 'required', 'regex:/^(?:[1-4][1-8]|[5-8][1-5])$/D'],
            'tipo_radiografia' => [Rule::excludeIf(!$clasificarRadiografia), 'required', Rule::in(array_keys(ImagenClinica::TIPOS_RADIOGRAFIA))],
            'descripcion' => ['nullable', 'string', 'max:250'],
            'archivo' => ['required_without:partes', 'prohibits:partes', 'file'],
            'partes' => ['required_without:archivo', 'array', 'list', 'max:3'],
            'partes.*' => ['required', 'file', 'max:2048'],
            'miniatura' => ['required', 'file', 'mimes:jpeg,jpg', 'max:128', 'dimensions:max_width=430,max_height=430'],
        ], [
            'destino.required' => 'Selecciona a qué pertenece la imagen.',
            'destino.in' => 'Selecciona un destino del expediente de este paciente.',
            'diente.required' => 'Escribe el número del diente al que pertenece la imagen.',
            'diente.regex' => 'Escribe un número de diente válido del odontograma, por ejemplo 36.',
            'tipo_radiografia.required' => 'Selecciona el tipo de radiografía.',
        ]);

        $temporal = null;
        try {
            $archivo = $request->file('archivo');
            if (!$archivo) {
                // El límite de PHP por archivo puede ser menor que el permitido por el formulario local.
                $temporal = tmpfile();
                if (!$temporal) {
                    throw new RuntimeException('No fue posible preparar el archivo temporal.');
                }

                foreach ($request->file('partes') as $parte) {
                    $lectura = fopen($parte->getPathname(), 'rb');
                    if (!$lectura) {
                        throw new RuntimeException('No fue posible leer una parte de la imagen.');
                    }
                    try {
                        stream_copy_to_stream($lectura, $temporal);
                    } finally {
                        fclose($lectura);
                    }
                }

                fflush($temporal);
                $archivo = new UploadedFile(stream_get_meta_data($temporal)['uri'], 'imagen', null, null, true);
            }

            $reglasArchivo = ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.($maximo * 1024), 'dimensions:min_width=1,min_height=1'];
            if ($request->boolean('optimizada')) {
                $reglasArchivo[] = 'dimensions:max_width=2400,max_height=2400';
            }
            validator(['archivo' => $archivo], ['archivo' => $reglasArchivo], [
                'archivo.max' => "La imagen preparada debe pesar {$maximo} MB o menos.",
            ])->validate();

            $tratamiento = isset($tratamientos[$destino]) ? $destino : null;
            $archivos->guardar($archivo, $request->file('miniatura'), function (array $ficheros) use ($paciente, $datos, $tratamiento, $citaId) {
                return DB::transaction(function () use ($paciente, $datos, $tratamiento, $citaId, $ficheros) {
                    $paciente = Paciente::query()->lockForUpdate()->findOrFail($paciente->id);
                    $imagen = $paciente->imagenesClinicas()->create($ficheros + Arr::only($datos, [
                        'tipo', 'tipo_radiografia', 'fecha', 'diente', 'descripcion',
                    ]) + ['cita_id' => $citaId]);

                    if ($tratamiento) {
                        $imagen->vinculos()->create(['tratamiento' => $tratamiento, 'etapa' => $datos['etapa'] ?? null]);
                    }

                    return $imagen;
                });
            });
        } catch (ValidationException $error) {
            throw $error->errorBag('imagenClinica');
        } catch (Throwable $error) {
            report($error);
            $mensaje = 'No pudimos guardar la imagen. Inténtalo de nuevo.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $mensaje], 500);
            }

            return back()->withInput()->withErrors(['archivo' => $mensaje], 'imagenClinica');
        } finally {
            if (is_resource($temporal)) {
                fclose($temporal);
            }
        }

        $mensaje = 'Imagen clínica guardada.';
        $filtro = match ($destino) {
            'diente' => 'diente',
            'estudio' => 'radiografias',
            default => $tratamiento,
        };
        if ($request->expectsJson()) {
            return response()->json(['message' => $mensaje, 'filtro' => $filtro], 201);
        }

        return redirect()->route('pacientes.odontograma', array_filter([
            'paciente' => $paciente->id, 'tab' => 'imagenes', 'tratamiento' => $filtro, 'cita' => $citaId,
        ]))->with('success', $mensaje);
    }

    public function archivo(Paciente $paciente, ImagenClinica $imagen, string $version)
    {
        abort_unless($imagen->paciente_id === $paciente->id, 404);
        $ruta = match ($version) {
            'miniatura' => $imagen->rutaMiniatura(),
            'vista' => $imagen->rutaVista(),
            'original' => $imagen->original,
            default => null,
        };
        abort_unless($ruta, 404);
        $disco = ArchivosClinicos::disco();
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if ($disco instanceof AwsS3V3Adapter) {
            return redirect()->away($disco->temporaryUrl($ruta, now()->addMinutes(2), [
                'ResponseCacheControl' => 'private, no-store',
                'ResponseContentDisposition' => 'inline',
            ]), 302, $headers);
        }

        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta, null, $headers);
    }
}
