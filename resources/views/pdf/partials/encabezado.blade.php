@php
    $emp = $empresa ?? null;
    $colorP = $identidadTema['encabezado_reporte'];
    $colorT = $identidadTema['texto'];
    $categoria = $categoria ?? 'Salud ocupacional';
    $tituloSuperior = $tituloSuperior ?? 'Examen médico';
    $tituloExamen = $tituloExamen ?? 'Examen médico';
    $folioEstudio = $folioEstudio ?? ($v->folio ?? '—');
    $fechaEstudio = $fechaEstudio ?? (isset($v->fecha_valoracion) ? optional($v->fecha_valoracion)->format('d/m/Y') : '—');
    $fechaPrueba = $fechaPrueba ?? (isset($v->fecha_prueba) ? \Carbon\Carbon::parse($v->fecha_prueba)->format('d/m/Y') : null);
@endphp
<div class="enc-fijo">
    <table class="enc-tabla">
        <tr>
            <td class="enc-logo">
                @if(!empty($logoPath))
                    <img src="{{ $logoPath }}" style="max-width: 130px; max-height: 84px;" alt="Logo">
                @endif
            </td>
            <td class="enc-centro">
                <div class="enc-examen">{{ $tituloSuperior }}</div>
                <div class="enc-titulo" style="color: {{ $colorT }};">{{ $tituloExamen }}</div>
                <div class="enc-folio">
                    Folio: {{ $folioEstudio }} · Fecha: {{ $fechaEstudio }}
                    @if($fechaPrueba) · Prueba: {{ $fechaPrueba }} @endif
                </div>
            </td>
            <td class="enc-derecha">
                <div class="enc-categoria" style="color: {{ $colorP }};">{!! str_replace(' ', '<br>', e($categoria)) !!}</div>
                @if(!empty($emp?->email))
                    <div class="enc-valor">{{ $emp->email }}</div>
                @endif
            </td>
        </tr>
    </table>
    <div class="enc-linea" style="border-bottom-color: {{ $colorP }};"></div>
</div>