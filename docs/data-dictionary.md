# Diccionario de datos (tablas principales)

| Tabla | Propósito |
|-------|-----------|
| `users` | Administradores (sin registro público) |
| `roles` / `permissions` / `role_permissions` | Autorización RBAC |
| `login_attempts` | Intentos de acceso (hashes, no contraseñas) |
| `academic_periods` | Períodos académicos |
| `educational_levels` | Niveles (Inicial, EGB, BGU, …) |
| `courses` | Cursos del catálogo |
| `course_sections` | Paralelos por curso y período |
| `surveys` | Encuestas (slug, estado, mensajes) |
| `survey_versions` | Versionado inmutable al publicar |
| `survey_sections` | Secciones / categorías de preguntas |
| `questions` | Preguntas (`code` semántico, tipo, escala) |
| `question_options` | Opciones (incl. N/A, exclusive, other) |
| `question_conditions` | Visibilidad condicional |
| `survey_settings` | Ajustes por encuesta |
| `survey_responses` | Envíos anónimos (`public_id`, idempotency) |
| `answers` | Respuestas individuales |
| `answer_options` | Opciones seleccionadas |
| `suggestion_reviews` | Revisión administrativa de textos abiertos |
| `system_settings` | Configuración institucional |
| `audit_logs` | Auditoría administrativa |
| `rate_limits` | Contadores temporales de rate limiting |
| `migrations` | Control de migraciones |

Fechas internas en UTC; presentación en `America/Guayaquil`.
