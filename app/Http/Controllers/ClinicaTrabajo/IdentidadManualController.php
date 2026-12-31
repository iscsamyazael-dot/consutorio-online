<?php

namespace App\Http\Controllers\ClinicaTrabajo;

use App\Http\Controllers\Controller;
use App\Models\ClinicaTrabajo\IdentidadVisual;
use App\Services\ClinicaTrabajo\IAServiceIdentidadVisual;
use App\Services\ClinicaTrabajo\QuitarFondoLogo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IdentidadManualController extends Controller
{
    /** Lista los manuales subidos, del más reciente al más antiguo. */
    public function index()
    {
        return response()->json([
            'success' => true,
            'data' => DB::table('identidad_manuales')->orderByDesc('id')->get(),
        ]);
    }

    public function show($id)
    {
        $detalle = $this->detalle((int) $id);
        if (!$detalle) {
            return $this->noEncontrado();
        }

        return response()->json(['success' => true] + $detalle);
    }

    /**
     * Sube el PDF, lo analiza con la IA y guarda las propuestas.
     * Si el manual no trae colores verificables, el registro se guarda igual con el motivo.
     */
    public function store(Request $request, IAServiceIdentidadVisual $ia)
    {
        $request->validate(['manual' => 'required|file|mimes:pdf|max:10240']);

        $archivo = $request->file('manual');
        $carpeta = $this->carpeta();
        $nombre = 'manual_' . now()->format('YmdHis') . '.pdf';
        $archivo->move($carpeta, $nombre);
        $ruta = $carpeta . DIRECTORY_SEPARATOR . $nombre;

        $resultado = $ia->analizarManual($ruta);

        $logos = (new \App\Services\ClinicaTrabajo\LogosConIA())->detectar($ruta, $this->carpetaLogos($ruta));

        $manualId = DB::table('identidad_manuales')->insertGetId([
            'nombre_original' => mb_substr($archivo->getClientOriginalName(), 0, 190),
            'ruta' => $ruta,
            'estado' => empty($resultado['propuestas']) ? 'sin_propuestas' : 'analizado',
            'mensaje' => $resultado['error'],
            'advertencias' => json_encode($resultado['advertencias'], JSON_UNESCAPED_UNICODE),
            'logos_candidatos' => json_encode($logos, JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);

        foreach ($resultado['propuestas'] as $propuesta) {
            DB::table('identidad_propuestas')->insert([
                'manual_id' => $manualId,
                'propuesta' => json_encode($propuesta, JSON_UNESCAPED_UNICODE),
                'estado' => 'pendiente',
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'success' => $resultado['error'] === null,
            'message' => $resultado['error'] ?? 'Propuestas generadas. Revísalas antes de aplicar.',
        ] + $this->detalle($manualId), $resultado['error'] === null ? 201 : 422);
    }

    /** Datos para revisar las propuestas, con la identidad activa para comparar. */
    public function edit($id)
    {
        $detalle = $this->detalle((int) $id);
        if (!$detalle) {
            return $this->noEncontrado();
        }

        return response()->json(['success' => true, 'identidad_activa' => IdentidadVisual::actual()->colores()] + $detalle);
    }

    /** Aplica una propuesta elegida: crea una versión activa de identidad y descarta las demás del manual. */
    public function update(Request $request, $id)
    {
        $manual = DB::table('identidad_manuales')->where('id', $id)->first();
        if (!$manual) {
            return $this->noEncontrado();
        }

        // Recorte que el usuario marcó sobre una página del manual
        if ($request->filled('pagina')) {
            $datos = $request->validate([
                'pagina' => 'required|integer|min:1',
                'x' => 'required|numeric|min:0|max:1',
                'y' => 'required|numeric|min:0|max:1',
                'ancho' => 'required|numeric|gt:0|max:1',
                'alto' => 'required|numeric|gt:0|max:1',
            ]);

            $servicio = new \App\Services\ClinicaTrabajo\PaginasDesdeManual();
            $carpeta = $this->carpetaLogos($manual->ruta);
            $alta = $servicio->renderizar($manual->ruta, $datos['pagina'], 300, $carpeta . DIRECTORY_SEPARATOR . 'alta-' . $datos['pagina']);
            if (!$alta) {
                return response()->json(['success' => false, 'message' => 'No se pudo leer esa página del manual.'], 422);
            }

            $imagen = @imagecreatefrompng($alta);
            if (!$imagen) {
                return response()->json(['success' => false, 'message' => 'No se pudo abrir la página del manual.'], 422);
            }
            $ancho = imagesx($imagen);
            $alto = imagesy($imagen);
            $recorte = imagecrop($imagen, [
                'x' => (int) round($datos['x'] * $ancho),
                'y' => (int) round($datos['y'] * $alto),
                'width' => max(1, (int) round($datos['ancho'] * $ancho)),
                'height' => max(1, (int) round($datos['alto'] * $alto)),
            ]);
            if (!$recorte) {
                return response()->json(['success' => false, 'message' => 'El área seleccionada no es válida.'], 422);
            }

            $carpetaIdentidad = storage_path('app' . DIRECTORY_SEPARATOR . 'identidad');
            if (!is_dir($carpetaIdentidad)) {
                mkdir($carpetaIdentidad, 0755, true);
            }
            $destino = $carpetaIdentidad . DIRECTORY_SEPARATOR . 'logo_' . now()->format('YmdHis') . '.png';
            imagepng($recorte, $destino);
            imagedestroy($recorte);
            imagedestroy($imagen);
            @unlink($alta);

            (new IdentidadVisualController)->generarIcono($destino);
            IdentidadVisual::actual()->update(['logo_ruta' => $destino]);

            return response()->json(['success' => true, 'message' => 'Logo aplicado.', 'colores' => IdentidadVisual::actual()->colores()]);
        }

        // Logo elegido desde las imágenes del manual: para la aplicación, para reportes o para ambos
        if ($request->filled('logo_candidato') || $request->filled('logo_reporte_candidato')) {
            $datos = $request->validate([
                'logo_candidato' => 'nullable|string',
                'logo_reporte_candidato' => 'nullable|string',
            ]);
            $candidatos = json_decode($manual->logos_candidatos ?? '[]', true);
            $actualizar = [];

            if (!empty($datos['logo_candidato'])) {
                $ruta = $this->copiarCandidato($manual, $datos['logo_candidato'], $candidatos, 'logo_');
                if (!$ruta) {
                    return response()->json(['success' => false, 'message' => 'La imagen ya no está disponible.'], 422);
                }
                (new IdentidadVisualController)->generarIcono($ruta);
                $actualizar['logo_ruta'] = $ruta;
            }

            if (!empty($datos['logo_reporte_candidato'])) {
                $ruta = $this->copiarCandidato($manual, $datos['logo_reporte_candidato'], $candidatos, 'logo_reporte_');
                if (!$ruta) {
                    return response()->json(['success' => false, 'message' => 'La imagen ya no está disponible.'], 422);
                }
                $actualizar['logo_reporte_ruta'] = $ruta;
            }

            IdentidadVisual::actualOCrear()->update($actualizar);

            return response()->json(['success' => true, 'message' => 'Logo aplicado.', 'colores' => IdentidadVisual::actual()->colores()]);
        }


        $datos = $request->validate(['propuesta_id' => 'required|integer']);

        $registro = DB::table('identidad_propuestas')
            ->where('id', $datos['propuesta_id'])
            ->where('manual_id', $manual->id)
            ->where('estado', 'pendiente')
            ->first();
        if (!$registro) {
            return response()->json(['success' => false, 'message' => 'La propuesta ya no está disponible.'], 404);
        }

        $p = json_decode($registro->propuesta, true);

        DB::transaction(function () use ($manual, $registro, $p) {
            $anterior = IdentidadVisual::actual();
            IdentidadVisual::where('activo', 1)->update(['activo' => 0]);

            IdentidadVisual::create([
                'color_primario' => $p['colores']['primario'],
                'color_secundario' => $p['colores']['secundario'] ?? $anterior->color_secundario,
                'color_texto' => $p['colores']['texto'] ?? $anterior->color_texto,
                'color_acento' => $p['colores']['acento'] ?? null,
                'fuente' => $p['fuente'],
                'logo_ruta' => $anterior->logo_ruta,
                'logo_reporte_ruta' => $anterior->logo_reporte_ruta,
                'manual_ruta' => $manual->ruta,
                'origen' => 'ia_manual',
                'activo' => 1,
            ]);

            DB::table('identidad_propuestas')
                ->where('manual_id', $manual->id)
                ->where('estado', 'pendiente')
                ->update(['estado' => 'descartada']);
            DB::table('identidad_propuestas')->where('id', $registro->id)->update(['estado' => 'aplicada']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Propuesta aplicada.',
            'activa' => IdentidadVisual::actual(),
            'colores' => IdentidadVisual::actual()->colores(),
        ]);
    }

    /** Elimina el manual y sus propuestas. El archivo PDF solo se borra si ninguna versión lo usa. */
    public function destroy($id)
    {
        $manual = DB::table('identidad_manuales')->where('id', $id)->first();
        if (!$manual) {
            return $this->noEncontrado();
        }

        DB::table('identidad_propuestas')->where('manual_id', $manual->id)->delete();
        DB::table('identidad_manuales')->where('id', $manual->id)->delete();

        $enUso = IdentidadVisual::where('manual_ruta', $manual->ruta)->exists();
        if (!$enUso && is_file($manual->ruta)) {
            @unlink($manual->ruta);
        }

        $carpetaLogos = $this->carpetaLogos($manual->ruta);
        if (!$enUso && is_dir($carpetaLogos)) {
            foreach (glob($carpetaLogos . DIRECTORY_SEPARATOR . '*') ?: [] as $archivo) {
                @unlink($archivo);
            }
            @rmdir($carpetaLogos);
        }

        return response()->json(['success' => true, 'message' => 'Manual eliminado.']);
    }

    /** Manual con sus propuestas. */
    private function detalle(int $id): ?array
    {
        $manual = DB::table('identidad_manuales')->where('id', $id)->first();
        if (!$manual) {
            return null;
        }

        $manual->advertencias = json_decode($manual->advertencias ?? '[]', true);
        $manual->logos_candidatos = json_decode($manual->logos_candidatos ?? '[]', true);

        $propuestas = DB::table('identidad_propuestas')
            ->where('manual_id', $id)
            ->orderBy('id')
            ->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'estado' => $p->estado,
                'propuesta' => json_decode($p->propuesta, true),
            ])
            ->values();

        return ['manual' => $manual, 'propuestas' => $propuestas];
    }

    private function carpeta(): string
    {
        $carpeta = storage_path('app' . DIRECTORY_SEPARATOR . 'identidad');
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }
        return $carpeta;
    }

    private function noEncontrado()
    {
        return response()->json(['success' => false, 'message' => 'No encontrado.'], 404);
    }

    /** Carpeta donde están las imágenes candidatas de un manual. */
    private function carpetaLogos(string $rutaPdf): string
    {
        return pathinfo($rutaPdf, PATHINFO_DIRNAME) . DIRECTORY_SEPARATOR . pathinfo($rutaPdf, PATHINFO_FILENAME);
    }

    
    /** Copia una imagen del manual a identidad/ con el prefijo indicado. Devuelve la ruta nueva o null. */
    private function copiarCandidato(object $manual, string $nombre, array $candidatos, string $prefijo): ?string
    {
        if (!in_array($nombre, $candidatos, true)) {
            return null;
        }

        $origen = $this->carpetaLogos($manual->ruta) . DIRECTORY_SEPARATOR . $nombre;
        if (!is_file($origen)) {
            return null;
        }

        $carpetaIdentidad = storage_path('app' . DIRECTORY_SEPARATOR . 'identidad');
        if (!is_dir($carpetaIdentidad)) {
            mkdir($carpetaIdentidad, 0755, true);
        }

        $destino = $carpetaIdentidad . DIRECTORY_SEPARATOR . $prefijo . now()->format('YmdHis') . '.' . pathinfo($origen, PATHINFO_EXTENSION);
        copy($origen, $destino);

        $destino = QuitarFondoLogo::aPng($destino, $prefijo === 'logo_') ?? $destino;

        // El icono circular del sidebar se genera a partir del logo del sistema
        if ($prefijo === 'logo_') {
            (new IdentidadVisualController())->generarIcono($destino);
        }

        return $destino;
    }
}