@extends('adminlte::page')

@section('title', 'Identidad visual')

@section('content_header')
<meta name="base-url" content="{{ url('/') }}">
<input type="hidden" name="route" value="{{ url('/') }}">
@stop

@section('content')
<div id="app">
    <identidad-visual></identidad-visual>
</div>
@stop

@section('js')
@vite('resources/js/app.js')
@stop