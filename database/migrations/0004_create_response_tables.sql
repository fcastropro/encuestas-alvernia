-- Respuestas anónimas, respuestas individuales, opciones seleccionadas y revisión de sugerencias.

-- No se almacena IP, huella de dispositivo ni datos personales del participante.
-- Columnas participant_group, course_id, course_section_id y consumption_frequency se desnormalizan
-- (copiadas de las respuestas dentro de la misma transacción) para filtros y supresión de grupos pequeños.
CREATE TABLE IF NOT EXISTS survey_responses (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id CHAR(36) NOT NULL,
    survey_id INT UNSIGNED NOT NULL,
    survey_version_id INT UNSIGNED NOT NULL,
    idempotency_key CHAR(64) NOT NULL,
    academic_period_id INT UNSIGNED NULL,
    participant_group VARCHAR(60) NULL,
    course_id INT UNSIGNED NULL,
    course_section_id INT UNSIGNED NULL,
    consumption_frequency VARCHAR(60) NULL,
    duration_seconds INT UNSIGNED NULL,
    submitted_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_survey_responses_public_id (public_id),
    UNIQUE KEY uq_survey_responses_idempotency (idempotency_key),
    UNIQUE KEY uq_survey_responses_id_version (id, survey_version_id),
    KEY idx_survey_responses_survey_date (survey_id, submitted_at),
    KEY idx_survey_responses_version (survey_version_id),
    KEY idx_survey_responses_group (survey_id, participant_group),
    KEY idx_survey_responses_course (survey_id, course_id, course_section_id),
    KEY idx_survey_responses_frequency (survey_id, consumption_frequency),
    KEY idx_survey_responses_period (academic_period_id),
    CONSTRAINT fk_survey_responses_version FOREIGN KEY (survey_version_id, survey_id)
        REFERENCES survey_versions (id, survey_id) ON DELETE RESTRICT,
    CONSTRAINT fk_survey_responses_period FOREIGN KEY (academic_period_id) REFERENCES academic_periods (id) ON DELETE RESTRICT,
    CONSTRAINT fk_survey_responses_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE RESTRICT,
    CONSTRAINT fk_survey_responses_section FOREIGN KEY (course_section_id, course_id)
        REFERENCES course_sections (id, course_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Respuesta individual: numeric_value (escala), text_value (abiertas), is_na (No aplica, sin valor numérico),
-- course_id/course_section_id (pregunta de curso) y opciones en answer_options (selección única/múltiple).
CREATE TABLE IF NOT EXISTS answers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    survey_response_id BIGINT UNSIGNED NOT NULL,
    survey_version_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    numeric_value TINYINT UNSIGNED NULL,
    text_value TEXT NULL,
    is_na TINYINT(1) NOT NULL DEFAULT 0,
    other_text VARCHAR(500) NULL,
    course_id INT UNSIGNED NULL,
    course_section_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_answers_response_question (survey_response_id, question_id),
    UNIQUE KEY uq_answers_id_question (id, question_id),
    KEY idx_answers_question_value (question_id, numeric_value),
    KEY idx_answers_version (survey_version_id),
    CONSTRAINT chk_answers_na CHECK (is_na = 0 OR numeric_value IS NULL),
    CONSTRAINT fk_answers_response FOREIGN KEY (survey_response_id, survey_version_id)
        REFERENCES survey_responses (id, survey_version_id) ON DELETE CASCADE,
    CONSTRAINT fk_answers_question FOREIGN KEY (question_id, survey_version_id)
        REFERENCES questions (id, survey_version_id) ON DELETE RESTRICT,
    CONSTRAINT fk_answers_course FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE RESTRICT,
    CONSTRAINT fk_answers_course_section FOREIGN KEY (course_section_id, course_id)
        REFERENCES course_sections (id, course_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- La FK compuesta (option_id, question_id) impide asociar una opción a una pregunta distinta.
CREATE TABLE IF NOT EXISTS answer_options (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    answer_id BIGINT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NOT NULL,
    option_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_answer_options (answer_id, option_id),
    KEY idx_answer_options_option (option_id),
    CONSTRAINT fk_answer_options_answer FOREIGN KEY (answer_id, question_id)
        REFERENCES answers (id, question_id) ON DELETE CASCADE,
    CONSTRAINT fk_answer_options_option FOREIGN KEY (option_id, question_id)
        REFERENCES question_options (id, question_id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Revisión administrativa de comentarios abiertos (estado, clasificación y versión depurada para exportar).
CREATE TABLE IF NOT EXISTS suggestion_reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    answer_id BIGINT UNSIGNED NOT NULL,
    status ENUM('pending','reviewed','discarded') NOT NULL DEFAULT 'pending',
    category VARCHAR(40) NULL,
    sanitized_text TEXT NULL,
    admin_note VARCHAR(500) NULL,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_suggestion_reviews_answer (answer_id),
    KEY idx_suggestion_reviews_status (status, category),
    CONSTRAINT fk_suggestion_reviews_answer FOREIGN KEY (answer_id) REFERENCES answers (id) ON DELETE CASCADE,
    CONSTRAINT fk_suggestion_reviews_user FOREIGN KEY (reviewed_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
