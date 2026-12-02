<?php

declare(strict_types=1);

use App\Controllers\Admin;
use App\Controllers\Auth;
use App\Controllers\Public as Pub;
use App\Core\Router;

/**
 * Rutas de la aplicación simplificada:
 * - Encuesta pública de padres
 * - Admin: Resultados, Preguntas, Código QR
 */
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

    // ---------------------------------------------------------------- Administración simplificada
    $r->group('/admin', ['auth', 'password.changed'], static function (Router $r): void {
        $r->get('/dashboard', [Admin\ResultsController::class, 'index']); // compat: redirige a resultados
        $r->get('/resultados', [Admin\ResultsController::class, 'index'], ['perm:statistics.view']);
        $r->post('/resultados/excel', [Admin\ResultsController::class, 'excel'], ['perm:reports.export']);

        $r->get('/preguntas', [Admin\SimpleQuestionController::class, 'index'], ['perm:surveys.view']);
        $r->post('/preguntas', [Admin\SimpleQuestionController::class, 'store'], ['perm:surveys.manage']);
        $r->put('/preguntas/{questionId:\d+}', [Admin\SimpleQuestionController::class, 'update'], ['perm:surveys.manage']);
        $r->post('/preguntas/{questionId:\d+}/mover', [Admin\SimpleQuestionController::class, 'move'], ['perm:surveys.manage']);
        $r->post('/preguntas/{questionId:\d+}/estado', [Admin\SimpleQuestionController::class, 'toggle'], ['perm:surveys.manage']);
        $r->delete('/preguntas/{questionId:\d+}', [Admin\SimpleQuestionController::class, 'destroy'], ['perm:surveys.manage']);
        $r->post('/preguntas/publicar', [Admin\SimpleQuestionController::class, 'publish'], ['perm:surveys.publish']);

        $r->get('/qr', [Admin\SimpleQrController::class, 'show'], ['perm:qr.manage']);
        $r->get('/qr.png', [Admin\SimpleQrController::class, 'png'], ['perm:qr.manage']);
    });
};
