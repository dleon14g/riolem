@extends('layouts.app')

@section('titulo', 'Nuevo usuario')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('usuarios.index') }}">Usuarios</a></li>
        <li class="breadcrumb-item active" aria-current="page">Nuevo usuario</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Registrar usuario</h1>
        <form method="POST" action="{{ route('usuarios.store') }}" novalidate>
            @csrf
            @include('usuarios._form')
        </form>
    </div>
</div>
@endsection
