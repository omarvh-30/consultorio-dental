<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImagenClinicaTratamiento extends Model
{
    protected $table = 'imagen_clinica_tratamientos';

    protected $fillable = ['tratamiento', 'etapa'];

    public $incrementing = false;

    public $timestamps = false;
}
