<?php
declare(strict_types=1);

/**
 * Structura CMS – Grundeinstellungen (Tabelle "settings")
 */

/**
 * Lädt alle Einstellungen als Schlüssel-Wert-Paare.
 *
 * @return array<string, string>
 */
function all_settings(bool $refresh = false): array
{
    static $settings = null;

    if ($settings === null || $refresh) {
        $settings = [];
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $settings[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
    }

    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $settings = all_settings();
    return array_key_exists($key, $settings) ? $settings[$key] : $default;
}

/**
 * Speichert mehrere Einstellungen dauerhaft.
 *
 * @param array<string, string> $values
 */
function save_settings(array $values): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?'
    );
    foreach ($values as $key => $value) {
        $value = (string) $value;
        $stmt->execute([(string) $key, $value, $value]);
    }
    all_settings(true);
}

/**
 * Erlaubte Dateiendungen für ein Logo aus dem Ordner public/.
 *
 * @var list<string>
 */
const SITE_LOGO_EXTENSIONS = ['svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'avif'];

/**
 * Prüft die Form eines Logo-Pfads relativ zu public/ (keine Pfadwechsel,
 * keine versteckten Dateien, erlaubte Bildendung).
 */
function site_logo_is_valid_path(string $relativePath): bool
{
    if ($relativePath === '' || strlen($relativePath) > 255 || str_contains($relativePath, '\\') || str_contains($relativePath, "\0")) {
        return false;
    }
    if (str_starts_with($relativePath, '/') || str_ends_with($relativePath, '/')) {
        return false;
    }
    foreach (explode('/', $relativePath) as $segment) {
        if ($segment === '' || str_starts_with($segment, '.') || preg_match('/[\x00-\x1F\x7F]/', $segment) === 1) {
            return false;
        }
    }
    $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
    return in_array($extension, SITE_LOGO_EXTENSIONS, true);
}

/**
 * Wahr, wenn der Pfad eine vorhandene Bilddatei innerhalb von public/ ist.
 */
function site_logo_is_allowed(string $relativePath): bool
{
    if (!site_logo_is_valid_path($relativePath)) {
        return false;
    }
    $publicDir = realpath(STRUCTURA_ROOT . '/public');
    if ($publicDir === false) {
        return false;
    }
    $file = realpath($publicDir . '/' . $relativePath);
    if ($file === false || !is_file($file)) {
        return false;
    }
    return str_starts_with($file, rtrim($publicDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);
}

/**
 * Liefert alle Bilddateien aus public/, die als Logo gewählt werden können,
 * als relative Pfade (z. B. "assets/images/logo.svg").
 *
 * @param string $includePath Bereits gespeicherter Logopfad, der immer in der Liste enthalten sein muss.
 * @return list<string>
 */
function site_logo_available_images(string $includePath = ''): array
{
    $publicDir = realpath(STRUCTURA_ROOT . '/public');
    if ($publicDir === false || !is_dir($publicDir)) {
        return [];
    }

    $images = [];
    $base = rtrim($publicDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    try {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($publicDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY,
            RecursiveIteratorIterator::CATCH_GET_CHILD
        );
        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || $file->isLink() || !$file->isFile()) {
                continue;
            }
            $real = realpath($file->getPathname());
            if ($real === false || !str_starts_with($real, $base)) {
                continue;
            }
            $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($base)));
            if (site_logo_is_valid_path($relativePath)) {
                $images[] = $relativePath;
                if (count($images) >= 500) {
                    // Die Auswahlliste bleibt überschaubar; das gespeicherte Logo wird unten ergänzt.
                    break;
                }
            }
        }
    } catch (UnexpectedValueException) {
        // Nicht lesbare Unterordner überspringen; bereits gefundene Bilder bleiben nutzbar.
    }

    // Ein gültiges gespeichertes Logo bleibt auch dann wählbar, wenn der Scan es nicht findet
    // (z. B. bei mehr als 500 Bildern oder einem nicht lesbaren Unterordner).
    if ($includePath !== '' && !in_array($includePath, $images, true) && site_logo_is_allowed($includePath)) {
        $images[] = $includePath;
    }

    sort($images, SORT_NATURAL | SORT_FLAG_CASE);
    return $images;
}

/**
 * Gespeicherter Logopfad, wenn die Datei in public/ vorhanden ist; sonst "".
 */
function site_logo_path(): string
{
    $value = trim(setting('site_logo', ''));
    return $value !== '' && site_logo_is_allowed($value) ? $value : '';
}

/**
 * Öffentliche URL für einen bereits geprüften Logo-Pfad.
 */
function site_logo_public_url(string $relativePath): string
{
    $encoded = array_map('rawurlencode', explode('/', $relativePath));
    return url('public/' . implode('/', $encoded));
}

/**
 * Öffentliche URL einer Logodatei aus public/ oder "" bei ungültigem Pfad.
 */
function site_logo_url_for(string $relativePath): string
{
    return site_logo_is_allowed($relativePath) ? site_logo_public_url($relativePath) : '';
}

/**
 * Öffentliche URL des in den Einstellungen gewählten Logos oder "".
 */
function site_logo_url(): string
{
    $path = site_logo_path();
    return $path === '' ? '' : site_logo_public_url($path);
}
