@extends('layouts.app')

@section('titulo', 'Nuevo cliente')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('clientes.index') }}">Clientes</a></li>
        <li class="breadcrumb-item active" aria-current="page">Nuevo cliente</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Registrar cliente</h1>
        <form method="POST" action="{{ route('clientes.store') }}" novalidate>
            @csrf
            @include('clientes._form')
        </form>
    </div>
</div>
@endsection
