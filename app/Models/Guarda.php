<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guarda extends Model
{
    public const TIPOS = ['superior' => 'Superior', 'inferior' => 'Inferior', 'ambos' => 'Ambos'];

    public const SIN_ARCADA = 'no_aplica';

    protected $fillable = ['nombre_aparato', 'tipo', 'fecha_inicio', 'costo_total', 'observaciones'];

    protected $casts = [
        'fecha_inicio' => 'date',
        'proxima_revision' => 'date',
        'fecha_termino' => 'date',
        'costo_total' => 'decimal:2',
    ];

    public function arcada(): ?string
    {
        return self::TIPOS[$this->tipo] ?? null;
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function seguimientos(): HasMany
    {
        return $this->hasMany(GuardaSeguimiento::class);
    }

    public function abonado(): BigDecimal
    {
        return $this->seguimientos->where('tipo', '!=', 'revision')
            ->reduce(fn (BigDecimal $total, GuardaSeguimiento $paso) => $total->plus($paso->importe), BigDecimal::zero());
    }

    public function saldo(): BigDecimal
    {
        return BigDecimal::of($this->costo_total)->minus($this->abonado());
    }

    public function cobradoEnRevisiones(): BigDecimal
    {
        return $this->seguimientos->where('tipo', 'revision')
            ->reduce(fn (BigDecimal $total, GuardaSeguimiento $paso) => $total->plus($paso->importe), BigDecimal::zero());
    }

    public function entregadoYLiquidado(): bool
    {
        return $this->siguienteEtapa() === null && $this->saldo()->isZero();
    }

    public function siguienteEtapa(): ?string
    {
        foreach (array_keys(GuardaSeguimiento::ETAPAS) as $etapa) {
            if (! $this->seguimientos->contains('tipo', $etapa)) {
                return $etapa;
            }
        }

        return null;
    }
}
