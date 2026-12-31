<?php

namespace App\Http\Controllers\ClinicaTrabajo;

use App\Http\Controllers\Controller;
use App\Models\ClinicaTrabajo\IdentidadVisual;
use App\Services\ClinicaTrabajo\IAServiceIdentidadVisual;
use App\Services\ClinicaTrabajo\QuitarFondoLogo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IdentidadVisualController extends Controller
{
    /** Lista todas las versiones de identidad y marca la activa. */
    public function index()
    {
        return response()->json([
            'success' => true,
            'activa' => IdentidadVisual::actual(),
            'data' => IdentidadVisual::orderByDesc('id')->get(),
        ]);
    }

    public function show($id)
    {
        $identidad = IdentidadVisual::find($id);
        if (!$identidad) {
            return $this->noEncontrado();
        }

        return response()->json(['success' => true, 'data' => $identidad, 'colores' => $identidad->colores()]);
    }

    /** Crea una versión desde la paleta capturada a mano y la activa. */
    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas());
        $datos['logo_ruta'] = $this->guardarLogo($request) ?? IdentidadVisual::actual()->logo_ruta;
        $datos['logo_reporte_ruta'] = $this->guardarLogo($request, 'logo_reporte') ?? IdentidadVisual::actual()->logo_reporte_ruta;
        $datos['origen'] = 'paleta';

        $identidad = IdentidadVisual::create($datos + ['activo' => 0]);
        $this->activar($identidad);

        return response()->json(['success' => true, 'data' => $identidad->fresh()], 201);
    }

    /** Datos para el formulario de edición, con las fuentes que el reporte puede usar. */
    public function edit($id)
    {
        $identidad = IdentidadVisual::find($id);
        if (!$identidad) {
            return $this->noEncontrado();
        }

        return response()->json([
            'success' => true,
            'data' => $identidad,
            'colores' => $identidad->colores(),
            'fuentes_permitidas' => IAServiceIdentidadVisual::FUENTES_PERMITIDAS,
        ]);
    }

    /** Actualiza colores, fuente o logo. Con "activar" = true, también la activa. */
    public function update(Request $request, $id)
    {
        $identidad = IdentidadVisual::find($id);
        if (!$identidad) {
            return $this->noEncontrado();
        }

        $datos = $request->validate($this->reglas(true));
        if (array_key_exists('paleta_colores', $datos)) {
            $nueva = array_map('strtoupper', $datos['paleta_colores'] ?? []);

            if (!in_array(strtoupper($identidad->color_primario), $nueva, true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El color primario no se puede quitar de la lista.',
                ], 422);
            }

            $anterior = array_map('strtoupper', $identidad->paleta);
            $quitados = array_diff($anterior, $nueva);

            foreach (['color_interfaz_clave', 'color_encabezado_clave', 'color_pie_clave'] as $campo) {
                $valor = $identidad->{$campo};
                if (is_string($valor) && in_array(strtoupper($valor), $quitados, true)) {
                    $datos[$campo] = null;
                }
            }
        }
        $datos['logo_ruta'] = $request->boolean('quitar_logo')
            ? null
            : ($this->guardarLogo($request) ?? $identidad->logo_ruta);
        $datos['logo_reporte_ruta'] = $request->boolean('quitar_logo_reporte')
            ? null
            : ($this->guardarLogo($request, 'logo_reporte') ?? $identidad->logo_reporte_ruta);
        $identidad->update($datos);

        if ($request->boolean('activar')) {
            $this->activar($identidad);
        }

        return response()->json(['success' => true, 'data' => $identidad->fresh()]);
    }

    /** Elimina una versión. No se puede eliminar la activa. */
    public function destroy($id)
    {
        $identidad = IdentidadVisual::find($id);
        if (!$identidad) {
            return $this->noEncontrado();
        }
        if ($identidad->activo) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar la identidad activa. Activa otra versión primero.',
            ], 422);
        }

        $identidad->delete();

        return response()->json(['success' => true, 'message' => 'Versión eliminada.']);
    }

    private function reglas(bool $parcial = false): array
    {
        $base = $parcial ? ['sometimes'] : ['required'];
        $hex = 'regex:/^#[0-9A-Fa-f]{6}$/';
        $clave = 'in:' . implode(',', IdentidadVisual::CLAVES_COLOR);

        return [
            'color_primario' => [...$base, $hex],
            'color_secundario' => [...$base, $hex],
            'color_texto' => [...$base, $hex],
            'color_acento' => ['nullable', $hex],
            'paleta_colores' => ['sometimes', 'nullable', 'array', 'max:' . IdentidadVisual::MAX_COLORES_PALETA],
            'paleta_colores.*' => ['string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_interfaz_clave' => ['sometimes', 'nullable', 'string', 'max:20', $this->reglaColorUso()],
            'color_encabezado_clave' => ['sometimes', 'nullable', 'string', 'max:20', $this->reglaColorUso()],
            'color_pie_clave' => ['sometimes', 'nullable', 'string', 'max:20', $this->reglaColorUso()],
            'fuente' => [...$base, 'in:' . implode(',', IAServiceIdentidadVisual::FUENTES_PERMITIDAS)],
        ];
    }

    /** Acepta una clave base o un hex que esté en la paleta de la identidad activa. */
    private function reglaColorUso(): \Closure
    {
        return function (string $attribute, $value, \Closure $fail) {
            if ($value === null || $value === '') {
                return;
            }
            if (in_array($value, IdentidadVisual::CLAVES_COLOR, true)) {
                return;
            }
            $permitidos = array_map('strtoupper', IdentidadVisual::actual()->paleta);
            if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $value) || !in_array(strtoupper($value), $permitidos, true)) {
                $fail('El color elegido no está en la paleta de la identidad.');
            }
        };
    }

    /** Desactiva las demás versiones y activa esta. */
    private function activar(IdentidadVisual $identidad): void
    {
        DB::transaction(function () use ($identidad) {
            IdentidadVisual::where('activo', 1)->where('id', '!=', $identidad->id)->update(['activo' => 0]);
            $identidad->update(['activo' => 1]);
        });
    }

    /** Guarda el logo subido en $campo: 'logo' para el sistema y 'logo_reporte' para reportes. */
    private function guardarLogo(Request $request, string $campo = 'logo'): ?string
    {
        $request->validate([$campo => 'nullable|image|mimes:png,jpg,jpeg|max:5120']);
        if (!$request->hasFile($campo)) {
            return null;
        }

        $carpeta = storage_path('app' . DIRECTORY_SEPARATOR . 'identidad');
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $prefijo = $campo === 'logo' ? 'logo_' : 'logo_reporte_';
        $archivo = $request->file($campo);
        $extension = strtolower($archivo->extension());
        $nombre = $prefijo . now()->format('YmdHis') . '.' . $extension;
        $archivo->move($carpeta, $nombre);

        $ruta = $carpeta . DIRECTORY_SEPARATOR . $nombre;
        $ruta = QuitarFondoLogo::aPng($ruta, $campo === 'logo') ?? $ruta;

        // El icono redondo solo se genera para el logo del sistema
        if ($campo === 'logo') {
            $this->generarIcono($ruta);
        }

        return $ruta;
    }

      /**
     * Quita los bordes del logo y deja un margen pequeño.
     * Si el PNG tiene transparencia, la conserva y recorta por transparencia.
     * Si GD no está disponible, el logo se guarda tal cual.
     */
    public function recortarBlancos(string $ruta, string $extension): void
    {
        if (!function_exists('imagecropauto')) {
            return;
        }

        $imagen = $extension === 'png'
            ? @imagecreatefrompng($ruta)
            : @imagecreatefromjpeg($ruta);

        if (!$imagen) {
            return;
        }

        // PNG con transparencia: recorta por transparencia y la conserva
        if ($extension === 'png' && $this->tieneTransparencia($imagen)) {
            imagesavealpha($imagen, true);
            $recortada = imagecropauto($imagen, IMG_CROP_TRANSPARENT);
            imagedestroy($imagen);
            if ($recortada !== false) {
                imagesavealpha($recortada, true);
                imagepng($recortada, $ruta);
                imagedestroy($recortada);
            }
            return;
        }

        // Aplana la transparencia sobre blanco para que el recorte detecte los bordes
        $base = imagecreatetruecolor(imagesx($imagen), imagesy($imagen));
        imagefill($base, 0, 0, imagecolorallocate($base, 255, 255, 255));
        imagealphablending($base, true);
        imagecopy($base, $imagen, 0, 0, 0, 0, imagesx($imagen), imagesy($imagen));
        imagedestroy($imagen);
        $imagen = $base;

        // Recorta los bordes casi blancos, no solo los exactamente blancos
        $blanco = imagecolorallocate($imagen, 255, 255, 255);
        $recortada = imagecropauto($imagen, IMG_CROP_THRESHOLD, 0.1, $blanco);

        if ($recortada === false) {
            imagedestroy($imagen);
            return;
        }

        // Agrega un margen blanco de 12 px alrededor del logo recortado
        $margen = 12;
        $lienzo = imagecreatetruecolor(
            imagesx($recortada) + $margen * 2,
            imagesy($recortada) + $margen * 2
        );
        imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, 255, 255, 255));
        imagecopy($lienzo, $recortada, $margen, $margen, 0, 0, imagesx($recortada), imagesy($recortada));

        if ($extension === 'png') {
            imagepng($lienzo, $ruta);
        } else {
            imagejpeg($lienzo, $ruta, 95);
        }

        imagedestroy($imagen);
        imagedestroy($recortada);
        imagedestroy($lienzo);
    }

    private function tieneTransparencia($imagen): bool
    {
        $w = imagesx($imagen);
        $h = imagesy($imagen);
        foreach ([[0, 0], [$w - 1, 0], [0, $h - 1], [$w - 1, $h - 1]] as [$x, $y]) {
            if (((imagecolorat($imagen, $x, $y) >> 24) & 0x7F) > 0) {
                return true;
            }
        }
        return false;
    }

    public function generarIcono(string $rutaLogo): void
    {
        if (!function_exists('imagecreatetruecolor')) return;
        $ext = strtolower(pathinfo($rutaLogo, PATHINFO_EXTENSION));
        $origen = $ext === 'png' ? @imagecreatefrompng($rutaLogo) : @imagecreatefromjpeg($rutaLogo);
        if (!$origen) return;

        // Quita el espacio transparente sobrante para medir solo el logo
        imagesavealpha($origen, true);
        $contenido = imagecropauto($origen, IMG_CROP_TRANSPARENT);
        if ($contenido === false) {
            $contenido = $origen;
        }

        $tam = 256;
        $radio = $tam / 2;
        $icono = imagecreatetruecolor($tam, $tam);
        imagesavealpha($icono, true);
        $transparente = imagecolorallocatealpha($icono, 0, 0, 0, 127);
        imagefill($icono, 0, 0, $transparente);
        imagealphablending($icono, false);

        // Cada logo se escala para que sus esquinas toquen el círculo (con 4 % de margen).
        // Así un logo ancho llena el ancho, uno cuadrado llena el alto, y los pequeños crecen.
        $cw = imagesx($contenido);
        $ch = imagesy($contenido);
        $diagonal = sqrt($cw * $cw + $ch * $ch);
        $escala = ($radio * 2 * 0.96) / $diagonal;
        $nw = (int) round($cw * $escala);
        $nh = (int) round($ch * $escala);
        $dx = (int) (($tam - $nw) / 2);
        $dy = (int) (($tam - $nh) / 2);
        imagecopyresampled($icono, $contenido, $dx, $dy, 0, 0, $nw, $nh, $cw, $ch);

        // Máscara circular
        for ($i = 0; $i < $tam; $i++) {
            for ($j = 0; $j < $tam; $j++) {
                if (($i - $radio + 0.5) ** 2 + ($j - $radio + 0.5) ** 2 > $radio ** 2) {
                    imagesetpixel($icono, $i, $j, $transparente);
                }
            }
        }

        $destino = preg_replace('/\.[a-z]+$/i', '.png', str_replace('logo_', 'icono_', $rutaLogo));
        imagepng($icono, $destino);

        if ($contenido !== $origen) {
            imagedestroy($contenido);
        }
        imagedestroy($origen);
        imagedestroy($icono);
    }

    private function noEncontrado()
    {
        return response()->json(['success' => false, 'message' => 'No encontrado.'], 404);
    }
}