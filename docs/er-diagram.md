# Diagrama entidad-relación (resumen)

Motor: InnoDB · Codificación: utf8mb4_unicode_ci · Base: `alvernia_encuestas`

```mermaid
erDiagram
    roles ||--o{ users : has
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : includes

    academic_periods ||--o{ course_sections : scopes
    educational_levels ||--o{ courses : groups
    courses ||--o{ course_sections : has

    surveys ||--o{ survey_versions : versions
    surveys }o--|| academic_periods : period
    survey_versions ||--o{ survey_sections : contains
    survey_sections ||--o{ questions : contains
    questions ||--o{ question_options : offers
    questions ||--o{ question_conditions : ruled_by

    surveys ||--o{ survey_responses : receives
    survey_versions ||--o{ survey_responses : of_version
    survey_responses ||--o{ answers : includes
    answers ||--o{ answer_options : selected
    answers ||--o| suggestion_reviews : reviewed

    users ||--o{ audit_logs : produces
    system_settings }o--o| users : updated_by
```

## Decisiones clave

- Las encuestas publicadas se versionan (`survey_versions`). Cambios con respuestas históricas requieren nueva versión.
- `questions.code` es el identificador semántico estable para métricas (p. ej. `overall_satisfaction`).
- Las respuestas son anónimas: no se almacenan IP permanentes ni datos personales del participante.
- Soft-delete en cursos/paralelos/encuestas cuando existen respuestas asociadas.
- FK compuestas impiden asociar opciones a preguntas incorrectas.
