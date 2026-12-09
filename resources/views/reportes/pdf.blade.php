<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $reporte['titulo'] }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .marca { border-bottom: 2px solid #0879B9; padding-bottom: 8px; margin-bottom: 14px; }
        .marca strong { font-size: 15px; color: #0879B9; }
        .marca span { color: #64748b; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #475569; margin: 0 0 10px; }
        .filtros { margin: 0 0 12px; padding: 6px 8px; background: #f1f5f9; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #0879B9; color: #fff; text-align: left; padding: 5px 6px; font-size: 9px; }
        td { padding: 4px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .grafica { margin: 12px 0; page-break-inside: avoid; }
        .grafica h2 { font-size: 12px; }
        .grafica td { background: #fff; }
        .barra { height: 9px; }
        .vacio { padding: 18px; text-align: center; color: #64748b; }
    </style>
</head>
<body>
    <div class="marca">
        <strong>Magnus Academy</strong>
        <span>&nbsp;· Tutorías de becados</span>
    </div>
    <h1>{{ $reporte['titulo'] }}</h1>
    <p class="meta">Generado el {{ $generado }}@if ($alcance) · {{ $alcance }}@endif</p>
    @if (count($reporte['filtros']))
        <div class="filtros">
            <strong>Filtros aplicados:</strong>
            @foreach ($reporte['filtros'] as $nombre => $valor)
                {{ $nombre }}: {{ $valor }}@if (! $loop->last); @endif
            @endforeach
        </div>
    @endif
    @foreach ($reporte['graficas'] ?? [] as $grafica)
        <div class="grafica">
            <h2>{{ $grafica['titulo'] }}</h2>
            <table>
                @forelse ($grafica['barras'] as $barra)
                    <tr>
                        <td style="width: 35%">{{ $barra['nombre'] }}</td>
                        <td style="width: 55%"><div class="barra" style="width: {{ $barra['ancho'] }}%; background-color: {{ $barra['color'] }}"></div></td>
                        <td style="width: 10%; text-align: right">{{ $barra['total'] }}</td>
                    </tr>
                @empty
                    <tr><td> Todavía no hay datos.</td></tr>
                @endforelse
            </table>
        </div>
    @endforeach
    <table>
        <thead>
            <tr>@foreach ($reporte['columnas'] as $columna)<th>{{ $columna }}</th>@endforeach</tr>
        </thead>
        <tbody>
            @forelse ($reporte['filas'] as $fila)
                <tr>@foreach ($fila as $celda)<td>{{ $celda }}</td>@endforeach</tr>
            @empty
                <tr><td class="vacio" colspan="{{ count($reporte['columnas']) }}">No hay datos para estos filtros.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
