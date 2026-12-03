@extends('layouts.app')

@section('titulo', 'Modificar insumo')

@section('contenido')
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('insumos.index') }}">Stock e insumos</a></li>
        <li class="breadcrumb-item active" aria-current="page">{{ $insumo->nombre }}</li>
    </ol>
</nav>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <h1 class="h5 mb-4">Modificar insumo</h1>
        <form method="POST" action="{{ route('insumos.update', $insumo) }}" novalidate>
            @csrf
            @method('PUT')
            @include('insumos._form')
        </form>
    </div>
</div>
@endsection
