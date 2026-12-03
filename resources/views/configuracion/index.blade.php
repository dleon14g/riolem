@extends('layouts.app')

@section('titulo', 'Configuración')

@section('contenido')
<h1 class="h4 mb-3">Configuración</h1>

<div class="row g-3">
    {{-- Mensajería --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-send me-2"></i>Mensajería (Telegram)</h2>

                {{-- Estado de la conexión (CU-46) --}}
                @if($estado === null)
                    <div class="alert alert-secondary py-2 small">
                        <i class="bi bi-dash-circle me-1"></i>Todavía no configuraste el bot.
                    </div>
                @elseif($estado['ok'])
                    <div class="alert alert-success py-2 small">
                        <i class="bi bi-check-circle me-1"></i>Conectado correctamente con <strong>{{ $estado['bot'] }}</strong>.
                    </div>
                @else
                    <div class="alert alert-danger py-2 small">
                        <i class="bi bi-x-circle me-1"></i>{{ $estado['error'] }}
                    </div>
                @endif

                {{-- Avisos de configuración incompleta --}}
                @if($tokenCargado && blank($chatId))
                    <div class="alert alert-warning py-2 small">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Falta cargar el <strong>chat ID</strong>: sin él no se puede enviar ningún mensaje.
                    </div>
                @elseif($tokenCargado && ! $telegramActivo)
                    <div class="alert alert-warning py-2 small">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Las <strong>notificaciones automáticas están apagadas</strong>: las alertas se registran en el sistema
                        pero no se envían a Telegram. El mensaje de prueba funciona igual porque ignora este interruptor.
                        Activalo abajo y guardá.
                    </div>
                @endif

                <form method="POST" action="{{ route('configuracion.telegram') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="token" class="form-label">Token del bot</label>
                        <input type="password" id="token" name="token"
                               class="form-control @error('token') is-invalid @enderror"
                               autocomplete="off"
                               placeholder="{{ $tokenCargado ? $tokenEnmascarado.' (dejá vacío para conservarlo)' : '123456789:AA...' }}">
                        @error('token')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Se obtiene de @@BotFather y se guarda cifrado en la base de datos.</div>
                    </div>

                    <div class="mb-3">
                        <label for="chat_id" class="form-label">Chat ID de destino</label>
                        <input type="text" id="chat_id" name="chat_id" value="{{ old('chat_id', $chatId) }}"
                               class="form-control @error('chat_id') is-invalid @enderror"
                               placeholder="-1001234567890">
                        @error('chat_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Chat o grupo que recibe las alertas. El de un grupo empieza con “-”.</div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="activo" name="activo"
                               value="1" @checked(old('activo', $telegramActivo))>
                        <label class="form-check-label" for="activo">Enviar notificaciones automáticas</label>
                    </div>

                    <button type="submit" class="btn btn-riolem btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Guardar
                    </button>
                </form>

                {{-- Prueba de envío (CU-47) --}}
                <form method="POST" action="{{ route('configuracion.probar') }}" class="mt-2">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm" @disabled(! $tokenCargado)>
                        <i class="bi bi-send-check me-1"></i>Enviar mensaje de prueba
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Alertas automáticas (CU-34) --}}
    <div class="col-12 col-lg-6">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-bell me-2"></i>Alertas automáticas</h2>

                <form method="POST" action="{{ route('configuracion.alertas') }}" novalidate>
                    @csrf
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="stock" name="stock"
                               value="1" @checked(old('stock', $alertasStock))>
                        <label class="form-check-label" for="stock">Detectar insumos con stock bajo</label>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="pedidos" name="pedidos"
                               value="1" @checked(old('pedidos', $alertasPedidos))>
                        <label class="form-check-label" for="pedidos">Detectar pedidos demorados</label>
                    </div>

                    <div class="mb-3">
                        <label for="hora_revision" class="form-label">Horario de la revisión diaria</label>
                        <input type="time" id="hora_revision" name="hora_revision"
                               value="{{ old('hora_revision', $horaRevision) }}"
                               class="form-control @error('hora_revision') is-invalid @enderror" required
                               style="max-width: 160px;">
                        @error('hora_revision')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Requiere que el programador de tareas esté activo en el servidor.</div>
                    </div>

                    <button type="submit" class="btn btn-riolem btn-sm">
                        <i class="bi bi-check-lg me-1"></i>Guardar
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Notificaciones enviadas --}}
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h2 class="h6 mb-3"><i class="bi bi-clock-history me-2"></i>Últimas notificaciones enviadas</h2>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th>Mensaje</th>
                                <th class="d-none d-md-table-cell">Detalle del error</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($notificaciones as $notificacion)
                            <tr>
                                <td class="text-nowrap">{{ $notificacion->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if($notificacion->fueEnviada())
                                        <span class="badge text-bg-success">Enviada</span>
                                    @else
                                        <span class="badge text-bg-danger">Error</span>
                                    @endif
                                </td>
                                <td class="small">{{ \Illuminate\Support\Str::limit($notificacion->mensaje, 80) }}</td>
                                <td class="d-none d-md-table-cell small text-secondary">{{ $notificacion->error ?: '—' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-secondary py-4">Todavía no se envió ninguna notificación.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
