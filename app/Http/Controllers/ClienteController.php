<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gestión de clientes del taller (CU-06, CU-07, CU-08).
 * Acceso para administrador y responsable mediante middleware 'rol'.
 */
class ClienteController extends Controller
{
    /**
     * Listado y búsqueda de clientes (CU-08).
     */
    public function index(Request $request): View
    {
        $busqueda = $request->string('q')->trim()->toString();

        $clientes = Cliente::query()
            ->buscar($busqueda)
            ->orderBy('apellido')
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('clientes.index', compact('clientes', 'busqueda'));
    }

    /**
     * Formulario de alta de cliente (CU-06).
     */
    public function create(): View
    {
        return view('clientes.create');
    }

    /**
     * Registra un nuevo cliente (CU-06).
     */
    public function store(ClienteRequest $request): RedirectResponse
    {
        Cliente::create($request->validated());

        return redirect()
            ->route('clientes.index')
            ->with('estado', 'El cliente fue registrado correctamente.');
    }

    /**
     * Detalle de un cliente (CU-08).
     */
    public function show(Cliente $cliente): View
    {
        return view('clientes.show', compact('cliente'));
    }

    /**
     * Formulario de edición de cliente (CU-07).
     */
    public function edit(Cliente $cliente): View
    {
        return view('clientes.edit', compact('cliente'));
    }

    /**
     * Actualiza los datos de un cliente (CU-07).
     */
    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return redirect()
            ->route('clientes.index')
            ->with('estado', 'El cliente fue modificado correctamente.');
    }
}
