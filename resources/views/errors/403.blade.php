@extends('errors.layout')
@section('code', '403')
@section('title', 'Acceso restringido')
@section('message', $exception->getMessage() ?: 'No tienes permisos para acceder a esta sección o realizar esta acción.')
