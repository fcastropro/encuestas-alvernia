<?php

declare(strict_types=1);

use App\Controllers\Admin;
use App\Controllers\Auth;
use App\Controllers\Public as Pub;
use App\Core\Router;

return static function (Router $r): void {
    // ---------------------------------------------------------------- Público
    $r->get('/', [Pub\HomeController::class, 'index']);
    $r->get('/privacidad', [Pub\HomeController::class, 'privacy']);
    $r->get('/encuesta/gracias', [Pub\SurveyController::class, 'thanks']);
    $r->get('/encuesta/{slug:[a-z0-9-]+}', [Pub\SurveyController::class, 'show']);
    $r->post('/encuesta/{slug:[a-z0-9-]+}/enviar', [Pub\SurveyController::class, 'submit']);

    // ---------------------------------------------------------------- Autenticación
    $r->get('/admin', [Auth\LoginController::class, 'home']);
    $r->get('/admin/login', [Auth\LoginController::class, 'show'], ['guest']);
    $r->post('/admin/login', [Auth\LoginController::class, 'login'], ['guest']);
    $r->post('/admin/logout', [Auth\LoginController::class, 'logout'], ['auth']);
    $r->get('/admin/cambiar-contrasena', [Auth\PasswordController::class, 'show'], ['auth']);
    $r->post('/admin/cambiar-contrasena', [Auth\PasswordController::class, 'update'], ['auth']);

    // ---------------------------------------------------------------- Administración
    $r->group('/admin', ['auth', 'password.changed'], static function (Router $r): void {
        $r->get('/dashboard', [Admin\DashboardController::class, 'index'], ['perm:dashboard.view']);
        $r->get('/perfil', [Admin\ProfileController::class, 'show']);

        // Encuestas
        $r->get('/encuestas', [Admin\SurveyController::class, 'index'], ['perm:surveys.view']);
        $r->get('/encuestas/crear', [Admin\SurveyController::class, 'create'], ['perm:surveys.manage']);
        $r->post('/encuestas', [Admin\SurveyController::class, 'store'], ['perm:surveys.manage']);
        $r->get('/encuestas/{id:\d+}', [Admin\SurveyController::class, 'show'], ['perm:surveys.view']);
        $r->get('/encuestas/{id:\d+}/editar', [Admin\SurveyController::class, 'edit'], ['perm:surveys.manage']);
        $r->put('/encuestas/{id:\d+}', [Admin\SurveyController::class, 'update'], ['perm:surveys.manage']);
        $r->delete('/encuestas/{id:\d+}', [Admin\SurveyController::class, 'destroy'], ['perm:surveys.manage']);
        $r->post('/encuestas/{id:\d+}/duplicar', [Admin\SurveyController::class, 'duplicate'], ['perm:surveys.manage']);
        $r->post('/encuestas/{id:\d+}/estado', [Admin\SurveyController::class, 'changeStatus'], ['perm:surveys.publish']);
        $r->post('/encuestas/{id:\d+}/versiones', [Admin\SurveyController::class, 'newVersion'], ['perm:surveys.publish']);
        $r->post('/encuestas/{id:\d+}/versiones/{versionId:\d+}/publicar', [Admin\SurveyController::class, 'publishVersion'], ['perm:surveys.publish']);
        $r->get('/encuestas/{id:\d+}/vista-previa', [Admin\SurveyController::class, 'preview'], ['perm:surveys.view']);
        $r->get('/encuestas/{id:\d+}/respuestas', [Admin\SurveyController::class, 'responses'], ['perm:responses.view']);
        $r->get('/encuestas/{id:\d+}/estadisticas', [Admin\SurveyController::class, 'statistics'], ['perm:statistics.view']);

        // Secciones y preguntas
        $r->get('/encuestas/{id:\d+}/preguntas', [Admin\QuestionController::class, 'index'], ['perm:surveys.view']);
        $r->post('/encuestas/{id:\d+}/secciones', [Admin\SectionController::class, 'store'], ['perm:surveys.manage']);
        $r->put('/secciones/{sectionId:\d+}', [Admin\SectionController::class, 'update'], ['perm:surveys.manage']);
        $r->delete('/secciones/{sectionId:\d+}', [Admin\SectionController::class, 'destroy'], ['perm:surveys.manage']);
        $r->post('/secciones/{sectionId:\d+}/mover', [Admin\SectionController::class, 'move'], ['perm:surveys.manage']);
        $r->get('/secciones/{sectionId:\d+}/preguntas/crear', [Admin\QuestionController::class, 'create'], ['perm:surveys.manage']);
        $r->post('/secciones/{sectionId:\d+}/preguntas', [Admin\QuestionController::class, 'store'], ['perm:surveys.manage']);
        $r->get('/preguntas/{questionId:\d+}/editar', [Admin\QuestionController::class, 'edit'], ['perm:surveys.manage']);
        $r->put('/preguntas/{questionId:\d+}', [Admin\QuestionController::class, 'update'], ['perm:surveys.manage']);
        $r->delete('/preguntas/{questionId:\d+}', [Admin\QuestionController::class, 'destroy'], ['perm:surveys.manage']);
        $r->post('/preguntas/{questionId:\d+}/mover', [Admin\QuestionController::class, 'move'], ['perm:surveys.manage']);
        $r->post('/preguntas/{questionId:\d+}/estado', [Admin\QuestionController::class, 'toggle'], ['perm:surveys.manage']);

        // Códigos QR y afiches
        $r->get('/qr', [Admin\QrController::class, 'index'], ['perm:qr.manage']);
        $r->get('/encuestas/{id:\d+}/qr', [Admin\QrController::class, 'show'], ['perm:qr.manage']);
        $r->get('/encuestas/{id:\d+}/qr.png', [Admin\QrController::class, 'png'], ['perm:qr.manage']);
        $r->get('/encuestas/{id:\d+}/qr.svg', [Admin\QrController::class, 'svg'], ['perm:qr.manage']);
        $r->get('/encuestas/{id:\d+}/afiche', [Admin\QrController::class, 'poster'], ['perm:qr.manage']);
        $r->get('/encuestas/{id:\d+}/afiche.pdf', [Admin\QrController::class, 'posterPdf'], ['perm:qr.manage']);

        // Cursos, paralelos y períodos
        $r->get('/cursos', [Admin\CatalogController::class, 'courses'], ['perm:catalog.manage']);
        $r->post('/cursos', [Admin\CatalogController::class, 'storeCourse'], ['perm:catalog.manage']);
        $r->put('/cursos/{id:\d+}', [Admin\CatalogController::class, 'updateCourse'], ['perm:catalog.manage']);
        $r->post('/cursos/{id:\d+}/estado', [Admin\CatalogController::class, 'toggleCourse'], ['perm:catalog.manage']);
        $r->delete('/cursos/{id:\d+}', [Admin\CatalogController::class, 'destroyCourse'], ['perm:catalog.manage']);
        $r->post('/niveles', [Admin\CatalogController::class, 'storeLevel'], ['perm:catalog.manage']);
        $r->put('/niveles/{id:\d+}', [Admin\CatalogController::class, 'updateLevel'], ['perm:catalog.manage']);
        $r->get('/paralelos', [Admin\CatalogController::class, 'sections'], ['perm:catalog.manage']);
        $r->post('/paralelos', [Admin\CatalogController::class, 'storeSection'], ['perm:catalog.manage']);
        $r->put('/paralelos/{id:\d+}', [Admin\CatalogController::class, 'updateSection'], ['perm:catalog.manage']);
        $r->post('/paralelos/{id:\d+}/estado', [Admin\CatalogController::class, 'toggleSection'], ['perm:catalog.manage']);
        $r->delete('/paralelos/{id:\d+}', [Admin\CatalogController::class, 'destroySection'], ['perm:catalog.manage']);
        $r->get('/periodos', [Admin\CatalogController::class, 'periods'], ['perm:catalog.manage']);
        $r->post('/periodos', [Admin\CatalogController::class, 'storePeriod'], ['perm:catalog.manage']);
        $r->put('/periodos/{id:\d+}', [Admin\CatalogController::class, 'updatePeriod'], ['perm:catalog.manage']);
        $r->post('/periodos/{id:\d+}/vigente', [Admin\CatalogController::class, 'setCurrentPeriod'], ['perm:catalog.manage']);

        // Respuestas y sugerencias
        $r->get('/respuestas', [Admin\ResponseController::class, 'index'], ['perm:responses.view']);
        $r->get('/respuestas/{publicId:[a-f0-9-]{36}}', [Admin\ResponseController::class, 'show'], ['perm:responses.view_detail']);
        $r->get('/sugerencias', [Admin\SuggestionController::class, 'index'], ['perm:suggestions.view']);
        $r->post('/sugerencias/exportar', [Admin\SuggestionController::class, 'export'], ['perm:reports.export']);
        $r->post('/sugerencias/{answerId:\d+}', [Admin\SuggestionController::class, 'review'], ['perm:suggestions.manage']);

        // Estadísticas y reportes
        $r->get('/estadisticas', [Admin\StatisticsController::class, 'index'], ['perm:statistics.view']);
        $r->get('/reportes', [Admin\ReportController::class, 'index'], ['perm:reports.export']);
        $r->post('/reportes/pdf', [Admin\ReportController::class, 'pdf'], ['perm:reports.export']);
        $r->post('/reportes/excel', [Admin\ReportController::class, 'excel'], ['perm:reports.export']);

        // Administradores, roles, configuración y auditoría (SuperAdministrador)
        $r->get('/usuarios', [Admin\UserController::class, 'index'], ['perm:users.manage']);
        $r->get('/usuarios/crear', [Admin\UserController::class, 'create'], ['perm:users.manage']);
        $r->post('/usuarios', [Admin\UserController::class, 'store'], ['perm:users.manage']);
        $r->get('/usuarios/{id:\d+}/editar', [Admin\UserController::class, 'edit'], ['perm:users.manage']);
        $r->put('/usuarios/{id:\d+}', [Admin\UserController::class, 'update'], ['perm:users.manage']);
        $r->post('/usuarios/{id:\d+}/restablecer', [Admin\UserController::class, 'resetPassword'], ['perm:users.manage']);
        $r->post('/usuarios/{id:\d+}/estado', [Admin\UserController::class, 'toggle'], ['perm:users.manage']);
        $r->get('/roles', [Admin\UserController::class, 'roles'], ['perm:users.manage']);
        $r->post('/roles', [Admin\UserController::class, 'storeRole'], ['perm:users.manage']);
        $r->put('/roles/{id:\d+}', [Admin\UserController::class, 'updateRole'], ['perm:users.manage']);
        $r->get('/configuracion', [Admin\SettingsController::class, 'index'], ['perm:settings.manage']);
        $r->put('/configuracion', [Admin\SettingsController::class, 'update'], ['perm:settings.manage']);
        $r->get('/auditoria', [Admin\AuditController::class, 'index'], ['perm:audit.view']);

        // Endpoints privados JSON
        $r->get('/api/dashboard', [Admin\Api\StatsApiController::class, 'dashboard'], ['perm:dashboard.view']);
        $r->get('/api/estadisticas', [Admin\Api\StatsApiController::class, 'statistics'], ['perm:statistics.view']);
        $r->get('/api/participacion', [Admin\Api\StatsApiController::class, 'participation'], ['perm:statistics.view']);
        $r->get('/api/satisfaccion', [Admin\Api\StatsApiController::class, 'satisfaction'], ['perm:statistics.view']);
        $r->get('/api/preguntas', [Admin\Api\StatsApiController::class, 'questions'], ['perm:statistics.view']);
        $r->get('/api/sugerencias', [Admin\Api\StatsApiController::class, 'suggestions'], ['perm:suggestions.view']);
        $r->get('/api/paralelos', [Admin\Api\StatsApiController::class, 'sections'], ['perm:dashboard.view']);
    });
};
