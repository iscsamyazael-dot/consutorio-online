<?php

namespace App\Models\ClinicaTrabajo;

use Illuminate\Database\Eloquent\Model;

class RevisionDuplicado extends Model
{
    protected $table = 'revisiones_duplicados';

    protected $guarded = [];

    protected $casts = [
        'datos_reporte' => 'array',
        'resuelto_en' => 'datetime',
    ];
}