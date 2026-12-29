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
 * Pfad zu einer Template-Datei. Fehlt die Datei im aktiven Template (z. B. bei
 * einem älteren eigenen Template nach einem Update), wird auf das
 * Standard-Template zurückgegriffen.
 */
function template_path(string $template): string
{
    if (!preg_match('/^[a-z0-9_-]+$/', $template)) {
        throw new InvalidArgumentException('Ungültiger Template-Name.');
    }

    $active = active_template();
    $file = STRUCTURA_ROOT . '/templates/' . $active . '/' . $template . '.php';
    if (is_file($file)) {
        return $file;
    }

    $fallback = STRUCTURA_ROOT . '/templates/default/' . $template . '.php';
    if ($active !== 'default' && is_file($fallback)) {
        return $fallback;
    }

    throw new RuntimeException('Template nicht gefunden: ' . $template);
}

/**
 * Rendert ein Template mit den übergebenen Variablen.
 *
 * @param array<string, mixed> $vars
 */
function render_template(string $template, array $vars = []): void
{
    $file = template_path($template);

    extract($vars, EXTR_SKIP);
    include $file;
}
