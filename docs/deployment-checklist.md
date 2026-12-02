# Checklist de despliegue (Azure)

**No ejecutar en producción sin autorización explícita.**

- [ ] PHP 8.3+ y extensiones requeridas en App Service / VM
- [ ] Document root = `public/`
- [ ] `.env` de producción (desde `deploy/azure.env.example`) fuera de Git
- [ ] `APP_DEBUG=false`, `APP_FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`
- [ ] `APP_KEY` generado en el servidor
- [ ] MySQL Azure con TLS (`DB_SSL_CA`)
- [ ] Migraciones ejecutadas una sola vez tras respaldo
- [ ] Seeders de roles/configuración (sin datos de prueba)
- [ ] Administrador de producción creado por CLI (credenciales nuevas)
- [ ] `PUBLIC_URL` = dominio HTTPS real (QR)
- [ ] Permisos de escritura en `storage/`
- [ ] Logo institucional subido desde Configuración
- [ ] Aviso de privacidad revisado por la institución
- [ ] Prueba de encuesta pública y login admin
- [ ] Respaldo automatizado de MySQL documentado
