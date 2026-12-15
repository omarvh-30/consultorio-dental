<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cita extends Model
{
    public const ESTADOS = [
        'programada' => 'Programada',
        'atendida' => 'Atendida',
        'cancelada' => 'Cancelada',
    ];

    public const SEGUIMIENTOS = [
        'ortodoncia' => 'Ortodoncia',
        'protesis' => 'Prótesis',
        'limpiezas' => 'Limpiezas',
        'guardas' => 'Aparatos ortopédicos',
    ];

    public function ortodoncia()
    {
        return $this->hasMany(OrtodonciaCita::class);
    }

    public function protesis()
    {
        return $this->hasMany(ProtesisSeguimiento::class);
    }

    public function limpiezas()
    {
        return $this->hasMany(LimpiezaSeguimiento::class);
    }

    public function guardas()
    {
        return $this->hasMany(GuardaSeguimiento::class);
    }

    protected $fillable = [
        'paciente_id',
        'fecha_hora',
        'motivo',
        'estado',
        'observaciones'
    ];

    public function paciente()
    {
        return $this->belongsTo(Paciente::class);
    }

    public function tieneNotaClinica(): bool
    {
        return in_array($this->estado, ['programada', 'atendida'], true) && $this->evolucion !== null;
    }

    public function tienePdfClinico(): bool
    {
        return $this->estado === 'atendida'
            && filled($this->evolucion?->diagnostico)
            && filled($this->evolucion?->procedimiento);
    }

    public function evolucion()
    {
        return $this->hasOne(EvolucionClinica::class);
    }
    
    protected $table = 'citas';

    protected $dates = ['fecha_hora'];
    
    protected $casts = [
    'fecha_hora' => 'datetime',
    ];
}

