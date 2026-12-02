<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

final class LoginController extends Controller
{
    public function home(Request $request): Response
    {
        return $this->redirect($this->auth()->check() ? '/admin/resultados' : '/admin/login');
    }

    public function show(Request $request): Response
    {
        return $this->view('auth/login', ['title' => 'Iniciar sesión']);
    }

    public function login(Request $request): Response
    {
        $username = $request->string('username');
        $password = is_string($request->input('password')) ? (string) $request->input('password') : '';
        if ($username === '' || $password === '') {
            $this->flash('error', 'Ingresa tu usuario y contraseña.');
            $this->session()->flash('_old_input', ['username' => $username]);
            return $this->redirect('/admin/login');
        }

        $result = $this->auth()->attempt($username, $password, $request);
        if (!$result['ok']) {
            $this->flash('error', $result['error'] ?? 'No fue posible iniciar sesión.');
            $this->session()->flash('_old_input', ['username' => $username]);
            return $this->redirect('/admin/login');
        }

        if ((int) $result['user']['must_change_password'] === 1) {
            $this->flash('warning', 'Por seguridad, debes cambiar tu contraseña temporal antes de continuar.');
            return $this->redirect('/admin/cambiar-contrasena');
        }
        $intended = (string) $this->session()->pull('_intended', '/admin/resultados');
        if (!str_starts_with($intended, '/admin/') || str_starts_with($intended, '/admin/api/')) {
            $intended = '/admin/resultados';
        }
        $this->flash('success', 'Bienvenido, ' . $result['user']['name'] . '.');
        return $this->redirect($intended);
    }

    public function logout(Request $request): Response
    {
        $this->auth()->logout($request);
        $this->flash('success', 'Sesión cerrada correctamente.');
        return $this->redirect('/admin/login');
    }
}
