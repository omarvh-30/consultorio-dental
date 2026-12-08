<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ImagenClinica extends Model
{
    protected $table = 'imagenes_clinicas';

    public const TIPOS = ['radiografia' => 'Radiografía', 'foto' => 'Foto clínica'];

    public const TRATAMIENTOS = [
        'ortodoncias' => 'Ortodoncias',
        'protesis' => 'Prótesis',
        'guardas' => 'Aparatos ortopédicos',
        'planes' => 'Planes dentales',
    ];

    public const FILTROS = [
        'diente' => 'Dientes específicos',
        'radiografias' => 'Radiografías',
    ];

    public const TIPOS_RADIOGRAFIA = [
        'panoramica' => 'Panorámica',
        'periapical' => 'Periapical',
        'aleta_mordida' => 'Aleta de mordida',
        'oclusal' => 'Oclusal',
        'cefalometrica' => 'Cefalométrica',
        'otra' => 'Otra',
    ];

    public const ETAPAS = ['antes' => 'Antes', 'durante' => 'Durante', 'despues' => 'Después'];

    protected $fillable = ['tipo', 'tipo_radiografia', 'fecha', 'diente', 'descripcion', 'cita_id', 'ruta', 'original', 'bytes'];

    protected $casts = ['fecha' => 'date'];

    public function vinculos(): HasMany
    {
        return $this->hasMany(ImagenClinicaTratamiento::class);
    }

    public function rutaVista(): string
    {
        return pathinfo($this->ruta, PATHINFO_EXTENSION) ? $this->ruta : "{$this->ruta}.jpg";
    }

    public function rutaMiniatura(): string
    {
        return Str::beforeLast($this->rutaVista(), '.').'-miniatura.jpg';
    }

    public static function permiteEtapa(?string $destino): bool
    {
        return $destino !== null && in_array(Str::before($destino, ':'), ['ortodoncias', 'protesis', 'guardas', 'planes'], true);
    }

    public static function tratamientos(Paciente $paciente): array
    {
        $paciente->loadMissing(['ortodoncias', 'protesis', 'guardas', 'planes.items']);

        $tratamientos = [];
        foreach (self::TRATAMIENTOS as $relacion => $grupo) {
            foreach ($paciente->{$relacion}->sortByDesc('id') as $tratamiento) {
                [$titulo, $activo] = match ($relacion) {
                    'ortodoncias' => ['Ortodoncia · '.$tratamiento->tipo_brackets, $tratamiento->estaAbierta()],
                    'protesis' => ['Prótesis · '.$tratamiento->tipo, $tratamiento->estado === 'en_proceso'],
                    'guardas' => [$tratamiento->nombre_aparato, $tratamiento->fecha_termino === null],
                    'planes' => [
                        'Plan dental'.($tratamiento->items->isNotEmpty() ? ' · Diente(s) '.$tratamiento->items->pluck('diente')->filter()->unique()->join(', ') : ''),
                        $tratamiento->estatus !== 'finalizado',
                    ],
                };

                $fecha = ($tratamiento->fecha_inicio ?? $tratamiento->created_at)?->format('d/m/Y');
                $estado = $activo ? 'Activo' : 'Finalizado';
                $tratamientos[$relacion.':'.$tratamiento->id] = "{$titulo} · #{$tratamiento->id} · {$fecha} · {$estado}";
            }
        }

        return $tratamientos;
    }
}
