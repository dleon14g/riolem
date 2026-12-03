@extends('layouts.app')

@section('titulo', 'Modificar pedido #'.$pedido->id)

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('pedidos.index') }}">Pedidos</a></li>
        <li class="breadcrumb-item"><a href="{{ route('pedidos.show', $pedido) }}">Pedido #{{ $pedido->id }}</a></li>
        <li class="breadcrumb-item active" aria-current="page">Modificar</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Modificar pedido #{{ $pedido->id }}</h1>
        <form method="POST" action="{{ route('pedidos.update', $pedido) }}" novalidate>
            @csrf
            @method('PUT')
            @include('pedidos._form')
        </form>
    </div>
</div>
@endsection
