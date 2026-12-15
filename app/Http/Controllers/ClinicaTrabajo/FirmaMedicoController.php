<?php

namespace App\Http\Controllers\ClinicaTrabajo;

use App\Http\Controllers\Controller;
use App\Models\ClinicaTrabajo\MedicoFirma;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FirmaMedicoController extends Controller
{
    /** Firmas de un médico. Requiere ?medico_id=. */
    public function index(Request $request)
    {
        $datos = $request->validate(['medico_id' => 'required|integer|exists:medicos,id']);

        return response()->json([
            'success' => true,
            'data' => MedicoFirma::where('medico_id', $datos['medico_id'])->orderByDesc('id')->get(),
        ]);
    }

    public function show($id)
    {
        $firma = MedicoFirma::find($id);
        if (!$firma) {
            return $this->noEncontrado();
        }

        return response()->json(['success' => true, 'data' => $firma]);
    }

    /** Sube la imagen de firma. La firma anterior de imagen queda inactiva. */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'medico_id' => 'required|integer|exists:medicos,id',
            'firma' => 'required|image|mimes:png,jpg,jpeg|max:1024',
        ]);

        $carpeta = storage_path('app' . DIRECTORY_SEPARATOR . 'firmas');
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }

        $archivo = $request->file('firma');
        $nombre = 'medico_' . $datos['medico_id'] . '_' . now()->format('YmdHis') . '.' . $archivo->extension();
        $archivo->move($carpeta, $nombre);

        $firma = DB::transaction(function () use ($datos, $carpeta, $nombre) {
            MedicoFirma::where('medico_id', $datos['medico_id'])
                ->where('tipo', 'imagen')
                ->where('activo', 1)
                ->update(['activo' => 0]);

            return MedicoFirma::create([
                'medico_id' => $datos['medico_id'],
                'tipo' => 'imagen',
                'imagen_ruta' => $carpeta . DIRECTORY_SEPARATOR . $nombre,
                'activo' => 1,
            ]);
        });

        return response()->json(['success' => true, 'data' => $firma], 201);
    }

    /** Datos para la pantalla de activación. */
    public function edit($id)
    {
        $firma = MedicoFirma::find($id);
        if (!$firma) {
            return $this->noEncontrado();
        }

        return response()->json(['success' => true, 'data' => $firma, 'tipos_permitidos' => ['imagen']]);
    }

    /** Activa o desactiva una firma. Activar desactiva la otra firma del mismo tipo. Desactivar la revoca. */
    public function update(Request $request, $id)
    {
        $firma = MedicoFirma::find($id);
        if (!$firma) {
            return $this->noEncontrado();
        }

        $datos = $request->validate(['activo' => 'required|boolean']);

        if ($datos['activo']) {
            DB::transaction(function () use ($firma) {
                MedicoFirma::where('medico_id', $firma->medico_id)
                    ->where('tipo', $firma->tipo)
                    ->where('id', '!=', $firma->id)
                    ->where('activo', 1)
                    ->update(['activo' => 0]);
                $firma->update(['activo' => 1, 'revocado_at' => null]);
            });
        } else {
            $firma->update(['activo' => 0, 'revocado_at' => now()]);
        }

        return response()->json(['success' => true, 'data' => $firma->fresh()]);
    }

    /** Revoca la firma. No borra el registro ni el archivo. Los PDF ya generados no cambian. */
    public function destroy($id)
    {
        $firma = MedicoFirma::find($id);
        if (!$firma) {
            return $this->noEncontrado();
        }

        $firma->update(['activo' => 0, 'revocado_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'Firma revocada. Los PDF ya generados no cambian.',
        ]);
    }

    private function noEncontrado()
    {
        return response()->json(['success' => false, 'message' => 'No encontrado.'], 404);
    }
}