<?php
/** @var \App\Core\View $this */
$this->layout('layouts/public', ['title' => $title]);
$sections = $structure['sections'];
$conditionsJson = static fn (array $conditions): string => json_encode(
    array_map(static fn ($c) => ['q' => $c['depends_on'], 'op' => $c['operator'], 'o' => $c['option_id']], $conditions),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?: '[]';
$welcome = trim((string) $survey['welcome_message']);
$welcomeParagraphs = preg_split("/\n\s*\n/", $welcome) ?: [];
$welcomeTitle = count($welcomeParagraphs) > 1 ? array_shift($welcomeParagraphs) : $survey['title'];
$config = [
    'slug' => $survey['slug'],
    'versionId' => $versionId,
    'submitUrl' => '/encuesta/' . $survey['slug'] . '/enviar',
    'formToken' => $formToken,
    'preview' => $preview,
    'courses' => $courses,
];
?>
<div class="row justify-content-center">
    <div class="col-xl-8 col-lg-9">
        <?php if ($preview): ?>
            <div class="alert alert-info d-flex gap-2 align-items-center"><i class="bi bi-eye" aria-hidden="true"></i><span><strong>Vista previa.</strong> Las respuestas no se registrarán.</span></div>
        <?php endif; ?>

        <noscript><div class="alert alert-warning">Para responder la encuesta es necesario habilitar JavaScript en tu navegador.</div></noscript>

        <div id="survey-app" class="survey-app" data-config="<?= e(json_encode($config, JSON_UNESCAPED_UNICODE)) ?>">
            <div class="survey-progress card border-0 shadow-sm mb-3 d-none" aria-hidden="true" id="survey-progress-card">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between small mb-2">
                        <span id="survey-step-label" class="fw-semibold text-truncate me-2"></span>
                        <span id="survey-step-count" class="text-muted text-nowrap"></span>
                    </div>
                    <div class="progress" role="progressbar" aria-label="Progreso de la encuesta" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="survey-progress">
                        <div class="progress-bar" id="survey-progress-bar"></div>
                    </div>
                </div>
            </div>

            <form id="survey-form" novalidate autocomplete="off">
                <!-- Bienvenida -->
                <section class="survey-step card border-0 shadow-sm" data-step="welcome" aria-labelledby="welcome-title">
                    <div class="card-body p-4 p-md-5">
                        <span class="badge rounded-pill text-bg-light border mb-3"><i class="bi bi-incognito" aria-hidden="true"></i> Encuesta anónima</span>
                        <h1 class="h2 fw-bold mb-2" id="welcome-title"><?= e($welcomeTitle) ?></h1>
                        <p class="text-muted mb-4"><?= e($survey['title']) ?></p>
                        <?php foreach ($welcomeParagraphs as $p): ?>
                            <p><?= nl2br(e($p)) ?></p>
                        <?php endforeach; ?>
                        <?php if ($previouslyAnswered): ?>
                            <div class="alert alert-info small d-flex gap-2 mt-3" role="status">
                                <i class="bi bi-info-circle" aria-hidden="true"></i>
                                <span>Ya se registró una respuesta desde este navegador. Si eres otra persona que comparte este dispositivo, puedes continuar con normalidad.</span>
                            </div>
                        <?php endif; ?>
                        <ul class="list-unstyled small text-muted my-4 welcome-facts">
                            <li><i class="bi bi-shield-check" aria-hidden="true"></i> No pedimos nombre, cédula, correo ni teléfono.</li>
                            <li><i class="bi bi-clock" aria-hidden="true"></i> Te tomará aproximadamente 5 minutos.</li>
                            <li><i class="bi bi-file-text" aria-hidden="true"></i> Consulta el <a href="/privacidad" target="_blank" rel="noopener">aviso de privacidad</a>.</li>
                        </ul>
                        <button type="button" class="btn btn-primary btn-lg px-4" data-action="start">
                            Comenzar <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                </section>

                <?php foreach ($sections as $sIndex => $section): ?>
                    <section class="survey-step card border-0 shadow-sm d-none" data-step="section" data-section-id="<?= (int) $section['id'] ?>"
                             data-title="<?= e($section['title']) ?>" data-conditions="<?= e($conditionsJson($section['conditions'])) ?>"
                             aria-labelledby="section-title-<?= (int) $section['id'] ?>">
                        <div class="card-body p-4 p-md-5">
                            <h2 class="h4 fw-bold mb-1" id="section-title-<?= (int) $section['id'] ?>" tabindex="-1"><?= e($section['title']) ?></h2>
                            <?php if (!empty($section['description'])): ?>
                                <p class="text-muted mb-4"><?= nl2br(e($section['description'])) ?></p>
                            <?php else: ?>
                                <div class="mb-4"></div>
                            <?php endif; ?>
                            <?php foreach ($section['questions'] as $question): ?>
                                <?= $this->insert('surveys/question', ['q' => $question, 'conditions' => $conditionsJson($question['conditions']), 'courses' => $courses]) ?>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endforeach; ?>

                <!-- Revisión y envío -->
                <section class="survey-step card border-0 shadow-sm d-none" data-step="review" aria-labelledby="review-title">
                    <div class="card-body p-4 p-md-5 text-center">
                        <i class="bi bi-send-check display-5 text-primary" aria-hidden="true"></i>
                        <h2 class="h4 fw-bold mt-3" id="review-title" tabindex="-1">¡Ya casi terminas!</h2>
                        <p class="mb-1">Revisa tus respuestas con los botones de navegación si deseas cambiar algo.</p>
                        <p class="text-muted small" id="review-summary"></p>
                        <div class="alert alert-danger d-none text-start" id="submit-error" role="alert"></div>
                        <button type="submit" class="btn btn-success btn-lg px-4 mt-2" id="submit-button" <?= $preview ? 'disabled' : '' ?>>
                            <i class="bi bi-send" aria-hidden="true"></i> Enviar respuestas
                        </button>
                    </div>
                </section>

                <div class="survey-nav d-flex justify-content-between gap-2 mt-3 d-none" id="survey-nav">
                    <button type="button" class="btn btn-outline-secondary btn-lg" data-action="prev"><i class="bi bi-arrow-left" aria-hidden="true"></i> Anterior</button>
                    <button type="button" class="btn btn-primary btn-lg" data-action="next">Siguiente <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </div>
            </form>
            <div class="visually-hidden" aria-live="polite" id="survey-live"></div>
        </div>
    </div>
</div>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/survey.js')) ?>" nonce="<?= e(csp_nonce()) ?>"></script>
<?php $this->stop(); ?>
