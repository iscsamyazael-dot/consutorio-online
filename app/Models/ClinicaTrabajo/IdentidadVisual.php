<?php

namespace App\Models\ClinicaTrabajo;

use Illuminate\Database\Eloquent\Model;

class IdentidadVisual extends Model
{
    protected $table = 'identidad_visual';

    protected $fillable = [
        'color_primario', 'color_secundario', 'color_texto', 'color_acento',
        'color_interfaz_clave', 'color_encabezado_clave', 'color_pie_clave',
        'paleta_colores',
        'fuente', 'logo_ruta', 'logo_reporte_ruta', 'manual_ruta', 'origen', 'activo',
    ];

    protected $casts = [
        'paleta_colores' => 'array',
    ];

    protected $appends = ['paleta'];

    /** Claves válidas de la paleta para cada uso. */
    public const CLAVES_COLOR = ['primario', 'secundario', 'texto', 'acento'];

    /** Máximo de colores en la lista de la paleta. */
    public const MAX_COLORES_PALETA = 12;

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

    /**
     * Lista de colores disponibles para elegir en los usos.
     * Si no hay lista guardada, usa los cuatro colores base.
     */
    public function getPaletaAttribute(): array
    {
        $guardada = array_values(array_filter($this->paleta_colores ?? []));

        if (empty($guardada)) {
            return array_values(array_filter([
                $this->color_primario,
                $this->color_secundario,
                $this->color_texto,
                $this->color_acento,
            ]));
        }

        return array_slice($guardada, 0, self::MAX_COLORES_PALETA);
    }

    /** Logo para reportes PDF: el elegido para reportes o, si no hay, el de la aplicación. */
    public function getLogoReporteAttribute(): ?string
    {
        return $this->logo_reporte_ruta ?: $this->logo_ruta;
    }

    /** Color de la clave guardada: acepta una clave base o un hex de la paleta. Si no es válido, usa el primario. */
    private function colorDeClave(?string $clave): string
    {
        $colores = $this->colores();

        if (is_string($clave) && preg_match('/^#[0-9A-Fa-f]{6}$/', $clave)) {
            return strtoupper($clave);
        }

        return $colores[$clave ?? 'primario'] ?? $colores['primario'];
    }

    public function getColorInterfazAttribute(): string
    {
        return $this->colorDeClave($this->color_interfaz_clave);
    }

    public function getColorEncabezadoReporteAttribute(): string
    {
        return $this->colorDeClave($this->color_encabezado_clave);
    }

    public function getColorPieReporteAttribute(): string
    {
        return $this->colorDeClave($this->color_pie_clave);
    }
}