<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrtodonciaAbono extends Model
{
    protected $table = 'ortodoncia_abonos';

    protected $fillable = ['importe', 'operacion'];

    protected $casts = ['importe' => 'decimal:2'];
}
