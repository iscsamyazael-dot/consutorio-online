<?php

namespace App\Models\ClinicaTrabajo;

use Illuminate\Database\Eloquent\Model;
use App\Models\ClinicaTrabajo\ValoracionEspirometria;

class EspirometriaBorrador extends Model
{
    protected $table = 'espirometria_borradores';

    protected $fillable = [
        'lote_id',
        'archivo_nombre',
        'estado',
        'error_mensaje',
        'paciente_id',
        'empresa_cliente_id',
        'duplicados',
        'datos_ia',
        'datos_revisados',
        'valoracion_id',
    ];

    protected $casts = [
        'duplicados' => 'array',
        'datos_ia' => 'array',
        'datos_revisados' => 'array',
    ];

    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_EN_REVISION = 'en_revision';
    public const ESTADO_GUARDADO = 'guardado';
    public const ESTADO_DESCARTADO = 'descartado';
    public const ESTADO_ERROR = 'error';

    public function valoracion()
    {
        return $this->belongsTo(ValoracionEspirometria::class, 'valoracion_id');
    }
    }