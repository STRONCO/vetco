<?php

return [
    'default_timezone' => env('APP_TIMEZONE', 'America/Mexico_City'),
    'default_country_code' => '52',
    'default_currency' => 'MXN',

    'themes' => [
        'dark' => ['label' => 'Oscuro', 'beta' => false],
        'light' => ['label' => 'Claro', 'beta' => false],
    ],

    'default_accent' => '#3b82f6',

    'accent_presets' => [
        '#3b82f6' => 'Azul',
        '#6366f1' => 'Índigo',
        '#8b5cf6' => 'Morado',
        '#ec4899' => 'Rosa',
        '#ef4444' => 'Rojo',
        '#f97316' => 'Naranja',
        '#10b981' => 'Verde',
        '#14b8a6' => 'Turquesa',
    ],

    'organ_systems' => [
        ['key' => 'estadoGeneral', 'number' => 1, 'label' => 'Estado general y Condición Corporal'],
        ['key' => 'hidratacion', 'number' => 2, 'label' => 'Estado de Hidratación'],
        ['key' => 'tegumentario', 'number' => 3, 'label' => 'Sistema Tegumentario'],
        ['key' => 'ojos', 'number' => 4, 'label' => 'Ojos'],
        ['key' => 'oidos', 'number' => 5, 'label' => 'Oídos'],
        ['key' => 'nariz', 'number' => 6, 'label' => 'Nariz'],
        ['key' => 'digestivo', 'number' => 7, 'label' => 'Sistema Digestivo'],
        ['key' => 'respiratorio', 'number' => 8, 'label' => 'S. Respiratorio'],
        ['key' => 'nervioso', 'number' => 9, 'label' => 'S. Nervioso'],
        ['key' => 'musculoesqueletico', 'number' => 10, 'label' => 'S. Musculoesquelético'],
        ['key' => 'cardiovascular', 'number' => 11, 'label' => 'S. Cardiovascular'],
        ['key' => 'genitourinario', 'number' => 12, 'label' => 'S. Genitourinario'],
    ],

    'complementary_exams' => [
        ['key' => 'quimicaSanguinea', 'label' => 'Química Sanguínea'],
        ['key' => 'coprologico', 'label' => 'Coprológico'],
        ['key' => 'coproscopico', 'label' => 'Coproscópico'],
        ['key' => 'rayosX', 'label' => 'Rayos X'],
        ['key' => 'endoscopia', 'label' => 'Endoscopia'],
        ['key' => 'cultivos', 'label' => 'Cultivos'],
        ['key' => 'ecografia', 'label' => 'Ecografía'],
        ['key' => 'ecg', 'label' => 'ECG'],
        ['key' => 'antibiograma', 'label' => 'Antibiograma'],
        ['key' => 'cuadroHematico', 'label' => 'Cuadro Hemático'],
        ['key' => 'eeg', 'label' => 'EEG'],
        ['key' => 'biopsia', 'label' => 'Biopsia'],
        ['key' => 'frotisPiel', 'label' => 'Frotis (raspado piel)'],
        ['key' => 'parcialOrina', 'label' => 'Parcial de Orina'],
        ['key' => 'otros', 'label' => 'Otros'],
    ],

    'default_appointment_types' => [
        ['name' => 'Consulta general', 'duration' => 30, 'color' => '#2dd4bf'],
        ['name' => 'Control post-tratamiento', 'duration' => 20, 'color' => '#60a5fa'],
        ['name' => 'Vacunación', 'duration' => 20, 'color' => '#34d399'],
        ['name' => 'Desparasitación', 'duration' => 15, 'color' => '#a78bfa'],
        ['name' => 'Cirugía / Procedimiento', 'duration' => 60, 'color' => '#fb7185'],
        ['name' => 'Urgencia', 'duration' => 45, 'color' => '#f87171'],
        ['name' => 'Profilaxis / Estética médica', 'duration' => 60, 'color' => '#fbbf24'],
    ],

    'default_whatsapp_template' => 'Hola {propietario}, te recordamos la cita veterinaria de {paciente} en {clinica} el {fecha} a las {hora} ({motivo}) con {medico}. Agrega la cita a tu Google Calendar aquí: {calendarLink}. Tel: {telefonoClinica}.',
];
