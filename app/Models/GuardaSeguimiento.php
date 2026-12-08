<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardaSeguimiento extends Model
{
    public const ETAPAS = [
        'impresiones' => 'Toma de impresiones',
        'entrega' => 'Entrega',
    ];

    public const REGISTRABLES = self::ETAPAS + ['abono' => 'Abono al aparato', 'revision' => 'Revisión'];

    public const TIPOS = self::REGISTRABLES + ['fabricacion' => 'Fabricación'];

    protected $fillable = ['cita_id', 'tipo', 'operacion', 'fecha', 'fecha_programada', 'observaciones', 'importe', 'firma'];

    protected $casts = ['fecha' => 'date', 'fecha_programada' => 'date', 'importe' => 'decimal:2'];
}
