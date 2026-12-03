@extends('layouts.app')

@section('titulo', 'Modificar cliente')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}">Clientes</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $cliente->nombreCompleto() }}</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Modificar cliente</h1>
        <form method="POST" action="{{ route('clientes.update', $cliente) }}" novalidate>
            @csrf
            @method('PUT')
            @include('clientes._form')
        </form>
    </div>
</div>
@endsection
