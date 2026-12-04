@extends('adminlte::page')

@section('title', 'Revisión de lote de espirometría')

@section('content_header')
    <h1>
        <i class="fas fa-layer-group mr-2 text-primary"></i>
        Revisión de lote de espirometría
    </h1>
@stop

@section('content')
    <div id="app">
        <revision-lote-espirometria lote-id="{{ $loteId }}"></revision-lote-espirometria>
    </div>
@stop

@push('css')
    <style>
        #app {
            padding: 0;
        }
    </style>
@endpush

@push('js')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@endpush