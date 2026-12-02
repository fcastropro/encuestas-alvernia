<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\SurveyRepository;
use App\Services\PosterService;
use App\Services\QrCodeService;

final class QrController extends Controller
{
    public function __construct(
        private readonly SurveyRepository $surveys,
        private readonly QrCodeService $qr,
        private readonly PosterService $posters,
    ) {
    }

    public function index(): Response
    {
        $list = array_values(array_filter(
            $this->surveys->all(),
            static fn (array $s): bool => $s['status'] !== 'archived'
        ));
        return $this->view('admin/qr/index', [
            'title' => 'Códigos QR',
            'surveys' => $list,
        ]);
    }

    public function show(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $url = $this->qr->publicUrlForSurvey($survey);
        $sid = (int) $survey['id'];
        return $this->view('admin/qr/show', [
            'title' => 'Código QR · ' . $survey['title'],
            'survey' => $survey,
            'publicUrl' => $url,
            'previewSrc' => "/admin/encuestas/{$sid}/qr.png",
            'pngUrl' => "/admin/encuestas/{$sid}/qr.png",
            'svgUrl' => "/admin/encuestas/{$sid}/qr.svg",
            'posterUrl' => "/admin/encuestas/{$sid}/afiche",
            'posterPdfUrl' => "/admin/encuestas/{$sid}/afiche.pdf",
        ]);
    }

    public function png(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $url = $this->qr->publicUrlForSurvey($survey);
        $bytes = $this->qr->png($url, 800);
        $this->audit('qr.downloaded', 'survey', (int) $survey['id'], 'Descarga QR PNG: ' . $survey['title'], ['format' => 'png', 'url' => $url], $request);
        return Response::download($bytes, $this->filename($survey, 'png'), 'image/png');
    }

    public function svg(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $url = $this->qr->publicUrlForSurvey($survey);
        $bytes = $this->qr->svg($url, 800);
        $this->audit('qr.downloaded', 'survey', (int) $survey['id'], 'Descarga QR SVG: ' . $survey['title'], ['format' => 'svg', 'url' => $url], $request);
        return Response::download($bytes, $this->filename($survey, 'svg'), 'image/svg+xml');
    }

    public function poster(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        return $this->view('admin/qr/poster', [
            'title' => 'Afiche · ' . $survey['title'],
            'html' => $this->posters->renderHtml($survey),
        ]);
    }

    public function posterPdf(Request $request): Response
    {
        $survey = $this->findSurvey($request);
        $pdf = $this->posters->pdf($survey);
        $this->audit('poster.generated', 'survey', (int) $survey['id'], 'Afiche PDF generado: ' . $survey['title'], ['format' => 'pdf'], $request);
        return Response::download($pdf, $this->filename($survey, 'pdf', 'afiche'), 'application/pdf');
    }

    /** @return array<string, mixed> */
    private function findSurvey(Request $request): array
    {
        $id = $this->routeId($request);
        $survey = $this->surveys->find($id);
        if ($survey === null) {
            $this->notFound('Encuesta no encontrada.');
        }
        return $survey;
    }

    private function filename(array $survey, string $ext, string $prefix = 'qr'): string
    {
        $slug = preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) ($survey['slug'] ?? 'encuesta'))) ?: 'encuesta';
        return $prefix . '-' . $slug . '.' . $ext;
    }
}
