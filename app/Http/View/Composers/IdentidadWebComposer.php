<?php

namespace App\Http\View\Composers;

use App\Models\ClinicaTrabajo\IdentidadVisual;
use Illuminate\View\View;

class IdentidadWebComposer
{
    /** Contraste mínimo WCAG AA para texto normal. */
    private const CONTRASTE_MINIMO = 3.0;

    /** Límite de oscurecimiento: si no se llega a 4.5:1 sin bajar de aquí, el color se conserva y el texto va oscuro. */
    private const FACTOR_MINIMO = 0.6;

    private const TEXTO_OSCURO = '#16233D';

    public function compose(View $view): void
    {
        $identidad = IdentidadVisual::actual();

        $view->with('identidadTema', $this->tema($identidad));

        try {
            $empresa = \App\Models\Empresa::first();
        } catch (\Throwable $e) {
            $empresa = null;
        }

        if ($empresa) {
            config([
                'adminlte.logo' => '<span class="simedis-brand-text"><b>' . e($empresa->nombre_empresa) . '</b><small>SIMEDIS · Salud y trabajo en equilibrio</small></span>',
            ]);
        }

        if ($identidad->logo_ruta && file_exists($identidad->logo_ruta)) {
            $view->with('empresaLogo', route('identidad.logo'));
            config([
                'adminlte.logo_img' => route('identidad.logo', ['icono' => 1, 'v' => $identidad->updated_at?->timestamp ?? time()]),
                'adminlte.logo_img_class' => 'brand-image brand-tenant',
            ]);
        }
    }

    /** Tokens de color y tipografía de una identidad. Lo usan la web y los PDF. */
    public function tema(IdentidadVisual $identidad): array
    {
        $colores = $identidad->colores();

        $primario = $identidad->color_interfaz;
        $secundario = $colores['secundario'];
        $texto = $colores['texto'];
        $acento = $colores['acento'] ?? $secundario;

        $boton = $this->resolverBoton($primario, $texto);
        $botonAcento = $this->resolverBoton($acento, $texto);
        $encabezado = $this->resolverBoton($identidad->color_encabezado_reporte, $texto);
        $pie = $this->resolverBoton($identidad->color_pie_reporte, $texto);

        return [
            'primario' => $primario,
            'primario_boton' => $boton['fondo'],
            'texto_sobre_primario' => $boton['texto'],
            'primario_rgb' => implode(', ', $this->rgb($boton['fondo'])),
            'acento' => $acento,
            'acento_boton' => $botonAcento['fondo'],
            'texto_sobre_acento' => $botonAcento['texto'],
            'secundario' => $secundario,
            'texto' => $texto,
            'claro' => $this->mezclarConBlanco($primario, 0.9),
            'claro_suave' => $this->mezclarConBlanco($primario, 0.96),
            'degradado' => 'linear-gradient(135deg, ' . $boton['fondo'] . ', ' . $botonAcento['fondo'] . ')',
            'fuente' => $identidad->fuente,
            'personalizada' => $identidad->exists,
            'encabezado_reporte' => $encabezado['fondo'],
            'pie_reporte' => $pie['fondo'],
            'pie_reporte_texto' => $pie['texto'],
        ];
    }

    /**
     * Devuelve el fondo para botones y encabezados, y el color del texto encima.
     * Si el color alcanza 4.5:1 con blanco (oscureciéndolo lo necesario, sin pasar de FACTOR_MINIMO),
     * usa blanco. Si es demasiado claro, conserva el color y elige texto oscuro.
     */
    private function resolverBoton(string $hex, string $textoMarca): array
    {
        for ($i = 0; $i <= 20; $i++) {
            $factor = 1 - ($i * 0.02);
            $candidato = $i === 0 ? $hex : $this->escalar($hex, $factor);

            if ($this->contraste('#FFFFFF', $candidato) >= self::CONTRASTE_MINIMO) {
                return ['fondo' => $candidato, 'texto' => '#FFFFFF'];
            }
        }

        return ['fondo' => $hex, 'texto' => $this->textoSobre($hex, $textoMarca)];
    }

    /** Elige entre blanco, el texto de la marca y un oscuro, el que tenga mejor contraste. */
    private function textoSobre(string $fondo, string $textoMarca): string
    {
        $mejor = '#FFFFFF';
        $mejorContraste = 0.0;

        foreach (['#FFFFFF', $textoMarca, self::TEXTO_OSCURO] as $candidato) {
            $c = $this->contraste($candidato, $fondo);
            if ($c > $mejorContraste) {
                $mejor = $candidato;
                $mejorContraste = $c;
            }
        }

        return $mejor;
    }

    /** Razón de contraste WCAG entre dos colores HEX (de 1 a 21). */
    private function contraste(string $a, string $b): float
    {
        $l1 = $this->luminancia($a);
        $l2 = $this->luminancia($b);

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /** Luminancia relativa WCAG de un color HEX. */
    private function luminancia(string $hex): float
    {
        $lineal = array_map(function (int $c) {
            $c = $c / 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $this->rgb($hex));

        return 0.2126 * $lineal[0] + 0.7152 * $lineal[1] + 0.0722 * $lineal[2];
    }

    /** Multiplica cada canal por $factor. Valores menores a 1 oscurecen el color. */
    private function escalar(string $hex, float $factor): string
    {
        $salida = '#';
        foreach ($this->rgb($hex) as $canal) {
            $salida .= str_pad(dechex((int) round($canal * $factor)), 2, '0', STR_PAD_LEFT);
        }

        return strtoupper($salida);
    }

    /** @return int[] Canales R, G y B como enteros de 0 a 255. */
    private function rgb(string $hex): array
    {
        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }

    /** Aclara un color HEX mezclándolo con blanco. $peso = 0 deja el color igual; 1 da blanco. */
    private function mezclarConBlanco(string $hex, float $peso): string
    {
        $salida = '#';
        foreach ($this->rgb($hex) as $canal) {
            $valor = (int) round($canal + (255 - $canal) * $peso);
            $salida .= str_pad(dechex($valor), 2, '0', STR_PAD_LEFT);
        }

        return strtoupper($salida);
    }
}