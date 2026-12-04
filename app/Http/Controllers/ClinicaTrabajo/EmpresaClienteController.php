<?php

namespace App\Http\Controllers\ClinicaTrabajo;

use App\Http\Controllers\Controller;
use App\Models\ClinicaTrabajo\EmpresaCliente;
use App\Services\ClinicaTrabajo\ResolucionDuplicadosService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

// ✅ Imports actualizados (sin Maatwebsite)
use App\Imports\ClinicaTrabajo\EmpresasYPuestosImport;
use App\Imports\ClinicaTrabajo\PuestosImport;

class EmpresaClienteController extends Controller
{
    public function index(Request $request)
    {
        if ($request->boolean('select')) {
            $empresas = EmpresaCliente::where('activo', 1)
                ->orderBy('razon_social')
                ->get(['id', 'razon_social', 'giro_actividad']);

            return response()->json($empresas);
        }

        $query = EmpresaCliente::query();

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('razon_social', 'like', "%{$buscar}%")
                  ->orWhere('rfc', 'like', "%{$buscar}%")
                  ->orWhere('folio', 'like', "%{$buscar}%");
            });
        }

        if ($request->filled('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        $empresas = $query->orderBy('razon_social')->paginate(15);

        return response()->json($empresas);
    }

    public function store(Request $request, ResolucionDuplicadosService $duplicados)
    {   
        // Revisión de duplicados: si hay coincidencias, no se guarda y queda en revisión
        $evaluacion = $duplicados->evaluarEmpresa($request->only(['razon_social', 'rfc']));
        if ($evaluacion['accion'] === 'revision') {
            $revision = $duplicados->registrarRevision('empresa', $request->all(), $evaluacion);

            return response()->json([
                'success' => false,
                'revision_pendiente' => true,
                'message' => 'Posible empresa existente. El registro quedó en revisión.',
                'revision_id' => $revision?->id,
                'candidatos' => $evaluacion['candidatos'],
            ], 409);
        }


        $request->validate([
            'razon_social'      => 'required|string|max:255',
            'rfc'               => 'nullable|string|max:13|unique:empresas_cliente,rfc',
            'giro_actividad'    => 'nullable|string|max:255',
            'direccion'         => 'nullable|string|max:500',
            'contacto_nombre'   => 'nullable|string|max:255',
            'contacto_telefono' => 'nullable|string|max:20',
            'contacto_email'    => 'nullable|email|max:255',
            'activo'            => 'sometimes|boolean',
            'puestos'           => 'nullable|array',
            'puestos.*.id'      => 'nullable|integer',
            'puestos.*.nombre'  => 'required|string|max:255',
            'puestos.*.departamento' => 'nullable|string|max:150',
        ]);
        
        try {
            $empresa = EmpresaCliente::create([
                'razon_social'      => $request->razon_social,
                'rfc'               => $request->rfc,
                'giro_actividad'    => $request->giro_actividad,
                'direccion'         => $request->direccion,
                'contacto_nombre'   => $request->contacto_nombre,
                'contacto_telefono' => $request->contacto_telefono,
                'contacto_email'    => $request->contacto_email,
                'activo'            => $request->boolean('activo', true) ? 1 : 0,
            ]);

            $this->sincronizarPuestos($empresa, $request);

            return response()->json([
                'success' => true,
                'message' => 'Empresa registrada correctamente',
                'folio'   => $empresa->folio,
                'empresa' => $empresa,
            ], 201);

        } catch (\Exception $e) {
            Log::error('Error al registrar empresa cliente: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al registrar la empresa',
            ], 500);
        }
    }

    /**
     * Crea, actualiza y da de baja puestos de la empresa.
     */
    private function sincronizarPuestos(EmpresaCliente $empresa, Request $request): void
    {
        if (!$request->has('puestos')) {
            return;
        }

        $idsConservados = [];

        foreach ($request->input('puestos', []) as $p) {
            $departamento = trim($p['departamento'] ?? '');

            if (!empty($p['id'])) {
                $puesto = $empresa->puestosTrabajo()->find($p['id']);
                if ($puesto) {
                    $puesto->update([
                        'nombre'       => trim($p['nombre']),
                        'departamento' => $departamento,
                        'activo'       => 1
                    ]);
                    $idsConservados[] = $puesto->id;
                }
            } else {
                $idsConservados[] = $empresa->puestosTrabajo()
                    ->create([
                        'nombre'       => trim($p['nombre']),
                        'departamento' => $departamento,
                        'activo'       => 1
                    ])
                    ->id;
            }
        }

        $empresa->puestosTrabajo()
            ->where('activo', 1)
            ->whereNotIn('id', $idsConservados)
            ->update(['activo' => 0]);
    }

    public function show($id)
    {
        $empresa = EmpresaCliente::with([
            'puestosTrabajo' => fn ($q) => $q->where('activo', 1)->orderBy('nombre'),
        ])->findOrFail($id);

        return response()->json($empresa);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'razon_social'      => 'required|string|max:255',
            'rfc'               => ['nullable', 'string', 'max:13', Rule::unique('empresas_cliente', 'rfc')->ignore($id)],
            'giro_actividad'    => 'nullable|string|max:255',
            'direccion'         => 'nullable|string|max:500',
            'contacto_nombre'   => 'nullable|string|max:255',
            'contacto_telefono' => 'nullable|string|max:20',
            'contacto_email'    => 'nullable|email|max:255',
            'activo'            => 'sometimes|boolean',
            'puestos'           => 'nullable|array',
            'puestos.*.id'      => 'nullable|integer',
            'puestos.*.nombre'  => 'required|string|max:255',
            'puestos.*.departamento' => 'nullable|string|max:150',
        ]);

        try {
            $empresa = EmpresaCliente::findOrFail($id);

            $empresa->razon_social      = $request->razon_social;
            $empresa->rfc               = $request->rfc;
            $empresa->giro_actividad    = $request->giro_actividad;
            $empresa->direccion         = $request->direccion;
            $empresa->contacto_nombre   = $request->contacto_nombre;
            $empresa->contacto_telefono = $request->contacto_telefono;
            $empresa->contacto_email    = $request->contacto_email;

            if ($request->has('activo')) {
                $empresa->activo = $request->boolean('activo') ? 1 : 0;
            }

            $empresa->save();
            $this->sincronizarPuestos($empresa, $request);

            return response()->json([
                'success' => true,
                'message' => 'Empresa actualizada correctamente',
                'folio'   => $empresa->folio,
                'empresa' => $empresa->fresh(),
            ]);

        } catch (\Exception $e) {
            Log::error('Error al actualizar empresa cliente: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar la empresa',
            ], 500);
        }
    }

    public function destroy($id)
    {
        $empresa = EmpresaCliente::find($id);

        if (!$empresa) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Empresa no encontrada',
            ], 404);
        }

        $empresa->activo = 0;
        $empresa->save();

        return response()->json([
            'status'  => 'success',
            'message' => 'Empresa dada de baja correctamente',
        ]);
    }

    /**
     * ✅ MÉTODO DE IMPORTACIÓN UNIFICADO (Empresas + Puestos)
     */
    public function importar(Request $request)
    {
        $request->validate([
            'archivo' => 'required|file|mimes:xlsx,xls,csv|max:5120'
        ]);

        try {
            // Instanciamos la clase y llamamos al método process
            $importer = new EmpresasYPuestosImport();
            $stats = $importer->process($request->file('archivo')->getPathname());

            // Construimos un mensaje informativo basado en las estadísticas
            $message = "Proceso de importación finalizado. ";
            if ($stats['empresas_importadas'] > 0) {
                $message .= "{$stats['empresas_importadas']} empresas importadas. ";
            }
            if ($stats['puestos_importados'] > 0) {
                $message .= "{$stats['puestos_importados']} puestos importados. ";
            }
            
            $totalErrores = $stats['empresas_errores'] + $stats['puestos_errores'];
            if ($totalErrores > 0) {
                $message .= "{$totalErrores} filas tuvieron errores y fueron omitidas (revisar logs del sistema).";
            }

            return response()->json([
                'success' => true,
                'message' => trim($message)
            ]);
        } catch (\Exception $e) {
            \Log::error('Error en importación de empresas: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ MÉTODO DE IMPORTACIÓN SOLO DE PUESTOS
     */
    public function importarPuestos(Request $request)
    {
        $request->validate([
            'archivo' => 'required|file|mimes:xlsx,xls,csv|max:5120'
        ]);

        try {
            // Instanciamos la clase y llamamos al método process
            $importer = new PuestosImport();
            $stats = $importer->process($request->file('archivo')->getPathname());

            // Construimos un mensaje informativo
            $message = "Proceso de importación finalizado. ";
            if ($stats['imported'] > 0) {
                $message .= "{$stats['imported']} puestos importados exitosamente. ";
            }
            if ($stats['errors'] > 0) {
                $message .= "{$stats['errors']} filas tuvieron errores y fueron omitidas (revisar logs del sistema).";
            }

            return response()->json([
                'success' => true,
                'message' => trim($message)
            ]);
        } catch (\Exception $e) {
            \Log::error('Error en importación de puestos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}