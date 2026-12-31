<?php

namespace App\Services\ClinicaTrabajo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QuitarFondoLogo
{
    /** Píxeles con R, G y B desde este valor se consideran fondo claro. Si queda un halo gris, bájalo a 220. */
    private const UMBRAL = 232;

    private const MODELO = 'gemini-3.5-flash-lite';

    /**
     * Convierte el fondo claro conectado a los bordes en transparencia y guarda el resultado como PNG.
     * Si $quitarBlancoInterior es true (logo del sistema), primero Gemini localiza el sello para descartar
     * líneas y halos sueltos, y después también se quita el blanco interior.
     * Devuelve la nueva ruta, o null si no se pudo procesar.
     */
    public static function aPng(string $ruta, bool $quitarBlancoInterior = false): ?string
    {
        if (!function_exists('imagecreatetruecolor')) {
            return null;
        }
        ini_set('memory_limit', '512M');

        $fuente = $ruta;
        if ($quitarBlancoInterior) {
            $recortado = self::recortarConIA($ruta);
            if ($recortado !== null) {
                $fuente = $recortado;
            }
        }

        $ext = strtolower(pathinfo($fuente, PATHINFO_EXTENSION));
        $origen = match ($ext) {
            'png' => @imagecreatefrompng($fuente),
            'jpg', 'jpeg' => @imagecreatefromjpeg($fuente),
            default => null,
        };
        if (!$origen) {
            if ($fuente !== $ruta) {
                @unlink($fuente);
            }
            return null;
        }

        $w = imagesx($origen);
        $h = imagesy($origen);

        $img = imagecreatetruecolor($w, $h);
        imagesavealpha($img, true);
        imagealphablending($img, false);
        imagecopy($img, $origen, 0, 0, 0, 0, $w, $h);
        $transparente = imagecolorallocatealpha($img, 0, 0, 0, 127);

        // Relleno desde los bordes: solo se borra el fondo conectado con el exterior
        $pila = [];
        for ($x = 0; $x < $w; $x++) {
            $pila[] = $x;
            $pila[] = ($h - 1) * $w + $x;
        }
        for ($y = 1; $y < $h - 1; $y++) {
            $pila[] = $y * $w;
            $pila[] = $y * $w + $w - 1;
        }

        $visitado = [];
        while ($pila) {
            $i = array_pop($pila);
            if (isset($visitado[$i])) {
                continue;
            }
            $visitado[$i] = true;

            $x = $i % $w;
            $y = intdiv($i, $w);
            if (!self::esFondo($origen, $x, $y)) {
                continue;
            }

            imagesetpixel($img, $x, $y, $transparente);
            if ($x > 0) $pila[] = $i - 1;
            if ($x < $w - 1) $pila[] = $i + 1;
            if ($y > 0) $pila[] = $i - $w;
            if ($y < $h - 1) $pila[] = $i + $w;
        }

        // Quita también el blanco interior (por ejemplo, el disco blanco de un sello)
        if ($quitarBlancoInterior) {
            for ($y = 0; $y < $h; $y++) {
                for ($x = 0; $x < $w; $x++) {
                    if (self::esBlancoPuro($origen, $x, $y)) {
                        imagesetpixel($img, $x, $y, $transparente);
                    }
                }
            }
        }

        imagedestroy($origen);

        // Recorta el espacio transparente sobrante
        $recortada = imagecropauto($img, IMG_CROP_TRANSPARENT);
        if ($recortada !== false) {
            imagedestroy($img);
            $img = $recortada;
        }

        $destino = preg_replace('/\.(jpe?g|png)$/i', '.png', $ruta);
        imagesavealpha($img, true);
        imagepng($img, $destino);
        imagedestroy($img);

        // Limpieza de archivos temporales y del original si cambió de formato
        if ($fuente !== $ruta && is_file($fuente)) {
            @unlink($fuente);
        }
        if ($destino !== $ruta && is_file($ruta)) {
            @unlink($ruta);
        }

        return $destino;
    }

