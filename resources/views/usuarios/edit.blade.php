@extends('layouts.app')

@section('titulo', 'Modificar usuario')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('usuarios.index') }}">Usuarios</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $usuario->nombreCompleto() }}</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Modificar usuario</h1>
        <form method="POST" action="{{ route('usuarios.update', $usuario) }}" novalidate>
            @csrf
            @method('PUT')
            @include('usuarios._form')
        </form>
    </div>
</div>
@endsection
