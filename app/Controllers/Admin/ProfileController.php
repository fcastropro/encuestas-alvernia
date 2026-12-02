<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;

final class ProfileController extends Controller
{
    public function show(Request $request): Response
    {
        return $this->view('admin/profile/show', [
            'title' => 'Mi perfil',
            'profile' => $this->user(),
        ]);
    }
}
