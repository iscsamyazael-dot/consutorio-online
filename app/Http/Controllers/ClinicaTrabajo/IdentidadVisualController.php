<?php

namespace App\Http\Controllers\ClinicaTrabajo;

use App\Http\Controllers\Controller;
use App\Models\ClinicaTrabajo\IdentidadVisual;
use App\Services\ClinicaTrabajo\IAServiceIdentidadVisual;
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
        $datos['logo_ruta'] = $request->boolean('quitar_logo')
            ? null
            : ($this->guardarLogo($request) ?? $identidad->logo_ruta);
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

        return [
            'color_primario' => [...$base, $hex],
            'color_secundario' => [...$base, $hex],
            'color_texto' => [...$base, $hex],
            'color_acento' => ['nullable', $hex],
            'fuente' => [...$base, 'in:' . implode(',', IAServiceIdentidadVisual::FUENTES_PERMITIDAS)],
        ];
    }

    /** Desactiva las demás versiones y activa esta. */
    private function activar(IdentidadVisual $identidad): void
    {
        DB::transaction(function () use ($identidad) {
            IdentidadVisual::where('activo', 1)->where('id', '!=', $identidad->id)->update(['activo' => 0]);
            $identidad->update(['activo' => 1]);
        });
    }

    private function guardarLogo(Request $request): ?string
    {
        $request->validate(['logo' => 'nullable|image|mimes:png,jpg,jpeg|max:5120']);
        if (!$request->hasFile('logo')) {
            return null;
        }

        $carpeta = storage_path('app' . DIRECTORY_SEPARATOR . 'identidad');
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $archivo = $request->file('logo');
        $extension = strtolower($archivo->extension());
        $nombre = 'logo_' . now()->format('YmdHis') . '.' . $extension;
        $archivo->move($carpeta, $nombre);

        $ruta = $carpeta . DIRECTORY_SEPARATOR . $nombre;
        $this->recortarBlancos($ruta, $extension);
        $this->generarIcono($ruta);

        return $ruta;
    }

    /**
     * Quita los bordes blancos del logo y deja un margen pequeño.
     * Si GD no está disponible, el logo se guarda tal cual.
     */
    private function recortarBlancos(string $ruta, string $extension): void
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

    private function generarIcono(string $rutaLogo): void
    {
        if (!function_exists('imagecreatetruecolor')) return;
        $ext = strtolower(pathinfo($rutaLogo, PATHINFO_EXTENSION));
        $origen = $ext === 'png' ? @imagecreatefrompng($rutaLogo) : @imagecreatefromjpeg($rutaLogo);
        if (!$origen) return;
        $w = imagesx($origen);
        $h = imagesy($origen);
        $lado = (int) (min($w, $h) * 0.62);
        $x = (int) (($w - $lado) / 2);
        $y = (int) (($h - $lado) / 2);
        $tam = 256;
        $icono = imagecreatetruecolor($tam, $tam);
        imagesavealpha($icono, true);
        $transparente = imagecolorallocatealpha($icono, 0, 0, 0, 127);
        imagefill($icono, 0, 0, $transparente);
        imagealphablending($icono, false);
        imagecopyresampled($icono, $origen, 0, 0, $x, $y, $tam, $tam, $lado, $lado);
        $radio = $tam / 2;
        for ($i = 0; $i < $tam; $i++) {
            for ($j = 0; $j < $tam; $j++) {
                if (($i - $radio + 0.5) ** 2 + ($j - $radio + 0.5) ** 2 > $radio ** 2) {
                    imagesetpixel($icono, $i, $j, $transparente);
                }
            }
        }
        $destino = preg_replace('/\.[a-z]+$/i', '.png', str_replace('logo_', 'icono_', $rutaLogo));
        imagepng($icono, $destino);
        imagedestroy($origen);
        imagedestroy($icono);
    }

    private function noEncontrado()
    {
        return response()->json(['success' => false, 'message' => 'No encontrado.'], 404);
    }
}