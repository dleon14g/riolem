@extends('layouts.app')

@section('titulo', 'Nuevo pedido')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">Pedidos</a></li>
        <li class="breadcrumb-item active" aria-current="page">Nuevo pedido</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Registrar pedido</h1>
        <form method="POST" action="{{ route('pedidos.store') }}" novalidate>
            @csrf
            @include('pedidos._form')
        </form>
    </div>
</div>
@endsection
