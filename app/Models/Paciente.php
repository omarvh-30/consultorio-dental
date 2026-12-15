<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Odontograma;

class Paciente extends Model
{
    protected $fillable = [
        'nombre',
        'grupo_paciente_id',
        'telefono',
        'email',
        'fecha_nacimiento',
        'sexo',
        'alergias',

        'antecedentes_heredofamiliares',
        'antecedentes_patologicos',
        'antecedentes_no_patologicos',

        'tratamiento_medico',

        'enfermedades',
        'traumatismos',
        'transfusiones_cirugias',

        'tipo_sangre',

        'contacto_emergencia',
        'telefono_emergencia',

        'motivo_consulta',

        'es_ortodoncia',
        'es_protesis',
        'es_guardas',
    ];

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoPaciente::class, 'grupo_paciente_id');
    }

    public function resumenesClinicos(): HasMany
    {
        return $this->hasMany(ResumenClinico::class);
    }

    public function imagenesClinicas()
    {
        return $this->hasMany(ImagenClinica::class);
    }

    public function planes()
    {
        return $this->hasMany(TreatmentPlan::class);
    }

    public function citas()
    {
        return $this->hasMany(Cita::class);
    }

    public function historiaClinica()
    {
        return $this->hasOne(HistoriaClinica::class);
    }
    public function odontograma()
    {
        return $this->hasMany(Odontograma::class);
    }
    protected $casts = [
    'es_ortodoncia' => 'boolean', 'es_protesis' => 'boolean', 'es_guardas' => 'boolean',
    ];

    public function ortodoncia()
    {
        return $this->hasOne(Ortodoncia::class)->latestOfMany();
    }
    public function ortodoncias()
    {
        return $this->hasMany(Ortodoncia::class);
    }

    public function protesis()
    {
        return $this->hasMany(Protesis::class);
    }

    public function protesisActiva()
    {
        return $this->hasOne(Protesis::class)
                    ->where('estado', 'en_proceso');
    }

    public function guardas()
    {
        return $this->hasMany(Guarda::class);
    }

    public function limpiezas()
    {
        return $this->hasMany(Limpieza::class);
    }
    public function limpiezaActiva()
    {
        return $this->hasOne(Limpieza::class)
                    ->where('estado', 'activa');
    }
}
