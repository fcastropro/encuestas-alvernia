# Alvernia Encuestas

Aplicación sencilla de **encuesta de satisfacción del bar** del Colegio Alvernia, dirigida a **padres de familia**, con un panel administrativo mínimo.

## Qué incluye

1. **Encuesta pública anónima** (una sola página, ~2 minutos) en `/encuesta/satisfaccion-bar`.
2. **Administración** con tres secciones:
   - Resultados (gráficos, filtro por fechas, Excel)
   - Preguntas (edición simple)
   - Código QR (vista + PNG + copiar URL)

No es una plataforma multi-encuesta institucional. El alcance está deliberadamente reducido.

## Requisitos

- PHP 8.3+
- MySQL 8 (Homestead DEV: `192.168.56.56`)
- Composer 2.x
- Extensiones: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `json`, `openssl`

## Instalación (DEV)

```bash
composer install
copy .env.example .env
php bin/console key:generate
# Completar DB_* en .env (Homestead: usuario homestead)
php bin/console db:check
php bin/console install
php bin/console survey:seed-bar
php bin/console user:create --username=admin --name="Administrador"
```

Servidor local:

```bash
php -S 127.0.0.1:8080 -t public
```

- Pública: http://127.0.0.1:8080/ (redirige a la encuesta)
- Admin: http://127.0.0.1:8080/admin/login

Para QR usable desde el celular, configure `PUBLIC_URL` con una IP/host alcanzable en la red local.

## Bases de datos

- Desarrollo: `alvernia_encuestas`
- Pruebas: `alvernia_encuestas_test` (obligatorio el sufijo `_test`)

```bash
$env:APP_ENV='testing'; php bin/console migrate
$env:APP_ENV='testing'; php bin/console db:seed
$env:APP_ENV='testing'; php bin/console survey:seed-bar
composer test
```

## Preguntas (versión vigente)

10 preguntas almacenadas en MySQL y cargadas dinámicamente:

1. Consumo del bar (sí frecuentemente / ocasionalmente / no)
2–8. Escala de satisfacción (calidad, variedad, precios, opciones saludables, higiene, atención, general)
9. Aspectos a mejorar (múltiple)
10. Sugerencia abierta (opcional)

Si responde **No** en la pregunta 1, se omiten las preguntas 2–8.

## Seguridad

Login admin, hash de contraseñas, CSRF, PDO preparado, XSS escape, rate limiting, cookies de sesión, HTTPS en producción vía variables de entorno.

## Azure

Plantillas en `deploy/`. No desplegar sin autorización explícita.

## Limitaciones

- Encuesta anónima por QR: no garantiza una sola respuesta por persona.
- El aviso de privacidad debe revisarlo la institución.
- Tablas históricas del diseño anterior pueden permanecer en MySQL sin usarse en la UI.

## Licencia

Uso institucional propietario del Colegio Alvernia.
