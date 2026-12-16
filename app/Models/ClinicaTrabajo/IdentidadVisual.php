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

       /** Colores base de la aplicación, usados cuando el tenant no tiene identidad activa. */
        /** Colores originales de la aplicación (tomados del código del servidor), usados sin manual. */
    public const BASE = [
        'color_primario' => '#0D6EFD',
        'color_secundario' => '#6C757D',
        'color_texto' => '#343A40',
        'color_acento' => '#087C8C',
        'fuente' => 'Source Sans Pro',
        'origen' => 'paleta',
    ];

    /** Identidad activa sin escribir en la base. Si no existe, devuelve la base en memoria. */
    public static function actual(): self
    {
        return static::where('activo', 1)->first() ?? new static(self::BASE + ['activo' => 0]);
    }

    /** Identidad activa para la pantalla de configuración: solo aquí se crea la fila base. */
    public static function actualOCrear(): self
    {
        return static::where('activo', 1)->first() ?? static::create(self::BASE + ['activo' => 1]);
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