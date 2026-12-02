-- Encuestas, versiones, secciones, preguntas, opciones y condiciones de visualización.

CREATE TABLE IF NOT EXISTS surveys (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    slug VARCHAR(120) NOT NULL,
    series_key VARCHAR(60) NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    objective TEXT NULL,
    welcome_message TEXT NULL,
    thank_you_message TEXT NULL,
    status ENUM('draft','scheduled','active','closed','archived') NOT NULL DEFAULT 'draft',
    current_version_id INT UNSIGNED NULL,
    academic_period_id INT UNSIGNED NULL,
    starts_at DATETIME NULL,
    ends_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    updated_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_surveys_slug (slug),
    KEY idx_surveys_status (status),
    KEY idx_surveys_series (series_key),
    KEY idx_surveys_period (academic_period_id),
    CONSTRAINT chk_surveys_dates CHECK (ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at),
    CONSTRAINT fk_surveys_period FOREIGN KEY (academic_period_id) REFERENCES academic_periods (id) ON DELETE RESTRICT,
    CONSTRAINT fk_surveys_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_surveys_updated_by FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Una versión publicada es inmutable. Para cambiar una encuesta con respuestas se crea una versión nueva.
CREATE TABLE IF NOT EXISTS survey_versions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    survey_id INT UNSIGNED NOT NULL,
    version_number SMALLINT UNSIGNED NOT NULL,
    status ENUM('draft','published','retired') NOT NULL DEFAULT 'draft',
    notes VARCHAR(255) NULL,
    published_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_survey_versions_number (survey_id, version_number),
    UNIQUE KEY uq_survey_versions_id_survey (id, survey_id),
    CONSTRAINT fk_survey_versions_survey FOREIGN KEY (survey_id) REFERENCES surveys (id) ON DELETE RESTRICT,
    CONSTRAINT fk_survey_versions_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE surveys
    ADD CONSTRAINT fk_surveys_current_version FOREIGN KEY (current_version_id) REFERENCES survey_versions (id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS survey_sections (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    survey_version_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NULL,
    category_key VARCHAR(40) NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_survey_sections_id_version (id, survey_version_id),
    KEY idx_survey_sections_order (survey_version_id, sort_order),
    KEY idx_survey_sections_category (category_key),
    CONSTRAINT fk_survey_sections_version FOREIGN KEY (survey_version_id) REFERENCES survey_versions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- code: identificador semántico estable entre versiones (p. ej. overall_satisfaction) usado por las métricas.
CREATE TABLE IF NOT EXISTS questions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    survey_version_id INT UNSIGNED NOT NULL,
    survey_section_id INT UNSIGNED NOT NULL,
    code VARCHAR(60) NOT NULL,
    number_label VARCHAR(10) NULL,
    text VARCHAR(500) NOT NULL,
    help_text VARCHAR(500) NULL,
    type ENUM('short_text','long_text','single_choice','multiple_choice','dropdown','likert','yes_no','course_section') NOT NULL,
    is_required TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    allow_na TINYINT(1) NOT NULL DEFAULT 0,
    max_length SMALLINT UNSIGNED NULL,
    scale_min TINYINT UNSIGNED NULL,
    scale_max TINYINT UNSIGNED NULL,
    include_in_metrics TINYINT(1) NOT NULL DEFAULT 0,
    show_privacy_hint TINYINT(1) NOT NULL DEFAULT 0,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_questions_code (survey_version_id, code),
    UNIQUE KEY uq_questions_id_version (id, survey_version_id),
    KEY idx_questions_section (survey_section_id, sort_order),
    KEY idx_questions_code (code),
    CONSTRAINT chk_questions_scale CHECK (scale_min IS NULL OR scale_max IS NULL OR scale_max > scale_min),
    CONSTRAINT fk_questions_section FOREIGN KEY (survey_section_id, survey_version_id)
        REFERENCES survey_sections (id, survey_version_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS question_options (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    question_id INT UNSIGNED NOT NULL,
    code VARCHAR(60) NOT NULL,
    label VARCHAR(255) NOT NULL,
    numeric_value TINYINT NULL,
    is_exclusive TINYINT(1) NOT NULL DEFAULT 0,
    is_other TINYINT(1) NOT NULL DEFAULT 0,
    is_na TINYINT(1) NOT NULL DEFAULT 0,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_question_options_code (question_id, code),
    UNIQUE KEY uq_question_options_id_question (id, question_id),
    CONSTRAINT fk_question_options_question FOREIGN KEY (question_id) REFERENCES questions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Condición de visualización: el destino (pregunta o sección) se muestra si depends_on tiene (o no) seleccionada option_id.
-- Varias condiciones del mismo destino se combinan con AND. El servicio valida que exista exactamente un destino.
CREATE TABLE IF NOT EXISTS question_conditions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    survey_version_id INT UNSIGNED NOT NULL,
    question_id INT UNSIGNED NULL,
    survey_section_id INT UNSIGNED NULL,
    depends_on_question_id INT UNSIGNED NOT NULL,
    operator ENUM('selected','not_selected') NOT NULL DEFAULT 'selected',
    option_id INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_question_conditions_version (survey_version_id),
    CONSTRAINT fk_qc_version FOREIGN KEY (survey_version_id) REFERENCES survey_versions (id) ON DELETE CASCADE,
    CONSTRAINT fk_qc_question FOREIGN KEY (question_id, survey_version_id)
        REFERENCES questions (id, survey_version_id) ON DELETE CASCADE,
    CONSTRAINT fk_qc_section FOREIGN KEY (survey_section_id, survey_version_id)
        REFERENCES survey_sections (id, survey_version_id) ON DELETE CASCADE,
    CONSTRAINT fk_qc_depends FOREIGN KEY (depends_on_question_id, survey_version_id)
        REFERENCES questions (id, survey_version_id) ON DELETE CASCADE,
    CONSTRAINT fk_qc_option FOREIGN KEY (option_id, depends_on_question_id)
        REFERENCES question_options (id, question_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS survey_settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    survey_id INT UNSIGNED NOT NULL,
    setting_key VARCHAR(80) NOT NULL,
    setting_value TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_survey_settings (survey_id, setting_key),
    CONSTRAINT fk_survey_settings_survey FOREIGN KEY (survey_id) REFERENCES surveys (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
