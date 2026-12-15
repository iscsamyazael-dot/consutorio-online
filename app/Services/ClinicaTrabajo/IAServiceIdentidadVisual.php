<?php

namespace App\Services\ClinicaTrabajo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser as PdfParser;

class IAServiceIdentidadVisual
{
    private const MODELO = 'gemini-3.5-flash-lite';
    private const MAX_CARACTERES = 20000;
    private const MAX_PROPUESTAS = 3;
    private const MINIMO_TEXTO = 40;

    /** Solo fuentes que DomPDF puede renderizar sin instalar nada. */
    public const FUENTES_PERMITIDAS = ['DejaVu Sans', 'Helvetica', 'Times', 'Courier'];

    /**
     * Lee el manual completo con Gemini y devuelve hasta tres propuestas.
     * No aplica nada: el médico elige.
     *
     * @return array{propuestas: array, advertencias: array, error: ?string}
     */
    public function analizarManual(string $rutaPdf): array
    {
        set_time_limit(300);

        $texto = $this->extraerTexto($rutaPdf);
        $verificados = $this->hexEnTexto($texto);
        $cmyk = $this->cmykEnTexto($texto);

        $partes = [
            ['text' => $this->construirPrompt(mb_substr($texto, 0, self::MAX_CARACTERES), $cmyk)],
            ['inline_data' => [
                'mime_type' => 'application/pdf',
                'data' => base64_encode((string) file_get_contents($rutaPdf)),
            ]],
        ];

        $data = $this->consultarGemini($partes);
        if ($data === null) {
            return $this->error('No se pudo analizar el manual. Intenta de nuevo o usa la paleta.');
        }

        $advertencias = [];
        $propuestas = [];

        foreach (array_slice($data['propuestas'] ?? [], 0, self::MAX_PROPUESTAS) as $bruta) {
            if (!is_array($bruta)) {
                continue;
            }
            $valida = $this->validarPropuesta($bruta, $verificados, $cmyk, $advertencias);
            if ($valida !== null) {
                $propuestas[] = $valida;
            }
        }

        if ($propuestas === []) {
            return $this->error('El manual no trae colores que se puedan proponer. Usa la paleta o captura los colores a mano.', $advertencias);
        }

        return ['propuestas' => $propuestas, 'advertencias' => $advertencias, 'error' => null];
    }

    private function extraerTexto(string $rutaPdf): string
    {
        try {
            return trim((new PdfParser())->parseFile($rutaPdf)->getText());
        } catch (\Throwable $e) {
            Log::warning('IdentidadVisual: no se pudo leer el texto del PDF', ['error' => $e->getMessage()]);
            return '';
        }
    }

    /** HEX y RGB escritos en el texto del manual. Son valores verificados. */
    private function hexEnTexto(string $texto): array
    {
        preg_match_all('/#[0-9A-Fa-f]{6}\b/', $texto, $hex);
        $colores = array_map('strtoupper', $hex[0]);

        preg_match_all('/R\s*:?\s*(\d{1,3})\s*G\s*:?\s*(\d{1,3})\s*B\s*:?\s*(\d{1,3})/i', $texto, $rgb, PREG_SET_ORDER);
        foreach ($rgb as $c) {
            if ($c[1] <= 255 && $c[2] <= 255 && $c[3] <= 255) {
                $colores[] = sprintf('#%02X%02X%02X', $c[1], $c[2], $c[3]);
            }
        }

        return array_values(array_unique($colores));
    }

    /**
     * CMYK escrito en el texto, convertido a HEX con perfil ICC.
     * Si Imagick no está disponible, devuelve [] y Gemini estima esos colores desde el PDF.
     */
    private function cmykEnTexto(string $texto): array
    {
        if (!extension_loaded('imagick')) {
            return [];
        }

        $numero = '(\d{1,3}(?:[.,]\d+)?)';
        preg_match_all(
            "/C\s*:?\s*{$numero}\s*%?\s*M\s*:?\s*{$numero}\s*%?\s*Y\s*:?\s*{$numero}\s*%?\s*K\s*:?\s*{$numero}\s*%?/i",
            $texto,
            $coincidencias,
            PREG_SET_ORDER
        );

        $conversor = new ConversorColor();
        $hex = [];
        foreach ($coincidencias as $c) {
            $valores = array_map(fn ($v) => (float) str_replace(',', '.', $v), [$c[1], $c[2], $c[3], $c[4]]);
            if (max($valores) > 100) {
                continue;
            }
            $convertido = $conversor->cmykAHex(...$valores);
            if ($convertido !== null) {
                $hex[] = $convertido;
            }
        }

        return array_values(array_unique($hex));
    }

