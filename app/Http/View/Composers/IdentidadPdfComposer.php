<?php

namespace App\Http\View\Composers;

use App\Models\ClinicaTrabajo\IdentidadVisual;
use App\Models\ClinicaTrabajo\MedicoFirma;
use Illuminate\View\View;

class IdentidadPdfComposer
{
    public function compose(View $view): void
    {
        $identidad = IdentidadVisual::actual();
        $datos = $view->getData();

        $view->with([
            'identidadColores' => $identidad->colores(),
            'identidadFuente' => $identidad->fuente,
        ]);

        if ($identidad->logo_ruta && file_exists($identidad->logo_ruta)) {
            $view->with('logoPath', $identidad->logo_ruta);
        }

        if (!array_key_exists('firmaImagen', $datos) && !empty($datos['medicoId'])) {
            $view->with('firmaImagen', $this->firmaActiva((int) $datos['medicoId']));
        }
    }

    private function firmaActiva(int $medicoId): ?string
    {
        $ruta = MedicoFirma::where('medico_id', $medicoId)
            ->where('tipo', 'imagen')
            ->where('activo', 1)
            ->orderByDesc('id')
            ->value('imagen_ruta');

        return ($ruta && file_exists($ruta)) ? $ruta : null;
    }
}