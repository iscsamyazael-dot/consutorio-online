<?php

namespace App\Models\ClinicaTrabajo;

use Illuminate\Database\Eloquent\Model;

class MedicoFirma extends Model
{
    protected $table = 'medico_firmas';

    public $timestamps = false;

    protected $fillable = [
        'medico_id', 'tipo', 'imagen_ruta', 'llave_publica', 'algoritmo', 'activo', 'revocado_at',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];
}