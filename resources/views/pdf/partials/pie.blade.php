@php
    $emp = $empresa ?? null;
    $fondo = $identidadTema['primario_boton'];
    $texto = $identidadTema['texto_sobre_primario'];
@endphp
<div class="pie-fijo" style="background: {{ $fondo }}; color: {{ $texto }};">
    {{ $ubicacion->nombre ?? $emp?->nombre_empresa ?? '' }}
    · {{ $ubicacion->direccion ?? $emp?->direccion ?? '' }}
    · Tel: {{ $ubicacion->telefono ?? $emp?->telefono ?? '' }}
    @if(!empty($emp?->email)) · {{ $emp->email }} @endif
    <br>
    <span class="pie-legal">Documento generado como apoyo clínico. No sustituye el criterio ni la firma del médico tratante.</span>
</div>