<?php

namespace App\Support;

use App\Models\ImagenClinica;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ArchivosClinicos
{
    public const MAXIMO_ORIGEN_MB = 100;

    public const UMBRAL_MB = 5;

    public const MAXIMO_VISTA_MB = 2;

    public static function disco(): Filesystem
    {
        return Storage::disk(config('filesystems.imagenes_clinicas') ?: (app()->isProduction() ? 's3' : 'imagenes_local'));
    }

    public function guardar(UploadedFile $archivo, UploadedFile $vista, callable $registrar): ImagenClinica
    {
        $imagen = @imagecreatefromjpeg($vista->getPathname());
        if (!$imagen) {
            throw ValidationException::withMessages(['archivo' => 'No pudimos leer la imagen. Selecciona un JPG, PNG o WebP válido.']);
        }

        $miniatura = $this->jpeg($imagen, 430, 120 * 1024);
        $disco = self::disco();
        $base = 'imagenes-clinicas/'.str()->uuid();
        $ruta = $base.'.'.$archivo->guessExtension();
        $rutaMiniatura = $base.'-miniatura.jpg';

        try {
            if (!$disco->putFileAs(dirname($ruta), $archivo, basename($ruta), ['ContentType' => $archivo->getMimeType()])
                || !$disco->put($rutaMiniatura, $miniatura, ['ContentType' => 'image/jpeg'])) {
                throw new RuntimeException('No se pudo guardar la imagen clínica.');
            }

            return $registrar(['ruta' => $ruta, 'bytes' => $archivo->getSize()]);
        } catch (Throwable $error) {
            try {
                $disco->delete([$ruta, $rutaMiniatura]);
            } catch (Throwable $limpieza) {
                report($limpieza);
            }

            throw $error;
        }
    }

    public static function borrar(ImagenClinica $imagen): void
    {
        $rutas = [$imagen->rutaVista(), $imagen->rutaMiniatura()];
        if ($imagen->original) {
            $rutas[] = $imagen->original;
        }
        self::disco()->delete($rutas);
    }

    private function jpeg(\GdImage $imagen, int $lado, int $maximo): string
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        do {
            $escala = min(1, $lado / max($ancho, $alto));
            $anchoDestino = max(1, (int) round($ancho * $escala));
            $altoDestino = max(1, (int) round($alto * $escala));
            $lienzo = imagecreatetruecolor($anchoDestino, $altoDestino);
            imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
            imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, $anchoDestino, $altoDestino, $ancho, $alto);

            foreach ([90, 80, 68] as $calidad) {
                ob_start();
                imagejpeg($lienzo, null, $calidad);
                $jpeg = ob_get_clean();
                if ($jpeg && strlen($jpeg) <= $maximo) {
                    return $jpeg;
                }
            }

            $lado = (int) ($lado * 0.75);
        } while ($lado >= 100);

        throw ValidationException::withMessages(['archivo' => 'No se pudo preparar la imagen con el tamaño permitido.']);
    }
}
