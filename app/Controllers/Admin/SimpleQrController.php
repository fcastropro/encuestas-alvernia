<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\QrCodeService;
use App\Services\SimpleResultsService;

final class SimpleQrController extends Controller
{
    public function __construct(
        private readonly SimpleResultsService $results,
        private readonly QrCodeService $qr,
    ) {
    }

    public function show(): Response
    {
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $url = $this->qr->publicUrlForSurvey($survey);
        return $this->view('admin/qr_simple', [
            'title' => 'Código QR',
            'survey' => $survey,
            'publicUrl' => $url,
            'previewSrc' => '/admin/qr.png',
        ]);
    }

    public function png(Request $request): Response
    {
        $survey = $this->results->survey() ?? throw new HttpException(404, 'La encuesta no está configurada.');
        $url = $this->qr->publicUrlForSurvey($survey);
        $bytes = $this->qr->png($url, 800);
        $this->audit('qr.downloaded', 'survey', (int) $survey['id'], 'Descarga QR PNG', ['url' => $url], $request);
        $name = 'qr-satisfaccion-bar.png';
        return Response::download($bytes, $name, 'image/png');
    }
}
