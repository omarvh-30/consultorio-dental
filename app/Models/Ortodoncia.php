<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ortodoncia extends Model
{
    use HasFactory;

    public const TIPOS_BRACKETS = [
        'metálicos convencional' => 'Metálicos convencional',
        'metálicos autoligado' => 'Metálicos autoligado',
        'estéticos ceramico' => 'Estéticos cerámico',
        'estéticos zirconia' => 'Estéticos zirconia',
        'estéticos autoligado' => 'Estéticos autoligado',
        'alineadores' => 'Alineadores',
    ];

    protected $table = 'ortodoncias';

    protected $fillable = [
        'paciente_id',
        'tipo_brackets',
        'fecha_inicio',
        'estado',
        'diagnostico',
        'fecha_profilaxis',
        'fecha_colocacion',
        'fecha_retiro',
        'fecha_retenedores',
        'fecha_fin',
        'costo_inicial',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_profilaxis' => 'date',
        'fecha_colocacion' => 'date',
        'fecha_cierre_arcos' => 'date',
        'fecha_retiro' => 'date',
        'fecha_retenedores' => 'date',
        'fecha_fin' => 'date',
        'costo_inicial' => 'decimal:2',
    ];

    public function paciente()
    {
        return $this->belongsTo(Paciente::class);
    }

    public function citas()
    {
        return $this->hasMany(OrtodonciaCita::class);
    }

    public function abonos()
    {
        return $this->hasMany(OrtodonciaAbono::class);
    }

    public function aplicado(): BigDecimal
    {
        if ($this->relationLoaded('abonos')) {
            return $this->abonos->reduce(
                fn (BigDecimal $total, OrtodonciaAbono $abono) => $total->plus($abono->importe),
                BigDecimal::zero(),
            );
        }

        return BigDecimal::of($this->abonos()->sum('importe'));
    }

    public function saldoInicial(): ?BigDecimal
    {
        return $this->costo_inicial === null
            ? null
            : BigDecimal::of($this->costo_inicial)->minus($this->aplicado());
    }

    public function estaAbierta(): bool
    {
        return $this->estado !== 'finalizado';
    }

    public function fechaCierreArcos(): ?Carbon
    {
        return $this->fecha_cierre_arcos ?? $this->fecha_retiro;
    }

    public function seguimientoActivo(): bool
    {
        return $this->estaAbierta()
            && $this->diagnostico
            && $this->fecha_profilaxis
            && $this->fecha_colocacion
            && !$this->fechaCierreArcos();
    }
}
