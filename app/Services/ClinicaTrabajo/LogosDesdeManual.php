<?php

namespace App\Services\ClinicaTrabajo;

class LogosDesdeManual
{
    private const MIN_LADO = 60;
    private const MAX_LADO = 600;
    private const MAX_CANDIDATOS = 6;

    /**
     * Devuelve los nombres de archivo de hasta seis imágenes pequeñas del PDF.
     * Si pdfimages no existe o falla, devuelve [].
     */
    public function candidatos(string $rutaPdf, string $carpetaDestino): array
    {
        $lista = [];
        @exec('pdfimages -list ' . escapeshellarg($rutaPdf), $lista, $codigo);
        if ($codigo !== 0 || count($lista) < 3) {
            return [];
        }

        // Columnas de pdfimages -list: page num type width height ...
        $numeros = [];
        foreach (array_slice($lista, 2) as $linea) {
            $c = preg_split('/\s+/', trim($linea));
            if (count($c) < 5 || $c[2] !== 'image') {
                continue;
            }
            $ancho = (int) $c[3];
            $alto = (int) $c[4];
            if (min($ancho, $alto) >= self::MIN_LADO && max($ancho, $alto) <= self::MAX_LADO) {
                $numeros[] = (int) $c[1];
            }
        }
        $numeros = array_slice(array_unique($numeros), 0, self::MAX_CANDIDATOS);
        if ($numeros === []) {
            return [];
        }

        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0755, true);
        }
        $prefijo = $carpetaDestino . DIRECTORY_SEPARATOR . 'img';
        @exec('pdfimages -png ' . escapeshellarg($rutaPdf) . ' ' . escapeshellarg($prefijo));

        $archivos = [];
        foreach ($numeros as $numero) {
            $archivo = sprintf('%s-%03d.png', $prefijo, $numero);
            if (is_file($archivo)) {
                $archivos[] = basename($archivo);
            }
        }

        // Borra las imágenes que no son candidatas
        foreach (glob($prefijo . '-*.png') as $sobrante) {
            if (!in_array(basename($sobrante), $archivos, true)) {
                @unlink($sobrante);
            }
        }

        return $archivos;
    }
}