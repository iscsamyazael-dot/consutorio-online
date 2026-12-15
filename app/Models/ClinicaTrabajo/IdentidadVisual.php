<?php

namespace App\Models\ClinicaTrabajo;

use Illuminate\Database\Eloquent\Model;

class IdentidadVisual extends Model
{
    protected $table = 'identidad_visual';

    protected $fillable = [
        'color_primario', 'color_secundario', 'color_texto', 'color_acento',
        'fuente', 'logo_ruta', 'manual_ruta', 'origen', 'activo',
    ];

    /** Registro activo; lo crea con los valores por defecto si no existe. */
    public static function actual(): self
    {
        return static::firstOrCreate(['activo' => 1]);
    }

    /** Colores en la forma que usan los PDF. */
    public function colores(): array
    {
        return [
            'primario' => $this->color_primario,
            'secundario' => $this->color_secundario,
            'texto' => $this->color_texto,
            'acento' => $this->color_acento ?: $this->color_primario,
        ];
    }
}