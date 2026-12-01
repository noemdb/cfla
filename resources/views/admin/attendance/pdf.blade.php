<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=8">
    <title>Formato de Asistencia {{ $pescolar->name ?? '' }}</title>
    <style type="text/css" media="print">
        div.page { page-break-after: always; page-break-inside: avoid; }
        .title { font-weight: bold; font-size: 14px; }
        footer { position: fixed; top: -60px; left: 0px; right: 0px; height: 50px; }
    </style>
    <style>
        body { font-family: DejaVu Sans, sans-serif; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; }
        table.inner th, table.inner td { border: 1px solid #999; padding: 3px 4px; }
        .title { font-size: 0.9rem; font-weight: bold; }
        .meta { font-size: 0.75rem; }
        .small { font-size: 0.6rem; }
        .muted { color: #777; }
        .logo { width: 70px; height: 70px; }
        .header-cell { font-size: 0.8rem; font-weight: bold; }
        .day-cell { font-size: 0.7rem; }
        .label-cell { font-size: 0.6rem; }
        .data-cell { font-size: 0.6rem; text-align: center; }
        .left-border { border-left-style: solid; border-left-width: 1px; border-left-color: #ccc; }
        .right-border { border-right-style: solid; border-right-width: 1px; border-right-color: #ccc; }
        .grey { background-color: #e1e1e1; color: #000; }
        .white { background-color: #fff; }
        .signature { font-size: 0.6rem; }
        .foot { font-size: 7px; color: #777; }
    </style>
</head>
<body>
    {{-- Membrete --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="font-size:0.8rem;margin-bottom:0.2rem; padding-bottom:0.2rem;">
        <thead>
            <tr>
                <th scope="row" width="70px">
                    <img class="logo" src="{{ public_path('image/avatar/uecfla.jpg') }}" alt="">
                </th>
                <th>
                    <div class="title">REPÚBLICA BOLIVARIANA DE VENEZUELA</div>
                    <div class="title">MINISTERIO DEL PODER POPULAR PARA LA EDUCACIÓN</div>
                    <div class="title">{{ $institucion->name ?? 'UNIDAD EDUCATIVA COLEGIO FRAY LUIS AMIGÓ' }}</div>
                    <div class="muted"><b>Dirección de Administración</b></div>
                </th>
                <th scope="row" width="70px">
                    <img class="logo" src="{{ public_path('image/avatar/amigoniano.png') }}" alt="">
                </th>
            </tr>
        </thead>
    </table>

    <hr>

    {{-- Título --}}
    <div class="title">
        Formato de Asistencias.
        @if ($cargo) <span style="float: right;font-size:0.7rem;font-weight: bold;"> &nbsp; Cargo: {{ $cargo->name }}</span> @endif
        @if ($schedule) <span style="float: right;font-size:0.7rem;font-weight: bold;"> &nbsp; Horario: {{ $schedule->name }} ||</span> @endif
        <br>
        <span class="meta">
            PERIODO ACADÉMICO {{ $pescolar->name ?? '' }} ||
            Fecha inicial: {{ \Carbon\Carbon::parse($finicial)->format('d-m-Y') }} ||
            Fecha Final: {{ \Carbon\Carbon::parse($ffinal)->format('d-m-Y') }}
        </span>
    </div>

    <hr>

    {{-- Matriz --}}
    <table class="inner" width="100%" style="font-size:0.6rem;margin-bottom:0rem; padding-bottom:0rem;">
        <thead>
            <tr align="left">
                <th colspan="2">&nbsp;</th>
                <th colspan="{{ count($dates) * 2 }}" align="center">DIAS</th>
            </tr>
            <tr align="left" class="grey">
                <td class="white">&nbsp;</td>
                <th class="white">&nbsp;</th>
                @foreach ($dates as $date)
                    <th colspan="2" align="center" class="day-cell">
                        {{ $date->translatedFormat('l') }}<br>
                        <small>[{{ $date->format('d-m-Y') }}]</small>
                    </th>
                @endforeach
            </tr>
            <tr>
                <th align="left">Nº</th>
                <th align="left">APELLIDO Y NOMBRE</th>
                @foreach ($dates as $date)
                    <th align="center" class="left-border">H.ENT</th>
                    <th align="center" class="right-border">H.SAL</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td scope="row" style="width:15rem !important;">
                        @if ($row['worker']->profile)
                            {{ trim($row['worker']->profile->lastname.' '.$row['worker']->profile->firstname) }}
                        @else
                            {{ $row['worker']->username }}
                        @endif
                    </td>
                    @foreach ($dates as $date)
                        <td align="center" class="left-border data-cell">{{ $row['byDate'][$date->format('Y-m-d')]['in'] ?? '' }}</td>
                        <td align="center" class="right-border data-cell">{{ $row['byDate'][$date->format('Y-m-d')]['out'] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($dates) * 2 + 2 }}" align="center">No se encontraron datos</td></tr>
            @endforelse

            @if ($absent)
                <tr><th colspan="{{ count($dates) * 2 + 2 }}" align="center" style="padding-top:1rem">Ausentes</th></tr>
                @foreach ($absent as $worker)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td scope="row" style="width:15rem !important;">{{ $worker->fullname ?? $worker->username }}</td>
                        @for ($i = 0; $i < count($dates) * 2; $i++) <td></td> @endfor
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>

    <hr>

    {{-- Firma y sello --}}
    <table width="100%" style="font-size:0.6rem;margin-bottom:0.2rem; padding-bottom:0rem;">
        <tr>
            <td align="center">
                <br>
                <span class="muted">{{ $autoridad->fullname ?? '' }}</span><br>
                <span class="muted">{{ $autoridad->position ?? '' }}</span>
            </td>
            <td class="muted" align="right">Sello de la Institución</td>
        </tr>
    </table>

    <footer class="foot">
        Elaborado por: {{ auth()->user()?->fullname ?? auth()->user()?->username ?? 'Administrador del Sistema' }}
        <hr>
        <span>
            AV. LA PAZ CON AV. CEDEÑO FRENTE A LA PLAZA JUAN JOSE DE MAYA. SAN FELIPE ESTADO YARACUY. VENEZUELA<br>
            Teléfonos: 0424-5891682 / 0414-5442298. Correo electrónico: frayluisamigoyara@hotmail.com
        </span>
    </footer>

    @if ($notes)
        <div class="page" style="page-break-after: always;"></div>
        <div style="font-size:0.8rem;font-weight:bold;">Permisos y observaciones (informativo)</div>
        <table class="inner" style="font-size:0.6rem;">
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
</body>
</html>
