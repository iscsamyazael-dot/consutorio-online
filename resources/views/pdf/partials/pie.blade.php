@php
    $emp = $empresa ?? null;
    $fondo = $identidadTema['pie_reporte'];
    $texto = $identidadTema['pie_reporte_texto'];
    $pieNombre = $ubicacion->nombre ?? $emp?->nombre_empresa ?? '';
    $pieDireccion = $ubicacion->direccion ?? $emp?->direccion ?? '';
    $pieTelefono = $ubicacion->telefono ?? $emp?->telefono ?? '';
    $pieEmail = $emp?->email ?? '';
    $pieContacto = collect([$pieTelefono ? 'Tel: ' . $pieTelefono : null, $pieEmail ?: null])
        ->filter()
        ->implode(' · ');
@endphp
<div class="pie-fijo" style="background: {{ $fondo }}; color: {{ $texto }}; text-align: center; font-size: 9pt;">
    <div class="pie-nombre">{{ $pieNombre }}</div>
    <div>{{ $pieDireccion }}</div>
    <div>{{ $pieContacto }}</div>
</div>