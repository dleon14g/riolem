<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', 'Riolem') — {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('img/riolem-logo.svg') }}">
    <link rel="alternate icon" sizes="48x48" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        /* Paleta Riolem: verdes del logo */
        body { background-color: #f3f7f5; }
        .navbar-riolem { background-color: #0e4240; }
        .btn-riolem { background-color: #0e4240; color: #fff; }
        .btn-riolem:hover, .btn-riolem:focus { background-color: #17635a; color: #fff; }
        a { color: #17635a; }
        .breadcrumb a { text-decoration: none; }
        .pagination { --bs-pagination-color: #17635a; --bs-pagination-active-bg: #0e4240; --bs-pagination-active-border-color: #0e4240; }
        .form-control:focus, .form-select:focus { border-color: #7ab594; box-shadow: 0 0 0 .25rem rgba(122, 181, 148, .25); }
    </style>
    @stack('estilos')
</head>
<body>
@auth
<nav class="navbar navbar-expand-lg navbar-dark navbar-riolem">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('panel') }}">
            <img src="{{ asset('img/riolem-logo.svg') }}" alt="" height="30">Riolem
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuPrincipal"
                aria-controls="menuPrincipal" aria-expanded="false" aria-label="Abrir menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('panel')) active @endif" href="{{ route('panel') }}">
                        <i class="bi bi-house me-1"></i>Panel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('pedidos.*') || request()->routeIs('tiposPrenda.*')) active @endif" href="{{ route('pedidos.index') }}">
                        <i class="bi bi-box-seam me-1"></i>Pedidos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('produccion.*')) active @endif" href="{{ route('produccion.index') }}">
                        <i class="bi bi-gear-wide-connected me-1"></i>Producción
                    </a>
                </li>
                @if(auth()->user()->esAdministrador() || auth()->user()->esResponsable())
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('entregas.*')) active @endif" href="{{ route('entregas.index') }}">
                        <i class="bi bi-bag-check me-1"></i>Entregas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('agenda.*')) active @endif" href="{{ route('agenda.index') }}">
                        <i class="bi bi-calendar-check me-1"></i>Agenda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('insumos.*')) active @endif" href="{{ route('insumos.index') }}">
                        <i class="bi bi-boxes me-1"></i>Stock
                    </a>
                </li>
                @php $alertasActivas = \App\Models\Alerta::activas()->count(); @endphp
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('alertas.*')) active @endif" href="{{ route('alertas.index') }}">
                        <i class="bi bi-bell me-1"></i>Alertas
                        @if($alertasActivas > 0)
                            <span class="badge text-bg-danger">{{ $alertasActivas }}</span>
                        @endif
                    </a>
                </li>
                @endif
                @if(auth()->user()->esAdministrador() || auth()->user()->esResponsable())
                <li class="nav-item">
                    <a class="nav-link @if(request()->routeIs('clientes.*')) active @endif" href="{{ route('clientes.index') }}">
                        <i class="bi bi-people me-1"></i>Clientes
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle @if(request()->routeIs('reportes.*') || request()->routeIs('usuarios.*') || request()->routeIs('roles.*') || request()->routeIs('configuracion.*') || request()->routeIs('tiposPrenda.*')) active @endif"
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-three-dots me-1"></i>Más
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="{{ route('reportes.index') }}">
                                <i class="bi bi-file-earmark-bar-graph me-2"></i>Reportes
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('reportes.estadisticas') }}">
                                <i class="bi bi-graph-up me-2"></i>Estadísticas
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('tiposPrenda.index') }}">
                                <i class="bi bi-tags me-2"></i>Tipos de prenda
                            </a>
                        </li>
                        @if(auth()->user()->esAdministrador())
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('usuarios.index') }}">
                                <i class="bi bi-person-gear me-2"></i>Usuarios
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('roles.index') }}">
                                <i class="bi bi-shield-lock me-2"></i>Roles y permisos
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('configuracion.index') }}">
                                <i class="bi bi-sliders me-2"></i>Configuración
                            </a>
                        </li>
                        @endif
                    </ul>
                </li>
                @endif
            </ul>
            <div class="d-lg-flex align-items-lg-center">
                <a href="{{ route('perfil.show') }}" class="navbar-text me-lg-3 d-block text-decoration-none"
                   title="Mi perfil y cambio de contraseña">
                    <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->nombreCompleto() }}
                    <span class="badge text-bg-light ms-1">{{ auth()->user()->etiquetaRol() }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="mt-2 mt-lg-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </div>
</nav>
@endauth

<main class="container py-4">
    @if(session('estado'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('estado') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif

    @foreach(['usuario', 'pedido', 'general'] as $claveError)
        @if($errors->has($claveError))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                {{ $errors->first($claveError) }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        @endif
    @endforeach

    @yield('contenido')
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
