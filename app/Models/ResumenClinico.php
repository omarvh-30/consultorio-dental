<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResumenClinico extends Model
{
    public const COLUMNAS_LISTADO = ['id', 'paciente_id', 'destinatario', 'odontologo', 'emitido_en'];

    protected $table = 'resumenes_clinicos';

    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'solicitud',
        'destinatario',
        'resumen',
        'odontologo',
        'emitido_en',
        'pdf_base64',
    ];

    protected $hidden = ['pdf_base64', 'resumen', 'solicitud'];

    protected function casts(): array
    {
        return ['emitido_en' => 'datetime'];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }
}
