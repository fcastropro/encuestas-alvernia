<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Motor de vistas PHP mínimo con layouts, secciones y componentes.
 * Toda salida de datos debe escaparse con e() dentro de las plantillas.
 */
final class View
{
    private ?string $layout = null;
    /** @var array<string, mixed> */
    private array $layoutData = [];
    /** @var array<string, string> */
    private array $sections = [];
    /** @var array<int, string> */
    private array $sectionStack = [];
    /** @var array<string, mixed> */
    private array $shared = [];

    public function __construct(private readonly string $basePath)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = []): string
    {
        $renderer = new self($this->basePath);
        $renderer->shared = $this->shared;
        return $renderer->renderTemplate($template, array_merge($this->shared, $data));
    }

    /** @param array<string, mixed> $data */
    private function renderTemplate(string $template, array $data): string
    {
        $content = $this->capture($template, $data);
        while ($this->layout !== null) {
            $layout = $this->layout;
            $this->layout = null;
            $this->sections['content'] = $content;
            $content = $this->capture($layout, array_merge($data, $this->layoutData));
        }
        return $content;
    }

    /** @param array<string, mixed> $data */
    private function capture(string $template, array $data): string
    {
        $file = $this->basePath . '/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Vista no encontrada: {$template}");
        }
        $level = ob_get_level();
        ob_start();
        try {
            (function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })->call($this, $file, $data);
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
        return (string) ob_get_clean();
    }

    /** @param array<string, mixed> $data */
    public function layout(string $layout, array $data = []): void
    {
        $this->layout = $layout;
        $this->layoutData = $data;
    }

    public function start(string $name): void
    {
        $this->sectionStack[] = $name;
        ob_start();
    }

    public function stop(): void
    {
        $name = array_pop($this->sectionStack);
        if ($name === null) {
            throw new RuntimeException('stop() sin start().');
        }
        $this->sections[$name] = ($this->sections[$name] ?? '') . (string) ob_get_clean();
    }

    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /** @param array<string, mixed> $data */
    public function insert(string $template, array $data = []): string
    {
        $renderer = new self($this->basePath);
        $renderer->shared = $this->shared;
        return $renderer->capture($template, array_merge($this->shared, $data));
    }
}
