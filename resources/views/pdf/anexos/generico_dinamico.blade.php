<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $plantilla->codigo_formato }} - {{ $plantilla->nombre_formato }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; line-height: 1.45; }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .header td { border: 1px solid #374151; padding: 6px 8px; }
        .title-box { background-color: #f3f4f6; text-align: center; font-weight: bold; font-size: 12px; }
        .section-title { background-color: #14532d; color: #ffffff; padding: 5px 8px; font-weight: bold; font-size: 10.5px; margin-top: 12px; margin-bottom: 6px; }
        .field-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .field-table th, .field-table td { border: 1px solid #9ca3af; padding: 6px 8px; vertical-align: top; text-align: left; }
        .field-table th { background-color: #f9fafb; width: 32%; font-weight: bold; }
        .matrix-table { width: 100%; border-collapse: collapse; margin-top: 6px; margin-bottom: 10px; font-size: 9.5px; }
        .matrix-table th, .matrix-table td { border: 1px solid #9ca3af; padding: 4px 6px; text-align: left; }
        .matrix-table th { background-color: #e5e7eb; font-weight: bold; }
        .firmas { width: 100%; border-collapse: collapse; margin-top: 38px; }
        .firmas td { width: 50%; text-align: center; padding: 12px 18px; vertical-align: bottom; }
        .linea-firma { border-top: 1px solid #111827; padding-top: 4px; font-weight: bold; font-size: 10px; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width: 22%; text-align: center; font-weight: bold;">UTLVTE<br><span style="font-size: 8.5px; font-weight: normal;">Dirección de Vinculación con la Sociedad</span></td>
            <td class="title-box" style="width: 56%;">
                {{ mb_strtoupper($plantilla->nombre_formato) }}<br>
                <span style="font-size: 9.5px; font-weight: normal;">Código: {{ $plantilla->codigo_formato }} | Versión: {{ $plantilla->version }}</span>
            </td>
            <td style="width: 22%; font-size: 9px;">
                <strong>Resolución:</strong> {{ $plantilla->resolucion ?? 'N/A' }}<br>
                <strong>Fecha:</strong> {{ now()->format('d/m/Y') }}<br>
                <strong>Cód. Proy:</strong> {{ $proyecto->proyect_cod ?? $proyecto->proyect_id }}
            </td>
        </tr>
    </table>

    <div class="section-title">1. DATOS GENERALES Y CONTENIDO DEL FORMATO</div>
    <table class="field-table">
        @foreach($campos as $campo)
            @if(($campo['columna'] ?? '') !== '*')
                <tr>
                    <th>{{ $campo['etiqueta'] }}</th>
                    <td>{!! nl2br(e($campo['valor'] ?: 'No registrado')) !!}</td>
                </tr>
            @endif
        @endforeach
    </table>

    @if($datos_operativos['actividades_seguimiento']->isNotEmpty())
        <div class="section-title">2. SEGUIMIENTO DE ACTIVIDADES EJECUTADAS Y PRESUPUESTO</div>
        <table class="matrix-table">
            <thead>
                <tr>
                    <th>Actividad</th>
                    <th>Descripción de Ejecución</th>
                    <th style="width: 12%;">Horas</th>
                    <th style="width: 12%;">Avance (%)</th>
                    <th style="width: 14%;">Presupuesto ($)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($datos_operativos['actividades_seguimiento'] as $act)
                    <tr>
                        <td>{{ $act->invi_actividades->act_nombre ?? 'Actividad #' . $act->actividad_id }}</td>
                        <td>{{ $act->descripcion_ejecucion }}</td>
                        <td>{{ $act->horas_ejecutadas }}</td>
                        <td>{{ $act->porcentaje_avance }}%</td>
                        <td>${{ number_format((float)$act->presupuesto_ejecutado, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($datos_operativos['beneficiarios']->isNotEmpty())
        <div class="section-title">3. REGISTRO DE BENEFICIARIOS ATENDIDOS</div>
        <table class="matrix-table">
            <thead>
                <tr>
                    <th>Cédula</th>
                    <th>Nombres y Apellidos</th>
                    <th>Sexo</th>
                    <th>Edad</th>
                    <th>Tipo</th>
                    <th>Sector / Comunidad</th>
                </tr>
            </thead>
            <tbody>
                @foreach($datos_operativos['beneficiarios'] as $ben)
                    <tr>
                        <td>{{ $ben->cedula }}</td>
                        <td>{{ $ben->nombres_apellidos }}</td>
                        <td>{{ $ben->sexo }}</td>
                        <td>{{ $ben->edad }}</td>
                        <td>{{ $ben->tipo_beneficiario }}</td>
                        <td>{{ $ben->comunidad_sector }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table class="firmas">
        <tr>
            <td>
                <div class="linea-firma">
                    DIRECTOR(A) DEL PROYECTO<br>
                    <span style="font-weight: normal;">{{ $proyecto->proyect_cod ?? '' }}</span>
                </div>
            </td>
            <td>
                <div class="linea-firma">
                    COORDINACIÓN DE VINCULACIÓN<br>
                    <span style="font-weight: normal;">Revisado y Aprobado sin Observaciones</span>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>