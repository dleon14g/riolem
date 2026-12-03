<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $reporte['titulo'] }} — Riolem</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1c1c1c; margin: 32px; }
        header { display: flex; align-items: center; gap: 12px; border-bottom: 2px solid #0e4240; padding-bottom: 12px; margin-bottom: 20px; }
        header img { height: 46px; }
        h1 { font-size: 18px; margin: 0; color: #0e4240; }
        .meta { font-size: 12px; color: #5b6b66; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { background: #e8f0ec; text-align: left; }
        th, td { border: 1px solid #c9d6d0; padding: 6px 8px; }
        tbody tr:nth-child(even) { background: #f6f9f7; }
        footer { margin-top: 20px; font-size: 11px; color: #5b6b66; }
        .vacio { text-align: center; padding: 24px; color: #5b6b66; }
        .acciones { margin-bottom: 16px; }
        .acciones button { background: #0e4240; color: #fff; border: 0; border-radius: 6px; padding: 8px 14px; font-size: 13px; cursor: pointer; }
        @media print {
            body { margin: 0; }
            .acciones { display: none; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="acciones">
        <button type="button" onclick="window.print()">Imprimir o guardar como PDF</button>
    </div>

    <header>
        <img src="{{ asset('img/riolem-logo.svg') }}" alt="Riolem">
        <div>
            <h1>{{ $reporte['titulo'] }}</h1>
            <div class="meta">
                Generado el {{ now()->format('d/m/Y H:i') }} por {{ $generadoPor }}
                @if($filtros['desde'] || $filtros['hasta'])
                    · Período:
                    {{ $filtros['desde'] ? \Illuminate\Support\Carbon::parse($filtros['desde'])->format('d/m/Y') : 'inicio' }}
                    a
                    {{ $filtros['hasta'] ? \Illuminate\Support\Carbon::parse($filtros['hasta'])->format('d/m/Y') : 'hoy' }}
                @endif
            </div>
        </div>
    </header>

    @if($reporte['filas']->isEmpty())
        <p class="vacio">No se encontraron datos con los filtros seleccionados.</p>
    @else
        <table>
            <thead>
                <tr>
                    @foreach($reporte['columnas'] as $columna)
                        <th>{{ $columna }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($reporte['filas'] as $fila)
                <tr>
                    @foreach($fila as $celda)
                        <td>{{ $celda }}</td>
                    @endforeach
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <footer>
        Riolem — Sistema de gestión del taller textil · {{ $reporte['filas']->count() }} registro(s)
    </footer>
</body>
</html>
