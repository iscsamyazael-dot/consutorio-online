<?php

namespace App\Services\ClinicaTrabajo;

use App\Http\Controllers\ClinicaTrabajo\IdentidadVisualController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LogosConIA
{
    private const MODELO = 'gemini-3.5-flash-lite';
    private const MAX_PAGINAS = 20;
    private const MAX_LOGOS = 30;
    private const DPI_VISTA = 150;
    private const DPI_RECORTE = 600;
    private const DPI_LECTURA = 90;
    private const UMBRAL_REPETIDO = 4;
    private const MARGEN_X = 0.10;
    private const MARGEN_Y = 0.12;
    private const PATRON_PISTA = '/\blogos?\b|\blogotipos?\b|\blogoemblemas?\b|\bisotipos?\b|\bs[ií]mbolos?\b|symbol|variante|negativ|contorno|outline|monocrom|calado|reversi/iu';

    /**
     * Devuelve los nombres de los logos aprobados guardados en $carpetaDestino.
     * Primero usa las imágenes incrustadas del PDF. Si no hay, barre las páginas que mencionan
     * logo, isotipo, símbolo o variantes (o todas, si el texto no sirve), pide las cajas a Gemini
     * en dos pases y verifica cada recorte. Los rechazados se guardan como revisar-*.png.
     *
     * @return string[]
     */
    public function detectar(string $rutaPdf, string $carpetaDestino): array
    {
        set_time_limit(300);

        $servicio = new PaginasDesdeManual();

        $total = min($servicio->totalPaginas($rutaPdf), self::MAX_PAGINAS);
        if ($total < 1) {
            return [];
        }
        if (!is_dir($carpetaDestino)) {
            mkdir($carpetaDestino, 0755, true);
        }

        $paginas = $this->paginasCandidatas($servicio, $rutaPdf, $total, $carpetaDestino);

        $partesVista = [];
        $dimensiones = [];
        foreach ($paginas as $p) {
            $vista = $servicio->renderizar($rutaPdf, $p, self::DPI_VISTA, $carpetaDestino . DIRECTORY_SEPARATOR . 'vista-' . $p);
            if (!$vista) {
                continue;
            }
            $partesVista[] = ['text' => "Página {$p}:"];
            $partesVista[] = ['inline_data' => [
                'mime_type' => 'image/png',
                'data' => base64_encode((string) file_get_contents($vista)),
            ]];
            $dimensiones[$p] = @getimagesize($vista) ?: [0, 0];
        }
        if ($partesVista === []) {
            $this->limpiarTemporales($carpetaDestino);
            return [];
        }

        $pase1 = $this->consultarGemini(array_merge([['text' => $this->construirPrompt()]], $partesVista), $this->esquemaLogos());
        $pase2 = $this->consultarGemini(array_merge([['text' => $this->construirPromptOscuros()]], $partesVista), $this->esquemaLogos());

        if ($pase1 === null && $pase2 === null) {
            $this->limpiarTemporales($carpetaDestino);
            return [];
        }

        $logos1 = is_array($pase1['logos'] ?? null) ? $pase1['logos'] : [];
        $logos2 = is_array($pase2['logos'] ?? null) ? $pase2['logos'] : [];

        $cajas = $this->cajasValidas(array_merge($logos1, $logos2), $total);

        Log::info('LogosConIA: diagnóstico', [
            'paginas_enviadas' => array_keys($dimensiones),
            'cajas_pase1' => count($logos1),
            'cajas_pase2' => count($logos2),
            'cajas_validas' => count($cajas),
        ]);

        $nombres = [];
        $contador = [];
        $firmas = [];
        $repetidos = 0;

        foreach ($cajas as $item) {
            $pagina = $item['pagina'];
            if (!isset($dimensiones[$pagina])) {
                continue;
            }

            $x = min(1, max(0, $item['xmin']));
            $y = min(1, max(0, $item['ymin']));
            $ancho = min(1 - $x, $item['xmax'] - $item['xmin']);
            $alto = min(1 - $y, $item['ymax'] - $item['ymin']);

            if ($ancho < 0.01 || $alto < 0.01) {
                continue;
            }

            // Margen proporcional para no cortar letras ni bordes del logo
            $padX = $ancho * self::MARGEN_X;
            $padY = $alto * self::MARGEN_Y;
            $x = max(0, $x - $padX);
            $y = max(0, $y - $padY);
            $ancho = min(1 - $x, $ancho + ($padX * 2));
            $alto = min(1 - $y, $alto + ($padY * 2));

            $contador[$pagina] = ($contador[$pagina] ?? 0) + 1;
            $nombre = "logo-{$pagina}-{$contador[$pagina]}.png";
            $ruta = $carpetaDestino . DIRECTORY_SEPARATOR . $nombre;

            [$anchoVista, $altoVista] = $dimensiones[$pagina];
            if ($anchoVista === 0 || !$servicio->recortarRegion($rutaPdf, $pagina, $x, $y, $ancho, $alto, self::DPI_RECORTE, $ruta, $anchoVista, $altoVista, self::DPI_VISTA)) {
                continue;
            }

            $this->limpiarSiFondoClaro($ruta);

            // Descarta copias casi exactas de un recorte ya guardado
            $firma = $this->firma($ruta);
            $parecido = $firma !== null ? $this->esRepetido($firma, $firmas) : null;
            if ($parecido !== null) {
                @unlink($ruta);
                Log::info('LogosConIA: repetido descartado', ['nombre' => $nombre, 'parecido_a' => $parecido]);
                $repetidos++;
                continue;
            }
            if ($firma !== null) {
                $firmas[$nombre] = $firma;
            }

            $nombres[] = $nombre;
        }

        Log::info('LogosConIA: recortes', [
            'creados' => count($nombres),
            'repetidos_descartados' => $repetidos,
        ]);

        $resultado = $this->verificarRecortes($nombres, $carpetaDestino);

        Log::info('LogosConIA: resultado final', [
            'logos' => $resultado['aprobados'],
            'revisar' => array_keys($resultado['revisar']),
        ]);

        $this->limpiarTemporales($carpetaDestino);
        return $resultado['aprobados'];
    }

        /**
     * Páginas que muestran variantes del logo. Primero usa el texto (palabras clave).
     * Si el PDF no tiene texto seleccionable, o el texto no menciona logos, Gemini lee las páginas.
     * Si tampoco hay respuesta, se revisan todas.
     *
     * @return int[]
     */
    private function paginasCandidatas(PaginasDesdeManual $servicio, string $rutaPdf, int $total, string $carpetaDestino): array
    {
        $textos = $servicio->textoPaginas($rutaPdf, $total);
        Log::info('LogosConIA: texto por página', ['caracteres' => array_map('mb_strlen', $textos)]);

        $conTexto = array_filter($textos, fn ($t) => trim($t) !== '');
        if ($conTexto !== []) {
            $paginas = [];
            foreach ($textos as $p => $texto) {
                if (preg_match(self::PATRON_PISTA, $texto)) {
                    $paginas[] = $p;
                }
            }
            if ($paginas !== []) {
                $paginas = array_slice($paginas, 0, self::MAX_PAGINAS);
                Log::info('LogosConIA: barrido por palabras clave', ['paginas' => $paginas]);
                return $paginas;
            }
        }

        $leidas = $this->paginasPorLectura($servicio, $rutaPdf, $total, $carpetaDestino);
        if ($leidas !== []) {
            return $leidas;
        }

        Log::info('LogosConIA: no se identificaron páginas; se revisan todas.', ['total' => $total]);
        return range(1, $total);
    }

    /**
     * Gemini lee las páginas en miniatura (para PDFs sin texto seleccionable)
     * y devuelve las que muestran variantes del logo.
     *
     * @return int[]
     */
    private function paginasPorLectura(PaginasDesdeManual $servicio, string $rutaPdf, int $total, string $carpetaDestino): array
    {
        $partes = [['text' => $this->construirPromptLectura()]];
        for ($p = 1; $p <= $total; $p++) {
            $mini = $servicio->renderizar($rutaPdf, $p, self::DPI_LECTURA, $carpetaDestino . DIRECTORY_SEPARATOR . 'lectura-' . $p);
            if (!$mini) {
                continue;
            }
            $partes[] = ['text' => "Página {$p}:"];
            $partes[] = ['inline_data' => [
                'mime_type' => 'image/png',
                'data' => base64_encode((string) file_get_contents($mini)),
            ]];
        }
        if (count($partes) === 1) {
            return [];
        }

        $data = $this->consultarGemini($partes, $this->esquemaPaginas());

        $paginas = [];
        foreach (($data['paginas'] ?? []) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $p = (int) ($item['pagina'] ?? 0);
            if ($p >= 1 && $p <= $total) {
                $paginas[$p] = true;
            }
        }
        ksort($paginas);

        $lista = array_keys($paginas);
        Log::info('LogosConIA: páginas leídas por Gemini', ['paginas' => $lista]);

        return $lista;
    }

    private function construirPromptLectura(): string
    {
        return <<<PROMPT
        Eres un experto en identidad visual. Te envío páginas de un manual de marca como imágenes pequeñas, numeradas. Lee el contenido de cada página.

        TAREA
        Identifica las páginas que muestran versiones del logotipo o logoemblema de la marca. Incluye:
        - Páginas de versiones oficiales: principal, símbolo o isotipo, monocromática, en contorno, negativa o sobre fondos de color.
        - Tablas o catálogos de variantes.
        - Portadas donde el logo aparece como marca.
        - Páginas de usos correctos donde se muestran versiones válidas del logo.

        IGNORA páginas que solo tengan índice, paleta de colores, tipografías, fotografías, aplicaciones (uniformes, fachadas, redes sociales, papelería) o texto sin logos.

        Devuelve EXCLUSIVAMENTE este JSON, sin Markdown:
        {"paginas": [{"pagina": 3, "variantes": ["Logoemblema principal", "Isotipo"]}]}
        PROMPT;
    }

    /**
     * Gemini revisa cada recorte por separado. Los aprobados se devuelven; los rechazados
     * se renombran a revisar-*.png con su motivo en el log. Si la verificación de un recorte
     * no responde, ese recorte se considera aprobado.
     *
     * @return array{aprobados: string[], revisar: array<string, string>}
     */
    private function verificarRecortes(array $nombres, string $carpeta): array
    {
        $aprobados = [];
        $revisar = [];

        foreach ($nombres as $nombre) {
            $imagen = @file_get_contents($carpeta . DIRECTORY_SEPARATOR . $nombre);
            if ($imagen === false) {
                continue;
            }

            $prompt = <<<PROMPT
            Eres un experto en identidad visual. Te envío UN recorte tomado de un manual de marca. Debe ser un logo de la marca.

            Responde válido solo si el recorte cumple TODO esto:
            - Muestra un logo completo de la marca (logotipo o símbolo), sin partes cortadas.
            - No tiene líneas de guía, marcos, recuadros punteados, flechas ni letras "X".
            - No tiene leyendas o textos de descripción que no formen parte del logo, ni texto del manual.
            - No está borroso ni deformado de forma evidente.
            - No es un ejemplo de uso incorrecto (deformado, estirado, en un color no permitido o marcado como incorrecto) ni un logo de otra marca.

            Las versiones de color distinto (a color, negro, en contorno, sobre fondo oscuro o de color) también son válidas.

            Devuelve EXCLUSIVAMENTE este JSON, sin Markdown:
            {"valido": true, "motivo": "frase corta"}
            PROMPT;

            $esquema = [
                'type' => 'OBJECT',
                'properties' => [
                    'valido' => ['type' => 'BOOLEAN'],
                    'motivo' => ['type' => 'STRING'],
                ],
                'required' => ['valido', 'motivo'],
            ];

            $data = $this->consultarGemini([
                ['text' => $prompt],
                ['inline_data' => [
                    'mime_type' => 'image/png',
                    'data' => base64_encode($imagen),
                ]],
            ], $esquema);

            if ($data === null || !isset($data['valido'])) {
                Log::warning('LogosConIA: verificación no disponible para un recorte; se conserva.', ['nombre' => $nombre]);
                $aprobados[] = $nombre;
                continue;
            }

            $motivo = (string) ($data['motivo'] ?? '');
            Log::info('LogosConIA: verificación individual', [
                'nombre' => $nombre,
                'valido' => (bool) $data['valido'],
                'motivo' => $motivo,
            ]);

            if ($data['valido'] === true) {
                $aprobados[] = $nombre;
            } else {
                $renombrado = 'revisar-' . $nombre;
                @rename($carpeta . DIRECTORY_SEPARATOR . $nombre, $carpeta . DIRECTORY_SEPARATOR . $renombrado);
                $revisar[$renombrado] = $motivo;
            }
        }

        return ['aprobados' => $aprobados, 'revisar' => $revisar];
    }

    /**
     * Valida las cajas que devuelve Gemini y quita las que se superponen en la misma página.
     * Se queda con la más grande.
     *
     * @return array<int, array{pagina: int, xmin: float, ymin: float, xmax: float, ymax: float, area: float}>
     */
    private function cajasValidas(array $logos, int $total): array
    {
        $cajas = [];
        foreach ($logos as $logo) {
            if (!is_array($logo)) {
                continue;
            }
            $pagina = (int) ($logo['pagina'] ?? 0);
            $caja = $logo['box_2d'] ?? null;
            if ($pagina < 1 || $pagina > $total || !is_array($caja) || count($caja) !== 4) {
                continue;
            }

            [$ymin, $xmin, $ymax, $xmax] = array_map(
                fn ($v) => is_numeric($v) ? ((float) $v) / 1000 : null,
                $caja
            );
            if (in_array(null, [$ymin, $xmin, $ymax, $xmax], true) || $xmax <= $xmin || $ymax <= $ymin) {
                continue;
            }

            $cajas[] = [
                'pagina' => $pagina,
                'xmin' => $xmin,
                'ymin' => $ymin,
                'xmax' => $xmax,
                'ymax' => $ymax,
                'area' => ($xmax - $xmin) * ($ymax - $ymin),
            ];
        }

        usort($cajas, fn ($a, $b) => $b['area'] <=> $a['area']);

        $sinSuperposicion = [];
        foreach ($cajas as $caja) {
            $repetida = false;
            foreach ($sinSuperposicion as $otra) {
                if ($otra['pagina'] === $caja['pagina'] && $this->iou($caja, $otra) > 0.5) {
                    $repetida = true;
                    break;
                }
            }
            if (!$repetida) {
                $sinSuperposicion[] = $caja;
            }
        }

        return array_slice($sinSuperposicion, 0, self::MAX_LOGOS);
    }

    /** Proporción de área compartida entre dos cajas (0 a 1). */
    private function iou(array $a, array $b): float
    {
        $ix = max(0, min($a['xmax'], $b['xmax']) - max($a['xmin'], $b['xmin']));
        $iy = max(0, min($a['ymax'], $b['ymax']) - max($a['ymin'], $b['ymin']));
        $interseccion = $ix * $iy;
        $union = $a['area'] + $b['area'] - $interseccion;

        return $union > 0 ? $interseccion / $union : 0;
    }

    /**
     * Si las cuatro esquinas del recorte son casi blancas, limpia el fondo a blanco puro
     * y recorta los bordes. Si el fondo es oscuro o de color, no toca el recorte.
     */
    private function limpiarSiFondoClaro(string $ruta): void
    {
        $imagen = @imagecreatefrompng($ruta);
        if (!$imagen) {
            return;
        }
        if (!imageistruecolor($imagen)) {
            imagepalettetotruecolor($imagen);
        }

        $w = imagesx($imagen);
        $h = imagesy($imagen);
        $esquinas = [[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]];

        foreach ($esquinas as [$x, $y]) {
            if (!$this->esClaro(imagecolorat($imagen, $x, $y))) {
                imagedestroy($imagen);
                return;
            }
        }

        $blanco = imagecolorallocate($imagen, 255, 255, 255);
        for ($x = 0; $x < $w; $x++) {
            for ($y = 0; $y < $h; $y++) {
                if ($this->esClaro(imagecolorat($imagen, $x, $y))) {
                    imagesetpixel($imagen, $x, $y, $blanco);
                }
            }
        }

        imagepng($imagen, $ruta);
        imagedestroy($imagen);

        (new IdentidadVisualController())->recortarBlancos($ruta, 'png');
    }

    private function esClaro(int $color): bool
    {
        return (($color >> 16) & 0xFF) >= 235
            && (($color >> 8) & 0xFF) >= 235
            && ($color & 0xFF) >= 235;
    }

    /**
     * Huella de un recorte: gris de 16x16 para la forma y color promedio para el fondo y la tinta.
     * Así dos versiones con la misma forma pero distinto color (negro, azul, turquesa) no se confunden.
     */
    private function firma(string $ruta): ?array
    {
        $imagen = @imagecreatefrompng($ruta);
        if (!$imagen) {
            return null;
        }

        $pequena = imagecreatetruecolor(16, 16);
        imagecopyresampled($pequena, $imagen, 0, 0, 0, 0, 16, 16, imagesx($imagen), imagesy($imagen));
        imagedestroy($imagen);

        $gris = [];
        $rojo = 0;
        $verde = 0;
        $azul = 0;
        for ($y = 0; $y < 16; $y++) {
            for ($x = 0; $x < 16; $x++) {
                $color = imagecolorat($pequena, $x, $y);
                $r = ($color >> 16) & 0xFF;
                $g = ($color >> 8) & 0xFF;
                $b = $color & 0xFF;
                $gris[] = ($r * 299 + $g * 587 + $b * 114) / 1000;
                $rojo += $r;
                $verde += $g;
                $azul += $b;
            }
        }
        imagedestroy($pequena);

        return [
            'gris' => $gris,
            'color' => [$rojo / 256, $verde / 256, $azul / 256],
        ];
    }

    /** Devuelve el nombre del recorte guardado que se parece a este, o null si no hay ninguno. */
    private function esRepetido(array $firma, array $existentes): ?string
    {
        foreach ($existentes as $nombreOtro => $otra) {
            $diferencia = 0;
            foreach ($firma['gris'] as $i => $valor) {
                $diferencia += abs($valor - $otra['gris'][$i]);
            }
            $forma = $diferencia / count($firma['gris']);

            $colorDiferente = abs($firma['color'][0] - $otra['color'][0])
                + abs($firma['color'][1] - $otra['color'][1])
                + abs($firma['color'][2] - $otra['color'][2]);

            if ($forma < self::UMBRAL_REPETIDO && $colorDiferente < 30) {
                return $nombreOtro;
            }
        }

        return null;
    }

    private function limpiarTemporales(string $carpeta): void
    {
        foreach (glob($carpeta . DIRECTORY_SEPARATOR . '{vista,alta,lectura}-*.png', GLOB_BRACE) ?: [] as $tmp) {
            @unlink($tmp);
        }
    }

    private function construirPrompt(): string
    {
        return <<<PROMPT
        Eres un experto en identidad visual. Te envío páginas de un manual de marca como imágenes, numeradas. Las páginas mencionan el logotipo o logoemblema de la marca.

        TAREA
        Encuentra TODAS las versiones del logo de la marca que aparezcan en las páginas enviadas, incluidas las de tablas, catálogos de variantes y muestras de color. Cada versión distinta cuenta como un logo, aunque se parezca a otra (por ejemplo, horizontal y apilada, en color y en negro, o en contorno).

        REGLAS
        - NO incluyas ejemplos de uso incorrecto: logos deformados, estirados, en colores no permitidos, con elementos movidos, tachados o marcados con X, ni los que estén junto a un título como "No ..." o "Incorrecto".
        - NO incluyas logos de otras marcas, diseñadores, proveedores o patrocinadores.
        - IGNORA diagramas de área de restricción (líneas punteadas, flechas), retículas de construcción, fotografías, uniformes, fachadas y texturas. Un logo dentro de una foto solo cuenta si es la única versión visible de la página.
        - El recuadro debe rodear SOLO el logo. Excluye leyendas, notas y nombres de variante debajo o al lado. Si debajo del símbolo hay una leyenda que no es parte del logotipo, la caja termina justo antes de esa leyenda.
        - Si una misma versión aparece en varias páginas, devuelve solo la más grande y limpia.
        - Las coordenadas van de 0 a 1000, relativas a la imagen de cada página: box_2d = [ymin, xmin, ymax, xmax].
        - Devuelve hasta 30 logos.

        Devuelve EXCLUSIVAMENTE este JSON, sin Markdown:
        {"logos": [{"pagina": 2, "box_2d": [120, 80, 260, 420]}]}
        PROMPT;
    }

    private function construirPromptOscuros(): string
    {
        return <<<PROMPT
        Eres un experto en identidad visual. Te envío páginas de un manual de marca como imágenes, numeradas.

        TAREA
        Encuentra SOLO las versiones del logo de la marca que estén sobre fondos oscuros, de color o sólidos: negativos, calados en blanco, o sobre azul, negro, rosa, turquesa u otros colores.
        IGNORA los logos sobre fondo blanco o claro.

        REGLAS
        - NO incluyas ejemplos de uso incorrecto ni logos de otras marcas.
        - El recuadro debe rodear SOLO el logo. Excluye leyendas, notas y guías, aunque el recuadro quede más pequeño.
        - IGNORA fotografías, aplicaciones sobre objetos, diagramas con líneas punteadas, flechas o letras "X".
        - Las coordenadas van de 0 a 1000, relativas a la imagen de cada página: box_2d = [ymin, xmin, ymax, xmax].
        - Devuelve hasta 30 logos. Si no hay ninguno, devuelve una lista vacía.

        Devuelve EXCLUSIVAMENTE este JSON, sin Markdown:
        {"logos": [{"pagina": 6, "box_2d": [120, 80, 260, 420]}]}
        PROMPT;
    }

    /**
     * Envía las partes a Gemini con un esquema fijo, así la respuesta siempre es JSON válido.
     */
    private function consultarGemini(array $partes, array $esquema): ?array
    {
        for ($intento = 1; $intento <= 2; $intento++) {
            try {
                $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . self::MODELO
                    . ':generateContent?key=' . config('services.gemini.key', env('GEMINI_API_KEY'));

                $respuesta = Http::timeout(300)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => $partes]],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                        'responseSchema' => $esquema,
                    ],
                ]);

                if (!$respuesta->successful()) {
                    Log::error('LogosConIA: error HTTP de Gemini', [
                        'status' => $respuesta->status(),
                        'body' => mb_substr($respuesta->body(), 0, 500),
                        'intento' => $intento,
                    ]);
                    continue;
                }

                $contenido = (string) $respuesta->json('candidates.0.content.parts.0.text');
                $data = json_decode($contenido, true);

                if (is_array($data)) {
                    return $data;
                }

                Log::warning('LogosConIA: JSON inválido de Gemini', [
                    'intento' => $intento,
                    'contenido' => mb_substr($contenido, 0, 500),
                ]);
            } catch (\Throwable $e) {
                Log::error('LogosConIA: excepción al consultar Gemini', ['error' => $e->getMessage()]);
            }
        }

        return null;
    }

    private function esquemaLogos(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'logos' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'pagina' => ['type' => 'INTEGER'],
                            'box_2d' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'INTEGER'],
                            ],
                        ],
                        'required' => ['pagina', 'box_2d'],
                    ],
                ],
            ],
            'required' => ['logos'],
        ];
    }
    
    private function esquemaPaginas(): array
    {
        return [
            'type' => 'OBJECT',
            'properties' => [
                'paginas' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'pagina' => ['type' => 'INTEGER'],
                            'variantes' => [
                                'type' => 'ARRAY',
                                'items' => ['type' => 'STRING'],
                            ],
                        ],
                        'required' => ['pagina'],
                    ],
                ],
            ],
            'required' => ['paginas'],
        ];
    }
}