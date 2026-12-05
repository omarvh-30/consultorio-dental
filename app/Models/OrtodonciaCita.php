<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrtodonciaCita extends Model
{
    use HasFactory;

    protected $table = 'ortodoncia_citas';

    protected $fillable = [
        'cita_id',
        'ortodoncia_id',
        'arco_superior',
        'arco_inferior',
        'fecha',
        'pago',
        'firma',
        'operacion',
    ];

    protected $casts = ['fecha' => 'date', 'pago' => 'decimal:2'];

    /* ======================
        RELACIONES
    ====================== */

    // Cita pertenece a un tratamiento de ortodoncia
    public function ortodoncia()
    {
        return $this->belongsTo(Ortodoncia::class);
    }
}
