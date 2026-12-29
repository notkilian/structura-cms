<?php
declare(strict_types=1);

/**
 * Structura CMS – Template-System des öffentlichen Frontends
 *
 * Templates liegen unter templates/<name>/ und werden über render_template()
 * eingebunden. Die aktive Vorlage wird in der Konfiguration festgelegt
 * (app.template), sodass später weitere Designs ergänzt werden können.
 */

function active_template(): string
{
    $template = (string) config('app.template', 'default');
    if (!preg_match('/^[a-z0-9_-]+$/', $template) || !is_dir(STRUCTURA_ROOT . '/templates/' . $template)) {
        $template = 'default';
    }
    return $template;
}

/**
 * URL für eine Datei innerhalb des aktiven Templates (z. B. style.css).
 */
function template_asset(string $path): string
{
    return url('templates/' . active_template() . '/' . ltrim($path, '/'));
}

/**
 * Rendert ein Template mit den übergebenen Variablen.
 *
 * @param array<string, mixed> $vars
 */
function render_template(string $template, array $vars = []): void
{
    if (!preg_match('/^[a-z0-9_-]+$/', $template)) {
        throw new InvalidArgumentException('Ungültiger Template-Name.');
    }

    $file = STRUCTURA_ROOT . '/templates/' . active_template() . '/' . $template . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('Template nicht gefunden: ' . $template);
    }

    extract($vars, EXTR_SKIP);
    include $file;
}
