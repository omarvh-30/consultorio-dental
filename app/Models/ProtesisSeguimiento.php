<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProtesisSeguimiento extends Model
{
    public const ETAPAS = [
        'preparacion' => 'Preparación',
        'impresion' => 'Impresión',
        'provisional' => 'Provisional',
        'prueba' => 'Prueba',
        'ajuste' => 'Ajuste',
        'cementacion' => 'Cementación',
    ];

    protected $fillable = [
        'cita_id',
        'protesis_id',
        'fecha',
        'tipo_evento',
        'descripcion',
        'pago',
        'firma',
    ];

    protected $casts = [
        'fecha' => 'date',
        'pago' => 'decimal:2',
    ];

    public function protesis()
    {
        return $this->belongsTo(Protesis::class);
    }
}
