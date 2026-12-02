<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

final class PasswordController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->view('auth/change-password', [
            'title' => 'Cambiar contraseña',
            'forced' => (int) $this->user()['must_change_password'] === 1,
            'policy' => (array) config('security.password'),
        ]);
    }

    public function update(Request $request): Response
    {
        $input = static fn (string $key): string => is_string($request->input($key)) ? (string) $request->input($key) : '';
        $errors = $this->auth()->changePassword(
            $this->user(),
            $input('current_password'),
            $input('new_password'),
            $input('new_password_confirmation'),
            $request
        );
        if ($errors !== []) {
            $this->session()->flash('_errors', ['new_password' => implode(' ', $errors)]);
            $this->flash('error', 'No se pudo cambiar la contraseña.');
            return $this->redirect('/admin/cambiar-contrasena');
        }
        $this->flash('success', 'Tu contraseña se actualizó correctamente.');
        return $this->redirect('/admin/resultados');
    }
}
