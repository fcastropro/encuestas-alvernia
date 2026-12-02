<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use Database\Seeders\BarSurveySeeder;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->redirect('/encuesta/' . BarSurveySeeder::SLUG);
    }

    public function privacy(Request $request): Response
    {
        return $this->view('surveys/privacy', [
            'title' => 'Aviso de privacidad',
            'notice' => (string) setting('privacy_notice', ''),
            'reviewed' => (bool) setting('privacy_notice_reviewed', false),
        ]);
    }
}
