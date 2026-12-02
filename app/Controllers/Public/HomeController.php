<?php

declare(strict_types=1);

namespace App\Controllers\Public;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\SurveyRepository;

final class HomeController extends Controller
{
    public function __construct(private readonly SurveyRepository $surveys)
    {
    }

    public function index(Request $request): Response
    {
        return $this->view('surveys/home', [
            'title' => 'Inicio',
            'surveys' => $this->surveys->publicActive(),
        ]);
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
