<?php

declare(strict_types=1);

return [
    // Supresión de grupos pequeños: no se muestran estadísticas desagregadas de grupos con menos participantes.
    // Valor por defecto; puede sobrescribirse en Configuración (system_settings.min_group_size), nunca por debajo de 3.
    'min_group_size' => 5,

    'question_types' => [
        'short_text' => 'Texto corto',
        'long_text' => 'Texto largo',
        'single_choice' => 'Selección única',
        'multiple_choice' => 'Selección múltiple',
        'dropdown' => 'Lista desplegable',
        'likert' => 'Escala Likert',
        'yes_no' => 'Sí o no',
        'course_section' => 'Selección de curso y paralelo',
    ],

    'statuses' => [
        'draft' => 'Borrador',
        'scheduled' => 'Programada',
        'active' => 'Activa',
        'closed' => 'Cerrada',
        'archived' => 'Archivada',
    ],

    'likert' => [
        1 => ['label' => 'Muy insatisfecho', 'color' => '#c62828', 'icon' => 'bi-emoji-angry'],
        2 => ['label' => 'Insatisfecho', 'color' => '#ef6c00', 'icon' => 'bi-emoji-frown'],
        3 => ['label' => 'Ni satisfecho ni insatisfecho', 'color' => '#f9a825', 'icon' => 'bi-emoji-neutral'],
        4 => ['label' => 'Satisfecho', 'color' => '#7cb342', 'icon' => 'bi-emoji-smile'],
        5 => ['label' => 'Muy satisfecho', 'color' => '#2e7d32', 'icon' => 'bi-emoji-laughing'],
    ],
    'likert_na_label' => 'No aplica / No puedo evaluarlo',

    // Semaforización (criterio interno, no estándar oficial). Configurable en system_settings.semaphore.
    'semaphore' => [
        ['min' => 90, 'label' => 'Excelente', 'color' => '#1b5e20', 'class' => 'excellent'],
        ['min' => 80, 'label' => 'Muy bueno', 'color' => '#43a047', 'class' => 'very-good'],
        ['min' => 70, 'label' => 'Bueno', 'color' => '#9e9d24', 'class' => 'good'],
        ['min' => 60, 'label' => 'Requiere mejora', 'color' => '#ef6c00', 'class' => 'improve'],
        ['min' => 0, 'label' => 'Crítico', 'color' => '#c62828', 'class' => 'critical'],
    ],

    // Clasificación administrativa de sugerencias.
    'suggestion_categories' => [
        'menu' => 'Menú y nuevos productos',
        'saludable' => 'Opciones saludables',
        'precios' => 'Precios',
        'calidad' => 'Calidad y sabor',
        'atencion' => 'Atención y rapidez',
        'filas' => 'Filas y organización',
        'higiene' => 'Higiene y limpieza',
        'infraestructura' => 'Infraestructura',
        'otro' => 'Otro',
    ],

    // Códigos semánticos estables usados por el servicio de métricas.
    'codes' => [
        'participant_group' => 'participant_group',
        'course' => 'course',
        'frequency' => 'consumption_frequency',
        'non_consumption' => 'non_consumption_reasons',
        'overall' => 'overall_satisfaction',
        'recommendation' => 'recommendation',
        'improvements' => 'improvement_areas',
        'menu_suggestions' => 'menu_suggestions',
        'additional_suggestions' => 'additional_suggestions',
    ],
];
