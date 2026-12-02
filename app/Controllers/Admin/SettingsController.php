<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Response;
use App\Services\SettingsService;
use App\Validators\FormValidator;

final class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function index(Request $request): Response
    {
        return $this->view('admin/settings/index', [
            'title' => 'Configuración',
            'settings' => $this->settings->all(),
            'defaults' => SettingsService::defaults(),
        ]);
    }

    public function update(Request $request): Response
    {
        $data = FormValidator::validate($request->post(), [
            'institution_name' => 'required|string|min:2|max:150',
            'system_name' => 'required|string|min:2|max:150',
            'color_primary' => 'required|hex',
            'color_secondary' => 'required|hex',
            'color_accent' => 'required|hex',
            'color_background' => 'required|hex',
            'welcome_text' => 'required|text|max:5000',
            'thank_you_text' => 'required|text|max:5000',
            'privacy_notice' => 'required|text|max:20000',
            'privacy_notice_reviewed' => 'bool',
            'min_group_size' => 'required|int|min:3|max:50',
            'retention_months' => 'required|int|min:6|max:120',
            'previous_participation_warning' => 'bool',
            'semaphore_0' => 'required|int|min:0|max:100',
            'semaphore_1' => 'required|int|min:0|max:100',
            'semaphore_2' => 'required|int|min:0|max:100',
            'semaphore_3' => 'required|int|min:0|max:100',
        ], [
            'institution_name' => 'Nombre de la institución',
            'system_name' => 'Nombre del sistema',
            'color_primary' => 'Color primario',
            'color_secondary' => 'Color secundario',
            'color_accent' => 'Color de acento',
            'color_background' => 'Color de fondo',
            'welcome_text' => 'Texto de bienvenida',
            'thank_you_text' => 'Texto de agradecimiento',
            'privacy_notice' => 'Aviso de privacidad',
            'privacy_notice_reviewed' => 'Aviso revisado',
            'min_group_size' => 'Tamaño mínimo de grupo',
            'retention_months' => 'Meses de retención',
            'previous_participation_warning' => 'Advertencia de participación previa',
            'semaphore_0' => 'Umbral excelente',
            'semaphore_1' => 'Umbral bueno',
            'semaphore_2' => 'Umbral aceptable',
            'semaphore_3' => 'Umbral bajo',
        ]);

        $semaphore = [
            (int) $data['semaphore_0'],
            (int) $data['semaphore_1'],
            (int) $data['semaphore_2'],
            (int) $data['semaphore_3'],
        ];
        if ($semaphore[0] < $semaphore[1] || $semaphore[1] < $semaphore[2] || $semaphore[2] < $semaphore[3]) {
            throw new ValidationException(
                ['semaphore_0' => 'Los umbrales del semáforo deben ir de mayor a menor.'],
                'Revisa los umbrales del semáforo.'
            );
        }

        $logoPath = $this->handleLogoUpload($request);
        $userId = (int) $this->user()['id'];
        $changed = [];

        $map = [
            'institution_name' => $data['institution_name'],
            'system_name' => $data['system_name'],
            'color_primary' => $data['color_primary'],
            'color_secondary' => $data['color_secondary'],
            'color_accent' => $data['color_accent'],
            'color_background' => $data['color_background'],
            'welcome_text' => $data['welcome_text'],
            'thank_you_text' => $data['thank_you_text'],
            'privacy_notice' => $data['privacy_notice'],
            'privacy_notice_reviewed' => (int) $data['privacy_notice_reviewed'] === 1,
            'min_group_size' => (int) $data['min_group_size'],
            'retention_months' => (int) $data['retention_months'],
            'previous_participation_warning' => (int) $data['previous_participation_warning'] === 1,
            'semaphore' => $semaphore,
        ];
        if ($logoPath !== null) {
            $map['logo_path'] = $logoPath;
        }

        $current = $this->settings->all();
        foreach ($map as $key => $value) {
            $before = $current[$key] ?? null;
            if ($this->settingChanged($before, $value)) {
                $this->settings->set($key, $value, $userId);
                $changed[] = $key;
            }
        }

        if ($changed !== []) {
            $this->audit('settings.updated', 'system_settings', null, 'Configuración institucional actualizada', ['fields' => $changed], $request);
            $this->flash('success', 'Configuración guardada.');
        } else {
            $this->flash('info', 'No hubo cambios que guardar.');
        }

        return $this->redirect('/admin/configuracion');
    }

    private function settingChanged(mixed $before, mixed $after): bool
    {
        if (is_array($before) || is_array($after)) {
            return json_encode($before) !== json_encode($after);
        }
        if (is_bool($before) || is_bool($after)) {
            return (bool) $before !== (bool) $after;
        }
        return (string) $before !== (string) $after;
    }

    private function handleLogoUpload(Request $request): ?string
    {
        $file = $request->file('logo');
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ((int) ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new ValidationException(['logo' => 'No se pudo subir el archivo del logotipo.'], 'Error al subir el logotipo.');
        }

        $maxBytes = (int) config('security.upload.logo_max_bytes', 1024 * 1024);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new ValidationException(['logo' => 'El logotipo no debe superar 1 MB.'], 'Archivo demasiado grande.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $original = (string) ($file['name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new ValidationException(['logo' => 'Archivo de logotipo no válido.'], 'Error al subir el logotipo.');
        }
        if (preg_match('/\.svgz?$/i', $original) || str_contains(strtolower($original), 'svg')) {
            throw new ValidationException(['logo' => 'No se admiten archivos SVG por seguridad.'], 'Formato no permitido.');
        }

        $info = @getimagesize($tmp);
        if ($info === false || empty($info['mime'])) {
            throw new ValidationException(['logo' => 'El archivo no es una imagen válida.'], 'Formato no permitido.');
        }
        $mime = strtolower((string) $info['mime']);
        $allowed = (array) config('security.upload.logo_mimes', [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ]);
        if ($mime === 'image/svg+xml' || !isset($allowed[$mime])) {
            throw new ValidationException(['logo' => 'Usa PNG, JPEG o WebP. SVG no está permitido.'], 'Formato no permitido.');
        }

        $source = match ($mime) {
            'image/png' => @imagecreatefrompng($tmp),
            'image/jpeg' => @imagecreatefromjpeg($tmp),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
            default => false,
        };
        if ($source === false) {
            throw new ValidationException(['logo' => 'No se pudo procesar la imagen.'], 'Error al procesar el logotipo.');
        }

        if (function_exists('imagepalettetotruecolor') && !imageistruecolor($source)) {
            imagepalettetotruecolor($source);
        }
        imagesavealpha($source, true);

        $dir = base_path('public/uploads/branding');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            imagedestroy($source);
            throw new ValidationException(['logo' => 'No se pudo preparar el directorio de cargas.'], 'Error interno al guardar el logotipo.');
        }

        $preferPng = $mime === 'image/png' || $mime === 'image/webp' || !empty($info['channels']) && (int) $info['channels'] === 4;
        $ext = $preferPng ? 'png' : 'jpg';
        $filename = 'logo-' . bin2hex(random_bytes(8)) . '.' . $ext;
        $absolute = $dir . DIRECTORY_SEPARATOR . $filename;
        $ok = $ext === 'png' ? imagepng($source, $absolute, 6) : imagejpeg($source, $absolute, 88);
        imagedestroy($source);
        if (!$ok || !is_file($absolute)) {
            throw new ValidationException(['logo' => 'No se pudo guardar el logotipo.'], 'Error al guardar el logotipo.');
        }

        $relative = '/uploads/branding/' . $filename;
        $previous = (string) $this->settings->get('logo_path', '');
        if ($previous !== '' && preg_match('#^/uploads/branding/[A-Za-z0-9._-]+$#', $previous)) {
            $oldFile = base_path('public' . $previous);
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        return $relative;
    }
}
