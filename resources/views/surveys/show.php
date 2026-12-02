<?php
/** @var \App\Core\View $this */
$this->layout('layouts/public', ['title' => $title]);
$sections = $structure['sections'];
$conditionsJson = static fn (array $conditions): string => json_encode(
    array_map(static fn ($c) => ['q' => $c['depends_on'], 'op' => $c['operator'], 'o' => $c['option_id']], $conditions),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?: '[]';
$welcome = trim((string) $survey['welcome_message']);
$subtitle = trim((string) ($survey['description'] ?? 'Padres de familia'));
$config = [
    'slug' => $survey['slug'],
    'versionId' => $versionId,
    'submitUrl' => '/encuesta/' . $survey['slug'] . '/enviar',
    'formToken' => $formToken,
    'preview' => !empty($preview),
];
?>
<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <?php if (!empty($preview)): ?>
            <div class="alert alert-info d-flex gap-2 align-items-center"><i class="bi bi-eye" aria-hidden="true"></i><span><strong>Vista previa.</strong> Las respuestas no se registrarán.</span></div>
        <?php endif; ?>

        <noscript><div class="alert alert-warning">Para responder la encuesta es necesario habilitar JavaScript en su navegador.</div></noscript>

        <div id="survey-app" class="survey-app survey-single" data-config="<?= e(json_encode($config, JSON_UNESCAPED_UNICODE)) ?>">
            <header class="survey-hero card border-0 shadow-sm mb-3">
                <div class="card-body p-4 p-md-5">
                    <span class="badge rounded-pill text-bg-light border mb-3"><i class="bi bi-incognito" aria-hidden="true"></i> Encuesta anónima</span>
                    <p class="text-uppercase small text-muted fw-semibold mb-1 letter-spacing"><?= e($subtitle) ?></p>
                    <h1 class="h2 fw-bold mb-3"><?= e($survey['title']) ?></h1>
                    <p class="mb-0 lead-text"><?= nl2br(e($welcome)) ?></p>
                    <?php if (!empty($previouslyAnswered)): ?>
                        <div class="alert alert-info small d-flex gap-2 mt-3 mb-0" role="status">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            <span>Ya se registró una respuesta desde este navegador. Si es otra persona que comparte el dispositivo, puede continuar.</span>
                        </div>
                    <?php endif; ?>
                    <p class="small text-muted mt-3 mb-0">
                        <i class="bi bi-clock" aria-hidden="true"></i> Aprox. 2 minutos ·
                        <a href="/privacidad" target="_blank" rel="noopener">Aviso de privacidad</a>
                    </p>
                </div>
            </header>

            <form id="survey-form" class="card border-0 shadow-sm" novalidate autocomplete="off">
                <div class="card-body p-4 p-md-5">
                    <?php foreach ($sections as $section): ?>
                        <div class="survey-section" data-section-id="<?= (int) $section['id'] ?>"
                             data-conditions="<?= e($conditionsJson($section['conditions'])) ?>">
                            <?php foreach ($section['questions'] as $question): ?>
                                <?= $this->insert('surveys/question', [
                                    'q' => $question,
                                    'conditions' => $conditionsJson($question['conditions']),
                                    'courses' => [],
                                ]) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="alert alert-danger d-none" id="submit-error" role="alert"></div>
                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary btn-lg" id="submit-button" <?= !empty($preview) ? 'disabled' : '' ?>>
                            <i class="bi bi-send" aria-hidden="true"></i> Enviar encuesta
                        </button>
                    </div>
                </div>
            </form>
            <div class="visually-hidden" aria-live="polite" id="survey-live"></div>
        </div>
    </div>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/survey.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<?php $this->stop(); ?>