    /**
     * Pide a Gemini la caja que contiene solo el sello y devuelve la ruta de una copia recortada,
     * o null si no se pudo (sin conexión, respuesta inválida o caja que no recorta nada).
     */
    private static function recortarConIA(string $ruta): ?string
    {
        $info = @getimagesize($ruta);
        if (!$info) {
            return null;
        }
        [$w, $h] = $info;

        $data = self::consultarGemini([
            ['text' => self::promptSello()],
            ['inline_data' => [
                'mime_type' => $info['mime'] ?? 'image/png',
                'data' => base64_encode((string) file_get_contents($ruta)),
            ]],
        ]);

        $caja = $data['box_2d'] ?? null;
        if (!is_array($caja) || count($caja) !== 4) {
            return null;
        }

        $valores = array_map(fn ($v) => is_numeric($v) ? (float) $v : null, $caja);
        if (in_array(null, $valores, true)) {
            return null;
        }

        [$ymin, $xmin, $ymax, $xmax] = array_map(fn ($v) => max(0, min(1000, $v)), $valores);
        if ($xmax - $xmin < 20 || $ymax - $ymin < 20) {
            return null;
        }
        if ((($xmax - $xmin) * ($ymax - $ymin)) / 1000000 > 0.98) {
            return null; // la caja ocupa casi toda la imagen: no aporta recorte
        }

        // Pasa a píxeles con un margen de 1 % para no cortar el borde del sello
        $margenX = $w * 0.04;
        $margenY = $h * 0.04;
        $x1 = (int) max(0, floor($xmin / 1000 * $w - $margenX));
        $y1 = (int) max(0, floor($ymin / 1000 * $h - $margenY));
        $x2 = (int) min($w, ceil($xmax / 1000 * $w + $margenX));
        $y2 = (int) min($h, ceil($ymax / 1000 * $h + $margenY));

        $imagen = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($ruta) : @imagecreatefromjpeg($ruta);
        if (!$imagen) {
            return null;
        }
        imagesavealpha($imagen, true);
        $recorte = imagecrop($imagen, ['x' => $x1, 'y' => $y1, 'width' => $x2 - $x1, 'height' => $y2 - $y1]);
        imagedestroy($imagen);
        if ($recorte === false) {
            return null;
        }

        $salida = preg_replace('/\.(jpe?g|png)$/i', '_ia.png', $ruta);
        imagepng($recorte, $salida);
        imagedestroy($recorte);

        return $salida;
    }

    private static function promptSello(): string
    {
        return <<<PROMPT
        Eres experto en identidad visual. Te envío la imagen de un logotipo o logoemblema.

        TAREA
        Devuelve el recuadro que rodea el logotipo completo: el símbolo y el nombre de la marca si forman parte del logo.

        REGLAS CRÍTICAS
        - Un logo con texto suele ser más ancho de lo que parece. Incluye TODAS las letras, la última palabra y cada línea de texto completas, aunque el recuadro quede más grande.
        - Si el logo está dentro de un rectángulo, una franja o un fondo de color, el recuadro debe incluir ese rectángulo completo.
        - El borde del recuadro debe quedar en el espacio vacío después de la última letra o del último elemento, nunca dentro de una letra o de un símbolo.
        - Ante la duda, amplía el recuadro: es preferible dejar espacio vacío que cortar una letra o un borde.
        - Excluye líneas delgadas sueltas separadas del logo, puntos tenues, sombras y leyendas que no formen parte del logotipo.
        - Las coordenadas van de 0 a 1000, relativas a la imagen: box_2d = [ymin, xmin, ymax, xmax].

        Devuelve EXCLUSIVAMENTE este JSON, sin Markdown:
        {"box_2d": [120, 80, 860, 920]}
        PROMPT;
    }

    private static function esquemaCaja(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'box_2d' => [
                    'type' => 'ARRAY',
                    'items' => ['type' => 'INTEGER'],
                ],
            ],
            'required' => ['box_2d'],
        ];
    }

    private static function consultarGemini(array $partes): ?array
    {
        for ($intento = 1; $intento <= 2; $intento++) {
            try {
                $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . self::MODELO
                    . ':generateContent?key=' . config('services.gemini.key', env('GEMINI_API_KEY'));

                $respuesta = Http::timeout(120)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => $partes]],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => self::esquemaCaja(),
                    ],
                ]);

                if (!$respuesta->successful()) {
                    Log::error('QuitarFondoLogo: error HTTP de Gemini', [
                        'status' => $respuesta->status(),
                        'body' => mb_substr($respuesta->body(), 0, 500),
                        'intento' => $intento,
                    ]);
                    continue;
                }

                $data = json_decode((string) $respuesta->json('candidates.0.content.parts.0.text'), true);
                if (is_array($data)) {
                    return $data;
                }

                Log::warning('QuitarFondoLogo: JSON inválido de Gemini', ['intento' => $intento]);
            } catch (\Throwable $e) {
                Log::error('QuitarFondoLogo: excepción al consultar Gemini', ['error' => $e->getMessage()]);
            }
        }

        return null;
    }

    private static function esFondo($imagen, int $x, int $y): bool
    {
        $c = imagecolorat($imagen, $x, $y);
        if ((($c >> 24) & 0x7F) > 64) {
            return true; // ya era transparente
        }
        $r = ($c >> 16) & 0xFF;
        $g = ($c >> 8) & 0xFF;
        $b = $c & 0xFF;

        return $r >= self::UMBRAL && $g >= self::UMBRAL && $b >= self::UMBRAL;
    }

    private static function esBlancoPuro($imagen, int $x, int $y): bool
    {
        $c = imagecolorat($imagen, $x, $y);
        if ((($c >> 24) & 0x7F) > 64) {
            return true;
        }
        $r = ($c >> 16) & 0xFF;
        $g = ($c >> 8) & 0xFF;
        $b = $c & 0xFF;

        return $r >= 240 && $g >= 240 && $b >= 240;
    }
}