<?php

namespace App\Services\ClinicaTrabajo;

use App\Models\ClinicaTrabajo\IdentidadVisual;
use App\Models\Empresa;
use App\Models\Medico;

class DatosConsultorioPdf
{
    /** Datos del consultorio para cualquier PDF de Clínica de Trabajo. */
    public function para(?Medico $medico): array
    {
        $ubicacion = null;
        if ($medico) {
            $medico->load('configuraciones.ubicacion');
            $ubicacion = $medico->configuraciones->first()?->ubicacion;
        }

        $empresa = Empresa::first();

        if (!$ubicacion && $empresa) {
            $ubicacion = (object) [
                'nombre' => $empresa->nombre_empresa,
                'direccion' => $empresa->direccion,
                'telefono' => $empresa->telefono,
                'imagen' => $empresa->logo_url,
            ];
        }

        return [
            'ubicacion' => $ubicacion,
            'empresa' => $empresa,
            'logoPath' => $this->logo($empresa, $ubicacion),
        ];
    }

    /** Orden: logo del manual, logo de la empresa, imagen de la sucursal y, por último, el genérico. */
    private function logo(?Empresa $empresa, ?object $ubicacion): ?string
    {
        $identidad = IdentidadVisual::actual();
        if ($identidad->logo_reporte && file_exists($identidad->logo_reporte)) {
            return $identidad->logo_reporte;
        }

        foreach ([$empresa?->logo_url, $ubicacion?->imagen ?? null] as $relativo) {
            $ruta = $this->rutaPublica($relativo);
            if ($ruta) {
                return $ruta;
            }
        }

        $generico = public_path('images/logo.png');

        return file_exists($generico) ? $generico : null;
    }

    private function rutaPublica(?string $relativo): ?string
    {
        if (empty($relativo)) {
            return null;
        }

        $valor = ltrim($relativo, '/');
        $ruta = str_starts_with($valor, 'personalisarperfil/')
            ? public_path($valor)
            : public_path('personalisarperfil/' . $valor);

        return file_exists($ruta) ? $ruta : null;
    }
}