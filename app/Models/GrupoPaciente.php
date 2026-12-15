<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrupoPaciente extends Model
{
    public const COLOR_PREDETERMINADO = '#1e40af';

    public const FORMATO_COLOR = '/\A#[a-f0-9]{6}\z/i';

    protected $table = 'grupos_pacientes';

    public $timestamps = false;

    protected $attributes = ['color' => self::COLOR_PREDETERMINADO];

    protected $fillable = ['nombre', 'color'];

    public function colorDeEtiqueta(): string
    {
        return preg_match(self::FORMATO_COLOR, (string) $this->color)
            ? strtolower($this->color)
            : self::COLOR_PREDETERMINADO;
    }
}