    /**
     * Valida una propuesta. Cada color queda marcado con su origen:
     * - verificado: HEX o RGB escrito en el texto del manual.
     * - cmyk: convertido desde CMYK con perfil ICC (aproximado).
     * - pdf: estimado por Gemini al leer el PDF (aproximado).
     */
    private function validarPropuesta(array $p, array $verificados, array $cmyk, array &$advertencias): ?array
    {
        $colores = [];
        $origenes = [];
        $aproximado = false;

        foreach (['primario', 'secundario', 'texto', 'acento'] as $clave) {
            $hex = strtoupper(trim((string) ($p['colores'][$clave] ?? '')));
            if ($hex === '') {
                continue;
            }
            if (!preg_match('/^#[0-9A-F]{6}$/', $hex)) {
                $advertencias[] = "Color {$clave} descartado: formato inválido ({$hex}).";
                continue;
            }

            if (in_array($hex, $verificados, true)) {
                $colores[$clave] = $hex;
                $origenes[$clave] = 'verificado';
            } elseif (in_array($hex, $cmyk, true)) {
                $colores[$clave] = $hex;
                $origenes[$clave] = 'cmyk';
                $aproximado = true;
                $advertencias[] = "Color {$clave} ({$hex}) convertido desde CMYK con perfil ICC. Es aproximado: el manual no lo escribe en HEX o RGB.";
            } else {
                $colores[$clave] = $hex;
                $origenes[$clave] = 'pdf';
                $aproximado = true;
                $advertencias[] = "Color {$clave} ({$hex}) estimado por la IA al leer el manual. Confírmalo antes de aplicar.";
            }
        }

        if (!isset($colores['primario'])) {
            return null;
        }

        $fuente = $p['fuente'] ?? 'DejaVu Sans';
        if (!in_array($fuente, self::FUENTES_PERMITIDAS, true)) {
            $advertencias[] = "Fuente \"{$fuente}\" no disponible en el reporte; se usa DejaVu Sans.";
            $fuente = 'DejaVu Sans';
        }

        return [
            'nombre' => mb_substr(trim((string) ($p['nombre'] ?? 'Propuesta')), 0, 60),
            'colores' => $colores,
            'origenes' => $origenes,
            'fuente' => $fuente,
            'descripcion' => mb_substr(trim((string) ($p['descripcion'] ?? '')), 0, 300),
            'aproximado' => $aproximado,
        ];
    }

    private function construirPrompt(string $texto, array $cmyk): string
    {
        $fuentes = implode(', ', self::FUENTES_PERMITIDAS);
        $listaCmyk = $cmyk === [] ? 'ninguno' : implode(', ', $cmyk);

        return <<<PROMPT
Eres un asistente que extrae la identidad visual de un manual institucional para usarla en reportes clínicos e interfaces.

El PDF completo del manual va adjunto. Léelo entero: texto, páginas, tablas, colores dibujados y logos.

REGLAS
- Propón hasta 3 opciones. Cada una con colores, fuente y una descripción breve.
- Si un color aparece escrito en HEX o RGB, usa ese valor exacto.
- Colores ya convertidos desde CMYK con perfil ICC (valores exactos; úsalos cuando correspondan): {$listaCmyk}
- Si un color solo aparece como CMYK o como dibujo, estima el HEX más cercano desde el PDF. Eso es válido, el sistema lo marcará para confirmación.
- No inventes colores que no estén en el manual.
- Si un color solo aparece como Pantone, no lo conviertas: omítelo y dilo en la descripción.
- La fuente debe ser una de estas: {$fuentes}. Si el manual usa otra, elige la más parecida de la lista y dilo en la descripción.
- "primario" es el color de títulos y encabezados. "secundario" es el de tablas o fondos suaves. "texto" es el del cuerpo. "acento" es opcional.

TEXTO EXTRAÍDO DEL PDF (como referencia; el PDF adjunto es la fuente completa):
{$texto}

Devuelve EXCLUSIVAMENTE este JSON, sin Markdown:
{"propuestas": [{"nombre": "...", "colores": {"primario": "#RRGGBB", "secundario": "#RRGGBB", "texto": "#RRGGBB", "acento": "#RRGGBB"}, "fuente": "...", "descripcion": "..."}]}
PROMPT;
    }

    /**
     * Envía las partes a Gemini y decodifica el JSON de la respuesta.
     * Reintenta una vez si el JSON no se puede leer.
     */
    private function consultarGemini(array $partes): ?array
    {
        for ($intento = 1; $intento <= 2; $intento++) {
            try {
                $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . self::MODELO
                    . ':generateContent?key=' . env('GEMINI_API_KEY');

                $respuesta = Http::timeout(300)->post($url, [
                    'contents' => [['role' => 'user', 'parts' => $partes]],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

                if (!$respuesta->successful()) {
                    Log::error('IdentidadVisual: error HTTP de Gemini', ['status' => $respuesta->status(), 'intento' => $intento]);
                    continue;
                }

                $contenido = (string) $respuesta->json('candidates.0.content.parts.0.text');
                $data = json_decode($contenido, true);

                // Si Gemini envolvió el JSON en texto, toma solo el bloque entre llaves
                if (!is_array($data) && preg_match('/\{.*\}/s', $contenido, $m)) {
                    $data = json_decode($m[0], true);
                }

                if (is_array($data)) {
                    return $data;
                }

                Log::warning('IdentidadVisual: JSON inválido de Gemini', ['intento' => $intento]);
            } catch (\Throwable $e) {
                Log::error('IdentidadVisual: excepción al consultar Gemini', ['error' => $e->getMessage()]);
            }
        }

        return null;
    }

    private function error(string $mensaje, array $advertencias = []): array
    {
        return ['propuestas' => [], 'advertencias' => $advertencias, 'error' => $mensaje];
    }
}