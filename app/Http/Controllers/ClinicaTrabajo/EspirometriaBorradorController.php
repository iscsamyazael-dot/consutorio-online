<?php

namespace App\Http\Controllers\ClinicaTrabajo;

use App\Http\Controllers\Controller;
use App\Models\ClinicaTrabajo\EspirometriaBorrador;
use App\Services\ClinicaTrabajo\ResolucionDuplicadosService;
use App\Models\ClinicaTrabajo\EmpresaCliente;
use App\Models\Medico;
use App\Models\ClinicaTrabajo\PacientesClinicaTrabajo;
use App\Services\ClinicaTrabajo\IAServiceEspirometria;
use App\Models\ClinicaTrabajo\ValoracionEspirometria;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EspirometriaBorradorController extends Controller
{
    public function index(Request $request)
    {
        $consulta = EspirometriaBorrador::query()->orderBy('id');

        if ($request->filled('lote_id')) {
            $consulta->where('lote_id', $request->lote_id);
        }
        if ($request->filled('estado')) {
            $consulta->where('estado', $request->estado);
        }
        if ($request->boolean('pendientes')) {
            $consulta->whereIn('estado', [
                EspirometriaBorrador::ESTADO_EN_REVISION,
                EspirometriaBorrador::ESTADO_ERROR,
            ]);
        }

        $borradores = $consulta->get();

        // Recalcula coincidencias de los pendientes: un paciente o empresa guardado antes en el lote debe aparecer como existente
        foreach ($borradores as $borrador) {
            if (in_array($borrador->estado, [EspirometriaBorrador::ESTADO_GUARDADO, EspirometriaBorrador::ESTADO_DESCARTADO], true)) {
                continue;
            }
            $nuevos = $this->evaluarDuplicados($borrador->datos_ia['datosGenerales'] ?? null);
            if ($nuevos !== null && $nuevos !== $borrador->duplicados) {
                $borrador->duplicados = $nuevos;
                $borrador->save();
            }
        }

        // Aptitud confirmada de las valoraciones ya guardadas (para el filtro de la lista)
        $valoracionIds = $borradores->pluck('valoracion_id')->filter()->unique()->values();
        $aptitudes = $valoracionIds->isEmpty()
            ? collect()
            : ValoracionEspirometria::whereIn('id', $valoracionIds)->pluck('aptitud', 'id');

        $borradores->each(function ($borrador) use ($aptitudes) {
            $borrador->aptitud_confirmada = $borrador->valoracion_id
                ? ($aptitudes[$borrador->valoracion_id] ?? null)
                : null;
            $borrador->folio_valoracion = $borrador->valoracion?->folio;
        });

        return response()->json(['success' => true, 'data' => $borradores]);
    }

    /** Lotes con borradores pendientes (en revisión o con error), para que el médico los retome. */
    public function lotesPendientes(Request $request)
    {
        $lotes = EspirometriaBorrador::query()
            ->whereIn('estado', ['en_revision', 'error'])
            ->selectRaw("
                lote_id,
                SUM(estado = 'en_revision') AS en_revision,
                SUM(estado = 'error') AS errores,
                MIN(created_at) AS creado_en,
                MAX(updated_at) AS actualizado_en
            ")
            ->groupBy('lote_id')
            ->orderByDesc('creado_en')
            ->get();

        return response()->json(['success' => true, 'data' => $lotes]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'lote_id' => 'required|string|max:36',
            'archivo_nombre' => 'required|string|max:255',
            'datos_ia' => 'nullable|array',
            'error_mensaje' => 'nullable|string|max:500',
        ]);

        $borrador = EspirometriaBorrador::create([
            'lote_id' => $datos['lote_id'],
            'archivo_nombre' => $datos['archivo_nombre'],
            'estado' => !empty($datos['error_mensaje'])
                ? EspirometriaBorrador::ESTADO_ERROR
                : EspirometriaBorrador::ESTADO_EN_REVISION,
            'error_mensaje' => $datos['error_mensaje'] ?? null,
            'datos_ia' => $datos['datos_ia'] ?? null,
            'duplicados' => $this->evaluarDuplicados($datos['datos_ia']['datosGenerales'] ?? null),
        ]);

        return response()->json(['success' => true, 'id' => $borrador->id, 'data' => $borrador], 201);
    }

    public function show(string $id)
    {
        $borrador = EspirometriaBorrador::findOrFail($id);
        return response()->json(['success' => true, 'data' => $borrador]);
    }

    public function update(Request $request, string $id)
    {   
        $borrador = EspirometriaBorrador::findOrFail($id);
        $datos = $request->validate([
            'datos_revisados' => 'nullable|array',
            'paciente_id' => 'nullable|integer',
            'empresa_cliente_id' => 'nullable|integer',
            'valoracion_id' => 'nullable|integer',
            'estado' => 'nullable|in:en_revision,guardado,descartado,error',
        ]);

        $borrador->update($datos);

        return response()->json(['success' => true, 'data' => $borrador]);
    }

    // No se borra: solo cambia el estado, para conservar el historial del lote
    public function destroy(string $id)
    {   
         $borrador = EspirometriaBorrador::findOrFail($id);
        $borrador->update(['estado' => EspirometriaBorrador::ESTADO_DESCARTADO]);

        return response()->json(['success' => true, 'data' => $borrador]);
    }

    /**
     * Genera el dictamen de la IA para un borrador y lo guarda en datos_ia['dictamen'].
     * No toca el expediente: solo deja la propuesta lista para revisión.
     */
    public function dictamen(string $id, IAServiceEspirometria $ia)
    {
        set_time_limit(300);
        $borrador = EspirometriaBorrador::findOrFail($id);

        if (empty($borrador->datos_ia)) {
            abort(422, 'El borrador no tiene datos de la IA.');
        }

        // Mismo contexto que consultarIA en modo dictamen: solo las tres secciones del formulario
        $contexto = array_intersect_key(
            $borrador->datos_ia,
            array_flip(['datosGenerales', 'parametrosFVL', 'interpretacion'])
        );

        $resultado = $ia->proponerDictamen($contexto, null, []);

        $datos = $borrador->datos_ia;
        $datos['dictamen'] = $resultado;
        $borrador->datos_ia = $datos;
        $borrador->save();

        return response()->json(['success' => true, 'data' => $resultado]);
    }
    /**
     * Resuelve el paciente y la empresa del borrador antes de guardar la valoración.
     * - Si llega un id elegido por el revisor, lo usa.
     * - Si no, evalúa duplicados. Con candidatos responde 409 para que el revisor decida.
     * - Si el revisor marca crear_nuevo_*, crea el registro sin volver a evaluar.
     */
    public function confirmarExpediente(Request $request, string $id, ResolucionDuplicadosService $duplicados)
    {   
        $borrador = EspirometriaBorrador::findOrFail($id);
        $validado = $request->validate([
            'datos' => 'nullable|array',
            'paciente_id' => 'nullable|integer',
            'empresa_cliente_id' => 'nullable|integer',
            'crear_nuevo_paciente' => 'nullable|boolean',
            'crear_nueva_empresa' => 'nullable|boolean',
        ]);

        $generales = $validado['datos'] ?? ($borrador->datos_ia['datosGenerales'] ?? []);

        return DB::transaction(function () use ($validado, $generales, $duplicados) {
            $empresaId = $validado['empresa_cliente_id'] ?? null;
            $pacienteId = $validado['paciente_id'] ?? null;

            // 1) Evaluar antes de escribir: si falta una decisión, no se crea nada
            if (!$empresaId && !empty($generales['empresa']) && empty($validado['crear_nueva_empresa'])) {
                $eval = $duplicados->evaluarEmpresa(['razon_social' => $generales['empresa']]);
                if ($eval['accion'] === 'revision') {
                    return response()->json([
                        'requiere_decision' => 'empresa',
                        'candidatos' => $eval['candidatos'],
                    ], 409);
                }
            }

            if (!$pacienteId && !empty($generales['nombre']) && empty($validado['crear_nuevo_paciente'])) {
                $eval = $duplicados->evaluarPaciente([
                    'nombre' => $generales['nombre'],
                    'fecha_nacimiento' => $generales['fecha_nacimiento'] ?? null,
                ]);
                if ($eval['accion'] === 'revision') {
                    return response()->json([
                        'requiere_decision' => 'paciente',
                        'candidatos' => $eval['candidatos'],
                    ], 409);
                }
            }

            // 2) Crear solo lo que falte
            if (!$empresaId && !empty($generales['empresa'])) {
                $empresaId = EmpresaCliente::create([
                    'razon_social' => $generales['empresa'],
                    'activo' => true,
                ])->id;
            }

            if (!$pacienteId) {
                if (empty($generales['nombre'])) {
                    abort(422, 'El borrador no tiene nombre de paciente.');
                }

                $pacienteId = PacientesClinicaTrabajo::create([
                    'nombre' => $generales['nombre'],
                    'fecha_nacimiento' => $generales['fecha_nacimiento'] ?? null,
                    'genero' => $this->generoDesdeInforme($generales['sexo'] ?? null),
                ])->id;
            }

            return response()->json([
                'paciente_id' => $pacienteId,
                'empresa_cliente_id' => $empresaId,
            ]);
        });
    }

    /**
     * Confirma un borrador sin abrir el formulario ("Confirmar según IA").
     * Solo procede si no tiene motivos rojos. Crea paciente y empresa,
     * guarda la valoración con el dictamen de la IA y cierra el borrador.
     */
    public function confirmarIA(Request $request, string $id)
    {
        $borrador = EspirometriaBorrador::findOrFail($id);

        if (in_array($borrador->estado, [EspirometriaBorrador::ESTADO_GUARDADO, EspirometriaBorrador::ESTADO_DESCARTADO], true)) {
            return response()->json(['success' => false, 'message' => 'Este reporte ya fue guardado o descartado.'], 422);
        }
        if (empty($borrador->datos_ia)) {
            return response()->json(['success' => false, 'message' => 'El reporte no tiene datos de la IA.'], 422);
        }

        $medico = Medico::where('user_id', $request->user()->id)->where('activo', 1)->first();
        if (!$medico) {
            return response()->json(['success' => false, 'message' => 'Tu usuario no está asociado a un médico activo.'], 403);
        }

        $datos = $borrador->datos_ia;
        $general = $datos['datosGenerales'] ?? [];
        $parametros = $datos['parametrosFVL'] ?? [];
        // Lo que trae el archivo tiene prioridad sobre la propuesta del dictamen, igual que en el formulario
        $interpretacion = array_merge(
            $datos['dictamen']['campos_completados']['interpretacion'] ?? [],
            $datos['interpretacion'] ?? []
        );

        // El patrón sale de los criterios objetivos (FEV1/FVC contra LLN), no del texto libre del equipo
        $patronCriterio = $datos['dictamen']['campos_completados']['interpretacion']['interpretacion_sistema'] ?? null;
        if ($patronCriterio !== null) {
            $interpretacion['interpretacion_sistema'] = $patronCriterio;
        }

        // Mismos motivos rojos que la lista: si algo falta, no se guarda nada
        $faltantes = [];
        if (empty($general['nombre'])) $faltantes[] = 'Sin nombre de paciente';
        if (empty($general['empresa'])) $faltantes[] = 'Sin empresa';
        if (empty($datos['dictamen'])) $faltantes[] = 'Sin dictamen de la IA';
        if (empty($interpretacion['aptitud'])) $faltantes[] = 'Sin aptitud sugerida';
        if (!isset($parametros['mejor_fvc']) && !isset($parametros['mejor_fev1'])) $faltantes[] = 'Sin parámetros FVL';
        if ($faltantes !== []) {
            return response()->json([
                'success' => false,
                'message' => 'Revisión manual requerida: ' . implode(', ', $faltantes) . '.',
            ], 422);
        }

        $duplicados = $this->evaluarDuplicados($general);
        $servicio = app(ResolucionDuplicadosService::class);
        $pacienteExistente = null;
        $empresaExistente = null;

        if (($duplicados['paciente']['accion'] ?? null) === 'revision') {
            $pacienteExistente = $servicio->coincidenciaUnica($duplicados['paciente'], 'paciente');
            if ($pacienteExistente === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hay posibles duplicados de paciente: revísalo manualmente.',
                ], 422);
            }
        }

        if (($duplicados['empresa']['accion'] ?? null) === 'revision') {
            $empresaExistente = $servicio->coincidenciaUnica($duplicados['empresa'], 'empresa');
            if ($empresaExistente === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hay posibles duplicados de empresa: revísalo manualmente.',
                ], 422);
            }
        }

            $valoracion = DB::transaction(function () use ($borrador, $general, $parametros, $interpretacion, $medico, $pacienteExistente, $empresaExistente) {
            // Si hay coincidencia exacta y única, se usa el registro existente; si no, se crea
            $empresa = $empresaExistente
                ? EmpresaCliente::findOrFail($empresaExistente['id'])
                : EmpresaCliente::create(['razon_social' => $general['empresa'], 'activo' => true]);

            $paciente = $pacienteExistente
                ? PacientesClinicaTrabajo::findOrFail($pacienteExistente['id'])
                : PacientesClinicaTrabajo::create([
                    'nombre' => $general['nombre'],
                    'fecha_nacimiento' => $general['fecha_nacimiento'] ?? null,
                    'genero' => $this->generoDesdeInforme($general['sexo'] ?? null),
                ]);
            
            $puestoId = $this->resolverPuesto($general['puesto'] ?? null, $empresa->id);
            $this->guardarDatosLaborales($paciente->id, $empresa->id, $puestoId, $general);
            
            $datosValoracion = [
                'paciente_id' => $paciente->id,
                'empresa_cliente_id' => $empresa->id,
                'puesto_trabajo_id' => $puestoId,
                'medico_id' => $medico->id,
                'tipo_evaluacion' => 'ingreso',
                'fecha_valoracion' => $general['fecha_prueba'] ?? now()->toDateString(),
                'nombre' => $general['nombre'],
                'referencia' => $parametros['referencia'] ?? 'NHANES III',
                'interpretacion_predicha' => $parametros['interpretacion_predicha'] ?? 'GOLD(2008)/Hardie',
                'maniobras' => $parametros['maniobras'] ?? [],
                'origen_etnico' => $general['origen_etnico'] ?? 'Hispano',
            ];

            foreach (['fecha_nacimiento', 'fecha_prueba', 'id_empleado', 'empresa', 'remitido_por',
                      'prescrito_por', 'sexo', 'altura_cm', 'peso_kg', 'fumador_detalle',
                      'cigarrillos_dia', 'anos_fumador'] as $campo) {
                $datosValoracion[$campo] = $general[$campo] ?? null;
            }
            foreach (['fumador', 'asma', 'epoc', 'antecedente_covid', 'rinitis_alergica',
                      'tuberculosis', 'neumonia_previa'] as $campo) {
                $datosValoracion[$campo] = (bool) ($general[$campo] ?? false);
            }

            // Mejor de cada parámetro: en el importador "mejor_*", en la tabla la columna del valor
            $mejores = [
                'mejor_fvc' => 'fvc_l', 'mejor_fev1' => 'fev1_l', 'mejor_fev1_fvc' => 'fev1_fvc_ratio',
                'mejor_fef25_75' => 'fef25_75', 'mejor_pef' => 'pef_l_s', 'mejor_fet' => 'fet_s',
                'mejor_fivc' => 'fivc_l', 'mejor_pif' => 'pif_l_s', 'mejor_eotv' => 'eotv_l', 'mejor_bev' => 'bev_l',
            ];
            foreach ($mejores as $origen => $columna) {
                $datosValoracion[$columna] = $parametros[$origen] ?? null;
            }
            // Predichos, LLN, porcentajes, Z y varianzas tienen el mismo nombre en el importador y en la tabla
            foreach ($parametros as $campo => $valor) {
                if (!array_key_exists($campo, $mejores)
                    && !in_array($campo, ['referencia', 'interpretacion_predicha', 'maniobras'], true)) {
                    $datosValoracion[$campo] = $valor;
                }
            }

            foreach (['calidad_sesion', 'interpretacion_sistema', 'interpretacion_equipo', 'diagnostico_medico',
                      'aptitud', 'recomendaciones', 'edad_pulmonar', 'plazo_proximo_seguimiento'] as $campo) {
                $datosValoracion[$campo] = $interpretacion[$campo] ?? null;
            }
            $datosValoracion['seguimiento_requerido'] = (bool) ($interpretacion['seguimiento_requerido'] ?? false);

            $datosValoracion = $this->completarCalculados($datosValoracion);
            $datosValoracion['num_maniobras'] = count($datosValoracion['maniobras'] ?? []) ?: null;
            $datosValoracion['folio'] = 'TMP' . Str::random(8);

            $valoracion = ValoracionEspirometria::create($datosValoracion);
            $valoracion->folio = 'ESP-' . now()->year . '-' . str_pad((string) $valoracion->id, 4, '0', STR_PAD_LEFT);
            $valoracion->save();

            $borrador->update([
                'estado' => EspirometriaBorrador::ESTADO_GUARDADO,
                'valoracion_id' => $valoracion->id,
                'paciente_id' => $paciente->id,
                'empresa_cliente_id' => $empresa->id,
            ]);

            return $valoracion;
        });

        return response()->json([
            'success' => true,
            'id' => $valoracion->id,
            'folio' => $valoracion->folio,
        ]);
    }

    /**
     * Completa edad, IMC y superficie corporal solo cuando llegan vacíos.
     * Si falta un dato o está fuera de rango, el campo queda null.
     */
    private function completarCalculados(array $datos, bool $forzar = false): array
    {
        $altura = isset($datos['altura_cm']) && is_numeric($datos['altura_cm']) && $datos['altura_cm'] >= 50 && $datos['altura_cm'] <= 250
            ? (float) $datos['altura_cm'] : null;
        $peso = isset($datos['peso_kg']) && is_numeric($datos['peso_kg']) && $datos['peso_kg'] >= 2 && $datos['peso_kg'] <= 400
            ? (float) $datos['peso_kg'] : null;

        if (($forzar || ($datos['edad'] ?? null) === null) && !empty($datos['fecha_nacimiento'])) {
            try {
                $nacimiento = new \DateTime($datos['fecha_nacimiento']);
                $referencia = !empty($datos['fecha_prueba']) ? new \DateTime($datos['fecha_prueba']) : new \DateTime();
                $datos['edad'] = $nacimiento->diff($referencia)->y;
            } catch (\Exception $e) {
                $datos['edad'] = null;
            }
        }

        if (($forzar || ($datos['imc'] ?? null) === null) && $altura && $peso) {
            $metros = $altura / 100;
            $datos['imc'] = round($peso / ($metros * $metros), 2);
        }

        if (($forzar || ($datos['superficie_corporal'] ?? null) === null) && $altura && $peso) {
            $datos['superficie_corporal'] = round(sqrt($altura * $peso / 3600), 2);
        }

        if (($forzar || ($datos['peso_ideal_kg'] ?? null) === null) && $altura && !empty($datos['sexo'])) {
            $pulgadas = $altura / 2.54;
            $base = $datos['sexo'] === 'Masculino' ? 50 : 45.5;
            $datos['peso_ideal_kg'] = round($base + 2.3 * ($pulgadas - 60), 1);
        }

        if ($forzar && array_key_exists('fumador', $datos) && empty($datos['fumador'])) {
            $datos['pack_years'] = null;
        } elseif (($forzar || ($datos['pack_years'] ?? null) === null) && !empty($datos['fumador'])
            && !empty($datos['cigarrillos_dia']) && !empty($datos['anos_fumador'])) {
            $datos['pack_years'] = round(($datos['cigarrillos_dia'] / 20) * $datos['anos_fumador'], 2);
        }

        return $datos;
    }


    private function generoDesdeInforme(?string $sexo): ?string
    {
        return match (mb_strtolower(trim((string) $sexo))) {
            'hombre', 'masculino' => 'Hombre',
            'mujer', 'femenino' => 'Mujer',
            default => null,
        };
    }

    private function evaluarDuplicados(?array $datosGenerales): ?array
    {
        if (!$datosGenerales) {
            return null;
        }

        $servicio = app(ResolucionDuplicadosService::class);

        return [
            'paciente' => $servicio->evaluarPaciente([
                'nombre' => $datosGenerales['nombre'] ?? null,
                'fecha_nacimiento' => $datosGenerales['fecha_nacimiento'] ?? null,
            ]),
            'empresa' => $servicio->evaluarEmpresa([
                'razon_social' => $datosGenerales['empresa'] ?? null,
            ]),
        ];
    }

    
    /**
     * Devuelve el id del puesto dentro de la empresa. Si el reporte no trae puesto, devuelve null.
     * Si el puesto no existe en esa empresa, lo crea.
     */
    private function resolverPuesto(?string $nombre, int $empresaId): ?int
    {
        $nombre = trim((string) $nombre);
        if ($nombre === '') {
            return null;
        }

        $id = DB::table('puestos_trabajo')
            ->where('empresa_cliente_id', $empresaId)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->value('id');

        if ($id) {
            return (int) $id;
        }

        return (int) DB::table('puestos_trabajo')->insertGetId([
            'empresa_cliente_id' => $empresaId,
            'nombre' => mb_substr($nombre, 0, 255),
        ]);
    }

    /**
     * Crea o actualiza datos_laborales del paciente (paciente_id es único).
     * El puesto solo se sobrescribe si el reporte lo trae.
     */
    private function guardarDatosLaborales(int $pacienteId, int $empresaId, ?int $puestoId, array $general): void
    {
        $valores = [
            'empresa_cliente_id' => $empresaId,
            'updated_at' => now(),
        ];
        if ($puestoId !== null) {
            $valores['puesto_trabajo_id'] = $puestoId;
        }
        if (!empty($general['id_empleado'])) {
            $valores['numero_empleado'] = $general['id_empleado'];
        }

        $existe = DB::table('datos_laborales')->where('paciente_id', $pacienteId)->exists();

        if ($existe) {
            DB::table('datos_laborales')->where('paciente_id', $pacienteId)->update($valores);
        } else {
            DB::table('datos_laborales')->insert($valores + [
                'paciente_id' => $pacienteId,
                'created_at' => now(),
            ]);
        }
    }
}