<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $record->record_number }} — Historia Clínica Oficial VETCO</title>
    <style>
        @page {
            size: letter portrait;
            margin: 10mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 16px;
            background: #e5e7eb;
            color: #000000;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
            font-size: 9.2pt;
            line-height: 1.3;
        }
        .print-toolbar {
            max-width: 215mm;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            background: #111827;
            color: #fff;
            padding: 10px 14px;
            border-radius: 10px;
        }
        .print-toolbar button, .print-toolbar a {
            background: #0d9488;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 7px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
        .print-toolbar a.secondary { background: #374151; }
        .sheet {
            max-width: 215mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 10mm;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.14);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7pt;
            table-layout: fixed;
        }
        th, td {
            border: 0.75pt solid #000;
            padding: 3.5pt 5pt;
            vertical-align: top;
            text-align: left;
            overflow-wrap: break-word;
        }
        thead { display: table-header-group; }
        tr, .keep-together { break-inside: avoid; page-break-inside: avoid; }
        .section-bar {
            background: #1b3b6f !important;
            color: #ffffff !important;
            font-weight: 700;
            text-align: center !important;
            text-transform: uppercase;
            font-size: 8.5pt;
            letter-spacing: 0.03em;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .subhead {
            background: #edf2f7 !important;
            font-weight: 700;
            text-align: center !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .label { font-weight: 700; }
        .center { text-align: center !important; }
        .pre { white-space: pre-wrap; min-height: 22pt; }
        .page-break-hint {
            break-before: auto;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none !important; }
            .sheet { max-width: none; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
@php
    $organMap = $record->organAssessments->pluck('status', 'system_key');
    $examMap = $record->complementaryExams->keyBy('exam_key');
@endphp

<div class="print-toolbar">
    <span><strong>{{ $record->record_number }}</strong> — Flujo automático multi-página (2 o más páginas según contenido)</span>
    <div style="display:flex; gap:8px;">
        <a href="{{ route('app.clinical.show', $record) }}" class="secondary">Volver</a>
        <button type="button" onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>
</div>

<article class="sheet">
    <!-- ENCABEZADO OFICIAL -->
    <table>
        <tr>
            <td style="width: 24%;" class="center">
                <strong style="font-size: 13pt; color: #1b3b6f;">VETCO</strong><br>
                <span style="font-size: 7.5pt;">{{ $record->clinic?->name }}</span><br>
                <span style="font-size: 7pt;">Tel: {{ $record->clinic?->phone }}</span>
            </td>
            <td style="width: 48%; vertical-align: middle;" class="center">
                <strong style="font-size: 11pt;">HISTORIA CLÍNICA VETERINARIA</strong><br>
                <span style="font-size: 8pt;">{{ $record->branch?->name }} · {{ $record->branch?->address }}</span>
            </td>
            <td style="width: 28%;">
                <span class="label">N.° Historia:</span> {{ $record->record_number }}<br>
                <span class="label">Fecha:</span> {{ $record->consultation_date->format('d/m/Y') }}<br>
                <span class="label">Peso:</span> {{ $record->patient_weight_kg ? $record->patient_weight_kg.' kg' : '—' }}
            </td>
        </tr>
    </table>

    <!-- PROPIETARIO Y PACIENTE -->
    <table class="keep-together">
        <tr>
            <th colspan="2" class="section-bar">1. Identificación del Propietario y Paciente</th>
        </tr>
        <tr>
            <th class="subhead" style="width:50%;">Datos del Propietario</th>
            <th class="subhead" style="width:50%;">Datos del Paciente</th>
        </tr>
        <tr>
            <td>
                <span class="label">Nombre:</span> {{ $record->owner?->full_name }}<br>
                <span class="label">Documento:</span> {{ $record->owner?->document_id ?: '—' }}<br>
                <span class="label">Teléfono:</span> {{ $record->owner?->phone }}<br>
                <span class="label">Correo:</span> {{ $record->owner?->email ?: '—' }}<br>
                <span class="label">Dirección:</span> {{ $record->owner?->address ?: '—' }}
            </td>
            <td>
                <span class="label">Paciente:</span> {{ $record->patient?->name }}<br>
                <span class="label">Especie / Raza:</span> {{ $record->patient?->species }} / {{ $record->patient?->breed ?: '—' }}<br>
                <span class="label">Sexo / Estado:</span> {{ $record->patient?->sex }} / {{ $record->anam_reproductive_history ?: ($record->patient?->reproductive_status ?: '—') }}<br>
                <span class="label">Nacimiento / Edad:</span> {{ $record->patient?->birth_date?->format('d/m/Y') ?: '—' }} ({{ $record->patient?->ageLabel() }})<br>
                <span class="label">Color / Capa:</span> {{ $record->patient?->color ?: '—' }}
            </td>
        </tr>
    </table>

    <!-- ANAMNÉSICOS -->
    <table class="keep-together">
        <tr><th colspan="2" class="section-bar">2. Anamnésicos</th></tr>
        <tr>
            <td style="width:50%;"><span class="label">Última Desparasitación:</span> {{ $record->anam_last_deworming ?: '—' }}</td>
            <td style="width:50%;"><span class="label">Vacunas:</span> {{ $record->anam_vaccines ?: '—' }}</td>
        </tr>
        <tr>
            <td><span class="label">Enfermedades Anteriores:</span><div class="pre">{{ $record->anam_previous_illnesses ?: '—' }}</div></td>
            <td><span class="label">Tratamientos Previos:</span><div class="pre">{{ $record->anam_previous_treatments ?: '—' }}</div></td>
        </tr>
        <tr>
            <td><span class="label">Evolución:</span><div class="pre">{{ $record->anam_evolution ?: '—' }}</div></td>
            <td><span class="label">Alimentación:</span><div class="pre">{{ $record->anam_feeding ?: '—' }}</div></td>
        </tr>
        <tr>
            <td><span class="label">Último Celo:</span> {{ $record->anam_last_heat ?: 'No aplica' }}</td>
            <td><span class="label">Último Parto:</span> {{ $record->anam_last_birth ?: 'No aplica' }}</td>
        </tr>
    </table>

    <!-- MOTIVO DE CONSULTA -->
    <table class="keep-together">
        <tr><th class="section-bar">3. Motivo de Consulta</th></tr>
        <tr><td><div class="pre">{{ $record->chief_complaint }}</div></td></tr>
    </table>

    <!-- EXAMEN CLÍNICO -->
    <table class="keep-together">
        <tr><th colspan="4" class="section-bar">4. Examen Clínico y Constantes Fisiológicas</th></tr>
        <tr>
            <td><span class="label">F. Respiratoria:</span> {{ $record->vital_fr ? $record->vital_fr.' /rpm' : '—' }}</td>
            <td><span class="label">F. Cardiaca:</span> {{ $record->vital_fc ? $record->vital_fc.' /lpm' : '—' }}</td>
            <td><span class="label">Temperatura:</span> {{ $record->vital_temp ? $record->vital_temp.' °C' : '—' }}</td>
            <td><span class="label">Pulso:</span> {{ $record->vital_pulse ?: '—' }}</td>
        </tr>
        <tr>
            <td><span class="label">T.L.C.:</span> {{ $record->vital_tlc ?: '—' }}</td>
            <td><span class="label">Nódulos Linfáticos:</span> {{ $record->vital_lymph_nodes ?: '—' }}</td>
            <td><span class="label">Mucosas:</span> {{ $record->vital_mucous_membranes ?: '—' }}</td>
            <td><span class="label">Actitud:</span> {{ $record->vital_attitude ?: '—' }} {{ $record->vital_attitude_notes ? '('.$record->vital_attitude_notes.')' : '' }}</td>
        </tr>
    </table>

    <!-- 12 ÓRGANOS Y SISTEMAS -->
    <table class="keep-together">
        <tr><th colspan="6" class="section-bar">5. Evaluación por Órganos y Sistemas (N: Normal · AN: Anormal · NE: No Examinado)</th></tr>
        @foreach(array_chunk(config('vetco.organ_systems'), 3) as $chunk)
            <tr>
                @foreach($chunk as $org)
                    <td style="width:26%;">{{ $org['number'] }}. {{ $org['label'] }}</td>
                    <td style="width:7%;" class="center"><strong>{{ $organMap[$org['key']] ?? 'NE' }}</strong></td>
                @endforeach
            </tr>
        @endforeach
        <tr>
            <td colspan="6"><span class="label">Descripción de Hallazgos:</span><div class="pre">{{ $record->organ_findings ?: 'Sin hallazgos anormales registrados.' }}</div></td>
        </tr>
    </table>

    <!-- PROBLEMAS Y DIFERENCIALES -->
    <table class="page-break-hint">
        <thead>
            <tr><th colspan="2" class="section-bar">6. Lista de Problemas y Diagnósticos Diferenciales</th></tr>
            <tr>
                <th class="subhead" style="width:50%;">Lista de Problemas</th>
                <th class="subhead" style="width:50%;">Diagnósticos Diferenciales</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->problems as $prob)
                <tr>
                    <td>{{ $prob->problem_description ?: '—' }}</td>
                    <td>{{ $prob->differential_diagnosis ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="center">Sin problemas registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- EXÁMENES COMPLEMENTARIOS -->
    <table class="keep-together">
        <tr><th colspan="3" class="section-bar">7. Exámenes Complementarios</th></tr>
        @foreach(array_chunk(config('vetco.complementary_exams'), 3) as $chunk)
            <tr>
                @foreach($chunk as $ex)
                    @php $exRow = $examMap->get($ex['key']); @endphp
                    <td style="width:33.3%;">
                        <strong>[{{ $exRow && $exRow->is_requested ? 'X' : ' ' }}]</strong> {{ $ex['label'] }}
                        @if($exRow?->notes)<br><span style="font-size:8pt;">Nota: {{ $exRow->notes }}</span>@endif
                    </td>
                @endforeach
            </tr>
        @endforeach
        <tr>
            <td colspan="3"><span class="label">Descripción de Hallazgos de Pruebas Diagnósticas:</span><div class="pre">{{ $record->diagnostic_test_findings ?: '—' }}</div></td>
        </tr>
    </table>

    <!-- DIAGNÓSTICO FINAL Y TRATAMIENTOS (fluye automáticamente a 2+ páginas si hay muchos medicamentos) -->
    <table class="keep-together">
        <tr><th class="section-bar">8. Diagnóstico Final o Confirmativo</th></tr>
        <tr><td><div class="pre">{{ $record->final_diagnosis ?: '—' }}</div></td></tr>
    </table>

    <table>
        <thead>
            <tr><th colspan="5" class="section-bar">Plan Terapéutico / Tratamientos</th></tr>
            <tr>
                <th class="subhead" style="width:24%;">Producto Base</th>
                <th class="subhead" style="width:16%;">Dosis Básica</th>
                <th class="subhead" style="width:20%;">Presentación</th>
                <th class="subhead" style="width:14%;">Vía</th>
                <th class="subhead" style="width:26%;">Frecuencia y Duración</th>
            </tr>
        </thead>
        <tbody>
            @forelse($record->treatments as $tr)
                <tr>
                    <td>{{ $tr->base_product }}</td>
                    <td>{{ $tr->basic_dosage ?: '—' }}</td>
                    <td>{{ $tr->presentation ?: '—' }}</td>
                    <td>{{ $tr->administration_route ?: '—' }}</td>
                    <td>{{ $tr->frequency_duration ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="center">Sin tratamientos registrados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <!-- ANEXOS Y NOTAS DE EVOLUCIÓN (se incluyen automáticamente fluyendo a las páginas necesarias) -->
    @if($includeNotes && $record->notes->isNotEmpty())
        <table>
            <thead>
                <tr><th colspan="3" class="section-bar">Anexos y Notas de Evolución</th></tr>
                <tr>
                    <th class="subhead" style="width:18%;">Fecha / Tipo</th>
                    <th class="subhead" style="width:20%;">Autor</th>
                    <th class="subhead" style="width:62%;">Detalle</th>
                </tr>
            </thead>
            <tbody>
                @foreach($record->notes as $note)
                    <tr>
                        <td>{{ $note->created_at?->format('d/m/Y H:i') }}<br><strong>{{ $note->typeLabel() }}</strong></td>
                        <td>{{ $note->creator?->name ?? 'Sistema' }}</td>
                        <td class="pre">@if($note->title)<strong>{{ $note->title }}</strong>{{ "\n" }}@endif{{ $note->body }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- FIRMA DEL MÉDICO RESPONSABLE -->
    <table class="keep-together">
        <tr>
            <td style="width:55%;">
                <span class="label">Médico Veterinario Responsable:</span> {{ $record->vet_name_snapshot }}<br>
                <span class="label">Matrícula / Cédula Profesional:</span> {{ $record->vet_license_snapshot }}
            </td>
            <td style="width:45%; height:44pt; vertical-align:bottom;" class="center">
                ________________________________________<br>
                <span style="font-size:8pt;">Firma del Médico Veterinario</span>
            </td>
        </tr>
    </table>
</article>
</body>
</html>
