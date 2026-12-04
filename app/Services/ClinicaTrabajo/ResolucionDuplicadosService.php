<?php

namespace App\Services\ClinicaTrabajo;

use App\Models\ClinicaTrabajo\EmpresaCliente;
use App\Models\ClinicaTrabajo\PacientesClinicaTrabajo;
use App\Models\ClinicaTrabajo\RevisionDuplicado;

class ResolucionDuplicadosService
{
    /** Similitud mínima (0 a 100) para sugerir un candidato como posible coincidencia. */
    public const UMBRAL_SIMILITUD = 90.0;

    /** Quita acentos y signos, pasa a minúsculas y ordena las palabras. */
    public function normalizarNombre(?string $texto): string
    {
        $texto = mb_strtolower(trim((string) $texto), 'UTF-8');
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $texto = preg_replace('/[^a-z0-9 ]+/', ' ', $texto);
        $palabras = preg_split('/\s+/', trim($texto), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        sort($palabras);

        return implode(' ', $palabras);
    }

    public function similitud(string $a, string $b): float
    {
        if ($a === '' || $b === '') {
            return 0.0;
        }

        similar_text($a, $b, $porcentaje);

        return (float) $porcentaje;
    }

    /** Pacientes con CURP igual, o con nombre igual o parecido. Incluye eliminados. */
    public function buscarPacientes(?string $nombre, ?string $fechaNacimiento = null, ?string $curp = null): array
    {
        $clave = $this->normalizarNombre($nombre);
        $fecha = $fechaNacimiento ? date('Y-m-d', strtotime($fechaNacimiento)) : null;
        $curp = $curp ? strtoupper(trim($curp)) : null;
        $resultados = [];

        PacientesClinicaTrabajo::withTrashed()
            ->select(['id', 'folio', 'nombre', 'fecha_nacimiento', 'genero', 'curp', 'deleted_at'])
            ->orderBy('id')
            ->chunk(500, function ($pacientes) use ($clave, $fecha, $curp, &$resultados) {
                foreach ($pacientes as $p) {
                    $fechaBD = $p->fecha_nacimiento ? date('Y-m-d', strtotime((string) $p->fecha_nacimiento)) : null;
                    $mismaFecha = $fecha !== null && $fechaBD === $fecha;
                    $sim = $this->similitud($clave, $this->normalizarNombre($p->nombre));

                    if ($curp && $p->curp && strtoupper($p->curp) === $curp) {
                        $nivel = 'coincidencia';
                        $motivo = 'CURP igual';
                    } elseif ($sim >= 100.0 && $mismaFecha) {
                        $nivel = 'coincidencia';
                        $motivo = 'Nombre y fecha de nacimiento iguales';
                    } elseif ($sim >= 100.0) {
                        $nivel = 'posible';
                        $motivo = 'Mismo nombre con fecha distinta o sin fecha';
                    } elseif ($sim >= self::UMBRAL_SIMILITUD && $mismaFecha) {
                        $nivel = 'posible';
                        $motivo = 'Nombre parecido y misma fecha';
                    } else {
                        continue;
                    }

                    $resultados[] = [
                        'id' => $p->id,
                        'folio' => $p->folio,
                        'nombre' => $p->nombre,
                        'fecha_nacimiento' => $fechaBD,
                        'genero' => $p->genero,
                        'eliminado' => $p->deleted_at !== null,
                        'nivel' => $nivel,
                        'motivo' => $motivo,
                        'similitud' => round($sim, 1),
                    ];
                }
            });

        return $this->ordenar($resultados);
    }

    /** Empresas con RFC igual, o con nombre igual o parecido. Incluye inactivas. */
    public function buscarEmpresas(?string $razonSocial, ?string $rfc = null): array
    {
        $clave = $this->normalizarNombre($razonSocial);
        $rfc = $rfc ? strtoupper(trim($rfc)) : null;
        $resultados = [];

        EmpresaCliente::query()
            ->select(['id', 'folio', 'razon_social', 'rfc', 'activo'])
            ->orderBy('id')
            ->chunk(500, function ($empresas) use ($clave, $rfc, &$resultados) {
                foreach ($empresas as $e) {
                    $rfcBD = $e->rfc ? strtoupper($e->rfc) : null;

                    // RFC distinto significa empresa distinta, aunque el nombre coincida
                    if ($rfc && $rfcBD && $rfc !== $rfcBD) {
                        continue;
                    }

                    $sim = $this->similitud($clave, $this->normalizarNombre($e->razon_social));

                    if ($rfc && $rfcBD && $rfc === $rfcBD) {
                        $nivel = 'coincidencia';
                        $motivo = 'RFC igual';
                    } elseif ($sim >= 100.0) {
                        $nivel = 'coincidencia';
                        $motivo = 'Nombre igual';
                    } elseif ($sim >= self::UMBRAL_SIMILITUD) {
                        $nivel = 'posible';
                        $motivo = 'Nombre parecido';
                    } else {
                        continue;
                    }

                    $resultados[] = [
                        'id' => $e->id,
                        'folio' => $e->folio,
                        'razon_social' => $e->razon_social,
                        'rfc' => $rfcBD,
                        'inactiva' => (int) $e->activo === 0,
                        'nivel' => $nivel,
                        'motivo' => $motivo,
                        'similitud' => round($sim, 1),
                    ];
                }
            });

        return $this->ordenar($resultados);
    }

    public function evaluarPaciente(array $datos): array
    {
        $candidatos = $this->buscarPacientes(
            $datos['nombre'] ?? null,
            $datos['fecha_nacimiento'] ?? null,
            $datos['curp'] ?? null
        );

        return $candidatos ? ['accion' => 'revision', 'candidatos' => $candidatos] : ['accion' => 'crear'];
    }

    public function evaluarEmpresa(array $datos): array
    {
        $candidatos = $this->buscarEmpresas($datos['razon_social'] ?? null, $datos['rfc'] ?? null);

        return $candidatos ? ['accion' => 'revision', 'candidatos' => $candidatos] : ['accion' => 'crear'];
    }

    /**
     * Devuelve el candidato a usar sin preguntar: único, coincidencia exacta y activo.
     * Si hay ambigüedad o está inactivo/eliminado, devuelve null.
     */
    public function coincidenciaUnica(array $evaluacion, string $tipo): ?array
    {
        $candidatos = $evaluacion['candidatos'] ?? [];
        if (count($candidatos) !== 1) {
            return null;
        }

        $candidato = $candidatos[0];
        if (($candidato['nivel'] ?? null) !== 'coincidencia') {
            return null;
        }
        if ($tipo === 'paciente' && !empty($candidato['eliminado'])) {
            return null;
        }
        if ($tipo === 'empresa' && !empty($candidato['inactiva'])) {
            return null;
        }

        return $candidato;
    }

    /** Guarda el caso en revisiones_duplicados, usando el mejor candidato. */
    public function registrarRevision(
        string $tipo,
        array $datosReporte,
        array $evaluacion,
        string $origen = 'alta_manual',
        ?string $loteId = null
    ): ?RevisionDuplicado {
        if (($evaluacion['accion'] ?? null) !== 'revision') {
            return null;
        }

        $mejor = $evaluacion['candidatos'][0];

        return RevisionDuplicado::create([
            'tipo' => $tipo,
            'origen' => $origen,
            'lote_id' => $loteId,
            'datos_reporte' => $datosReporte,
            'candidato_id' => $mejor['id'],
            'nivel' => $mejor['nivel'],
            'motivo' => $mejor['motivo'],
            'estado' => 'pendiente',
        ]);
    }

    private function ordenar(array $resultados): array
    {
        usort($resultados, function ($a, $b) {
            if ($a['nivel'] !== $b['nivel']) {
                return $a['nivel'] === 'coincidencia' ? -1 : 1;
            }

            return $b['similitud'] <=> $a['similitud'];
        });

        return $resultados;
    }
}