<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;

class Protesis extends Model
{
    protected $table = 'protesis';

    protected $fillable = [
        'paciente_id',
        'tipo',
        'zona',
        'fecha_inicio',
        'fecha_termino',
        'estado',
        'observaciones',
        'costo_total',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_termino' => 'date',
        'costo_total' => 'decimal:2',
    ];

    /* ================= RELACIONES ================= */

    public function paciente()
    {
        return $this->belongsTo(Paciente::class);
    }

    public function seguimientos()
    {
        return $this->hasMany(ProtesisSeguimiento::class)->orderBy('fecha');
    }

    public function totalPagado(): BigDecimal
    {
        if ($this->relationLoaded('seguimientos')) {
            return BigDecimal::sum('0.00', ...$this->seguimientos->pluck('pago'));
        }

        return BigDecimal::of($this->seguimientos()->reorder()->sum('pago'));
    }

    public function saldoPendiente(): ?BigDecimal
    {
        return BigDecimal::ofNullable($this->costo_total)?->minus($this->totalPagado());
    }

    /* ================= SCOPES ================= */

    public function scopeActiva($query)
    {
        return $query->where('estado', 'en_proceso');
    }
}
