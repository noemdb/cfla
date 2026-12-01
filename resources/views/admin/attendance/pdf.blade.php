<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Formato de asistencia</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #999; padding: 3px 4px; }
        th { background: #eee; }
        .membrete { font-weight: bold; font-size: 10px; text-align: center; line-height: 1.3; }
        .title { font-size: 11px; font-weight: bold; }
        .section { margin-top: 10px; font-weight: bold; }
        .meta { font-size: 8px; }
        .small { font-size: 7px; }
    </style>
</head>
<body>
    <div class="membrete">
        REPÚBLICA BOLIVARIANA DE VENEZUELA<br>
        MINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN<br>
        {{ $institucion->name ?? 'U.E. FRAY LUIS AMIGO' }}<br>
        <span class="small">DIRECCIÓN DE ADMINISTRACIÓN</span>
    </div>
    <hr>

    <div class="title">
        FORMATO DE ASISTENCIAS
        @if ($cargo) <span style="float: right;">CARGO: {{ $cargo->name }}</span> @endif
        @if ($schedule) <span style="float: right;">HORARIO: {{ $schedule->name }} &nbsp;||&nbsp;</span> @endif
    </div>
    <div class="meta">
        PERIODO ACADÉMICO {{ session('pescolar_name') ?? '' }} ||
        FECHA INICIAL: {{ \Carbon\Carbon::parse($finicial)->format('d-m-Y') }} ||
        FECHA FINAL: {{ \Carbon\Carbon::parse($ffinal)->format('d-m-Y') }}
    </div>
    <hr>

    <table>
        <thead>
            <tr>
                <th colspan="2">&nbsp;</th>
                <th colspan="{{ count($dates) * 2 }}" style="text-align: center;">DÍAS</th>
            </tr>
            <tr>
                <th>&nbsp;</th>
                <th>&nbsp;</th>
                @foreach ($dates as $date)
                    <th colspan="2" style="text-align: center;">
                        {{ $date->translatedFormat('l') }}<br>
                        <span class="small">[{{ $date->format('d-m-Y') }}]</span>
                    </th>
                @endforeach
            </tr>
            <tr>
                <th>Nº</th>
                <th>APELLIDO Y NOMBRE</th>
                @foreach ($dates as $date)
                    <th>H.ENT</th>
                    <th>H.SAL</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        @if ($row['worker']->profile)
                            {{ trim($row['worker']->profile->lastname.', '.$row['worker']->profile->firstname) }}
                        @else
                            {{ $row['worker']->username }}
                        @endif
                    </td>
                    @foreach ($dates as $date)
                        <td>{{ $row['byDate'][$date->format('Y-m-d')]['in'] ?? '--:--' }}</td>
                        <td>{{ $row['byDate'][$date->format('Y-m-d')]['out'] ?? '--:--' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($dates) * 2 + 2 }}" style="text-align: center;">No se encontraron datos</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($absent)
        <div class="section">AUSENTES</div>
        <table>
            <thead><tr><th>Nº</th><th>APELLIDO Y NOMBRE</th></tr></thead>
            <tbody>
                @foreach ($absent as $worker)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $worker->fullname ?? $worker->username }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if ($notes)
        <div class="section">PERMISOS Y OBSERVACIONES (INFORMATIVO)</div>
        <table>
            <thead><tr><th>TRABAJADOR</th><th>FECHA</th><th>TIPO</th><th>DESCRIPCIÓN</th></tr></thead>
            <tbody>
                @foreach ($notes as $note)
                    <tr>
                        <td>{{ $note->worker?->username }}</td>
                        <td>{{ $note->date->format('d-m-Y') }}</td>
                        <td>{{ $note->type }}</td>
                        <td>{{ $note->description }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <hr>
    <div class="small">
        ELABORADO POR: {{ auth()->user()?->fullname ?? auth()->user()?->username }}<br>
        AV. LA PAZ CON AV. CEDEÑO, SAN FELIPE, ESTADO YARACUY, VENEZUELA
    </div>
</body>
</html>
