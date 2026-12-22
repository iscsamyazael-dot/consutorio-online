<?php

namespace App\Services\ClinicaTrabajo;

class PaginasDesdeManual
{
    /** Número de páginas del PDF, o 0 si pdfinfo no responde. */
    public function totalPaginas(string $rutaPdf): int
    {
        $salida = [];
        @exec('pdfinfo ' . escapeshellarg($rutaPdf), $salida, $codigo);
        if ($codigo !== 0) {
            return 0;
        }
        foreach ($salida as $linea) {
            if (preg_match('/^Pages:\s+(\d+)/', $linea, $m)) {
                return (int) $m[1];
            }
        }
        return 0;
    }

    /**
     * Texto de cada página, con clave = número de página.
     * Vacío si el PDF no tiene texto seleccionable (por ejemplo, un escaneo).
     *
     * @return array<int, string>
     */
    public function textoPaginas(string $rutaPdf, int $total): array
    {
        $textos = [];
        for ($p = 1; $p <= $total; $p++) {
            $salida = [];
            @exec('pdftotext -layout -f ' . $p . ' -l ' . $p . ' ' . escapeshellarg($rutaPdf) . ' -', $salida, $codigo);
            $textos[$p] = $codigo === 0 ? trim(implode("\n", $salida)) : '';
        }
        return $textos;
    }

    /** Renderiza una página completa en la resolución indicada. Devuelve la ruta del PNG o null si falla. */
    public function renderizar(string $rutaPdf, int $pagina, int $dpi, string $destino): ?string
    {
        @exec('pdftoppm -png -r ' . $dpi . ' -f ' . $pagina . ' -l ' . $pagina . ' -singlefile '
            . escapeshellarg($rutaPdf) . ' ' . escapeshellarg($destino), $salida, $codigo);
        return $codigo === 0 && is_file($destino . '.png') ? $destino . '.png' : null;
    }

    /**
     * Renderiza solo el área indicada de una página a alta resolución.
     * Las coordenadas son fracciones de la imagen de vista ($anchoVista x $altoVista a $dpiVista),
     * así el recorte coincide con lo que vio Gemini, incluso en páginas giradas.
     * $destino debe terminar en .png. Devuelve true si el archivo se creó.
     */
    public function recortarRegion(string $rutaPdf, int $pagina, float $x, float $y, float $ancho, float $alto, int $dpi, string $destino, int $anchoVista, int $altoVista, int $dpiVista): bool
    {
        $escala = $dpi / $dpiVista;
        $px = (int) round($x * $anchoVista * $escala);
        $py = (int) round($y * $altoVista * $escala);
        $pw = max(1, (int) round($ancho * $anchoVista * $escala));
        $ph = max(1, (int) round($alto * $altoVista * $escala));

        $base = preg_replace('/\.png$/i', '', $destino);
        @exec('pdftoppm -png -r ' . $dpi . ' -f ' . $pagina . ' -l ' . $pagina . ' -singlefile'
            . ' -x ' . $px . ' -y ' . $py . ' -W ' . $pw . ' -H ' . $ph . ' '
            . escapeshellarg($rutaPdf) . ' ' . escapeshellarg($base), $salida, $codigo);

        return $codigo === 0 && is_file($base . '.png');
    }

    /**
     * Extrae las imágenes incrustadas en el PDF que podrían ser logos.
     * Descarta fondos de página completa e íconos diminutos por tamaño y proporción.
     * Requiere pdfimages (poppler-utils). Devuelve los nombres de los PNG guardados.
     *
     * @return string[]
     */
    public function imagenesIncrustadas(string $rutaPdf, string $carpetaDestino, int $minimo = 80, int $maximo = 1000): array
    {
        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0755, true);
        }

        $prefijo = $carpetaDestino . DIRECTORY_SEPARATOR . 'emb';
        foreach (glob($prefijo . '-*.png') ?: [] as $anterior) {
            @unlink($anterior);
        }

        @exec('pdfimages -p -png ' . escapeshellarg($rutaPdf) . ' ' . escapeshellarg($prefijo), $salida, $codigo);
        if ($codigo !== 0) {
            return [];
        }

        $validas = [];
        foreach (glob($prefijo . '-*.png') ?: [] as $archivo) {
            $medidas = @getimagesize($archivo);
            $ancho = $medidas[0] ?? 0;
            $alto = $medidas[1] ?? 0;
            $proporcion = $alto > 0 ? $ancho / $alto : 0;

            $valida = $ancho >= $minimo && $alto >= $minimo
                && $ancho <= $maximo && $alto <= $maximo
                && $proporcion >= 0.25 && $proporcion <= 5;

            if ($valida) {
                $validas[] = basename($archivo);
            } else {
                @unlink($archivo);
            }
        }

        natsort($validas);
        return array_values($validas);
    }
}