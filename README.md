# Alvernia Encuestas

Plataforma institucional de encuestas de satisfacción del **Colegio Alvernia**.

Arquitectura PHP nativa MVC (sin Laravel), MySQL, Bootstrap 5 y Chart.js. El primer caso de uso es la encuesta anónima de satisfacción del servicio del bar (`satisfaccion-bar`), con panel administrativo, métricas, códigos QR y reportes.

## Requisitos técnicos

- PHP 8.3+ con extensiones: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `json`, `openssl`
- Composer 2.x
- MySQL 8.x (Homestead en desarrollo)
- Git

## Instalación (DEV)

```bash
composer install
copy .env.example .env   # Windows
php bin/console key:generate
```

Configurar `.env` apuntando al MySQL de Homestead (`192.168.56.56`, usuario `homestead`). Verificar credenciales antes de asumir que funcionan:

```bash
php bin/console db:check
php bin/console install
php bin/console survey:seed-bar
php bin/console user:create --username=admin --name="Administrador"
```

La contraseña del administrador se solicita de forma oculta (o con `--password-stdin`). Si el usuario ya existe, **no** se restablece.

### Servidor PHP local

Homestead se usa como servidor MySQL. La aplicación PHP puede ejecutarse en el equipo local:

```bash
php -S 127.0.0.1:8080 -t public
```

- Pública: http://127.0.0.1:8080/encuesta/satisfaccion-bar  
- Admin: http://127.0.0.1:8080/admin/login  

Para pruebas móviles, usar la IP LAN del equipo (p. ej. `http://192.168.x.x:8080`) y configurar `PUBLIC_URL` en `.env` para que el QR apunte a una URL alcanzable desde el celular. El dominio `alvernia.test` no es accesible desde móviles sin DNS/hosts compartido.

### Homestead (opcional)

Si desea servir la app dentro de Homestead, agregar un site en `Homestead.yaml` apuntando a `.../encuesta/public` y provisionar. **No** se modifica Homestead automáticamente para no afectar otros proyectos.

## Comandos útiles

| Comando | Descripción |
|--------|-------------|
| `php bin/console db:check` | Conexión MySQL y existencia de la base |
| `php bin/console db:create` | Crea `alvernia_encuestas` si no existe |
| `php bin/console migrate` | Migraciones pendientes |
| `php bin/console db:seed` | Seeders idempotentes |
| `php bin/console survey:seed-bar` | Encuesta del bar |
| `php bin/console user:create` | Crear administrador |
| `php bin/console routes` | Listar rutas |
| `php bin/console maintenance:prune` | Depurar rate limits / logs |
| `composer test` | PHPUnit (base `alvernia_encuestas_test`) |

## Pruebas

```bash
copy .env.testing.example .env.testing
# Completar DB_PASSWORD y verificar DB_DATABASE=alvernia_encuestas_test
$env:APP_ENV='testing'; php bin/console db:create
$env:APP_ENV='testing'; php bin/console migrate
$env:APP_ENV='testing'; php bin/console db:seed
composer test
```

Las pruebas **nunca** deben ejecutarse contra la base de desarrollo principal ni contra producción.

## Seguridad (resumen)

- Autenticación con `password_hash` / `password_verify`
- Roles y permisos verificados en backend
- CSRF en mutaciones, cookies HttpOnly / SameSite / Secure en prod
- PDO preparado, escape XSS, cabeceras de seguridad y CSP
- Rate limiting de login y envíos públicos
- Encuesta anónima: sin cédula, correo ni teléfono
- Supresión de grupos pequeños (< 5 por defecto)
- `storage/`, reportes y exports fuera de `public/`

## Reportes y QR

Desde administración (usuarios autorizados):

- Códigos QR PNG/SVG y afiche institucional
- PDF (Dompdf) y Excel (PhpSpreadsheet) con los mismos criterios de `StatisticsService`

## Respaldo y restauración

```bash
# Respaldo (ejemplo; ajustar credenciales y no versionar el dump)
mysqldump -h 192.168.56.56 -u homestead -p --single-transaction alvernia_encuestas > backup.sql

# Restauración
mysql -h 192.168.56.56 -u homestead -p alvernia_encuestas < backup.sql
```

## Preparación Azure

1. Copiar `deploy/azure.env.example` a `.env` en el servidor (no versionar).
2. Generar `APP_KEY`, forzar HTTPS, cookies seguras, TLS a MySQL (`DB_SSL_CA`).
3. DocumentRoot / root Nginx → únicamente `public/`.
4. Ejecutar migraciones y seeders **solo con autorización explícita**.
5. Crear administrador de producción con `user:create` (credenciales distintas a DEV).

Ejemplos: `deploy/nginx.conf.example`, `deploy/apache.conf.example`.

## Limitaciones conocidas

- Una encuesta anónima por QR no garantiza una única participación por persona.
- Dompdf no ejecuta JavaScript; los gráficos de PDF se generan en servidor.
- El aviso de privacidad es un borrador sujeto a revisión institucional.
- No se asume cumplimiento legal definitivo solo por controles técnicos (LOPDP Ecuador).

## Documentación adicional

- [Diagrama ER](docs/er-diagram.md)
- [Diccionario de datos](docs/data-dictionary.md)
- [Checklist de despliegue](docs/deployment-checklist.md)

## Licencia

Uso institucional propietario del Colegio Alvernia.
