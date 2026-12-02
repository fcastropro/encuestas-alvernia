<?php

declare(strict_types=1);

/*
 * Catálogo de permisos. Los marcados como "sensitive" solo pueden pertenecer al rol SuperAdministrador.
 * El seeder RolesPermissionsSeeder sincroniza este catálogo con la base de datos de forma idempotente.
 */
return [
    'roles' => [
        'superadmin' => [
            'name' => 'SuperAdministrador',
            'description' => 'Acceso total al sistema, usuarios, configuración y auditoría.',
            'all' => true,
        ],
        'admin' => [
            'name' => 'Administrador',
            'description' => 'Gestión de encuestas, estadísticas y reportes según permisos asignados.',
            'permissions' => [
                'dashboard.view', 'surveys.view', 'surveys.manage', 'surveys.publish', 'catalog.manage',
                'responses.view', 'responses.view_detail', 'suggestions.view', 'suggestions.manage',
                'statistics.view', 'reports.export', 'qr.manage',
            ],
        ],
    ],
    'permissions' => [
        'dashboard.view' => ['name' => 'Ver dashboard', 'module' => 'Dashboard'],
        'surveys.view' => ['name' => 'Ver encuestas', 'module' => 'Encuestas'],
        'surveys.manage' => ['name' => 'Crear y editar encuestas, secciones y preguntas', 'module' => 'Encuestas'],
        'surveys.publish' => ['name' => 'Publicar, cerrar, archivar y versionar encuestas', 'module' => 'Encuestas'],
        'catalog.manage' => ['name' => 'Gestionar períodos, cursos y paralelos', 'module' => 'Cursos y paralelos'],
        'responses.view' => ['name' => 'Ver listado de respuestas', 'module' => 'Respuestas'],
        'responses.view_detail' => ['name' => 'Ver detalle de respuestas individuales', 'module' => 'Respuestas'],
        'suggestions.view' => ['name' => 'Ver sugerencias', 'module' => 'Sugerencias'],
        'suggestions.manage' => ['name' => 'Revisar y clasificar sugerencias', 'module' => 'Sugerencias'],
        'statistics.view' => ['name' => 'Ver estadísticas', 'module' => 'Estadísticas'],
        'reports.export' => ['name' => 'Generar reportes PDF y Excel', 'module' => 'Reportes'],
        'qr.manage' => ['name' => 'Generar códigos QR y afiches', 'module' => 'Códigos QR'],
        'users.manage' => ['name' => 'Gestionar administradores y roles', 'module' => 'Administradores', 'sensitive' => true],
        'settings.manage' => ['name' => 'Modificar configuración institucional', 'module' => 'Configuración', 'sensitive' => true],
        'audit.view' => ['name' => 'Consultar auditoría', 'module' => 'Auditoría', 'sensitive' => true],
    ],
];
