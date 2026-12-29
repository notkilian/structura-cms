<?php
declare(strict_types=1);

/**
 * Structura CMS – gemeinsame Hilfsfunktionen
 *
 * Enthält Basis-Helfer für Konfiguration, URLs, Escaping, Formatierung,
 * Flash-Nachrichten und CSRF-Schutz.
 */

const STRUCTURA_CONFIG_FILE = __DIR__ . '/config.php';

/**
 * Liest Werte aus includes/config.php (Punktnotation, z. B. "db.host").
 */
function config(?string $path = null, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        if (!is_file(STRUCTURA_CONFIG_FILE)) {
            $config = false;
        } else {
            $loaded = require STRUCTURA_CONFIG_FILE;
            $config = is_array($loaded) ? $loaded : false;
        }
    }

    if ($path === null) {
        return $config === false ? $default : $config;
    }

    $value = $config === false ? null : $config;
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }

    return $value;
}

/**
 * Prüft, ob Structura installiert ist (Konfigurationsdatei vorhanden).
 */
function is_installed(): bool
{
    $config = config();
    return is_array($config) && !empty($config['installed']);
}

/**
 * Escaping für HTML-Ausgaben.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Basis-Pfad der Installation ("" im Wurzelverzeichnis, z. B. "/structura" im Unterordner).
 */
function base_path(): string
{
    return rtrim((string) config('app.base_path', ''), '/');
}

/**
 * Erzeugt eine anwendungsinterne URL.
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return $path === '' ? base_path() . '/' : base_path() . '/' . $path;
}

/**
 * Ergibt die Startadresse der Website, wenn sie über diese Anfrage erreichbar ist.
 */
function absolute_url(string $path = '/'): string
{
    $scheme = is_https() ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
    return $scheme . '://' . $host . url($path);
}

/**
 * Leitet auf eine anwendungsinterne Adresse um und beendet die Anfrage.
 */
function redirect(string $path): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    if (!headers_sent()) {
        header('Location: ' . $target, true, 302);
    }
    exit;
}

function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $proto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($proto === 'https') {
            return true;
        }
    }
    return false;
}

/**
 * Setzt grundlegende Sicherheits-Header.
 */
function send_security_headers(bool $admin = false, bool $noStore = false): void
{
    if (headers_sent()) {
        return;
    }

    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }

    if ($admin || $noStore) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

/**
 * Beendet die Anfrage mit einer schlichten Fehlermeldung.
 */
function abort_request(int $status, string $title, string $message): never
{
    http_response_code($status);
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="' . e(language_html_code()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>'
        . e($title) . ' – Structura</title></head><body><h1>' . e($title) . '</h1><p>' . e($message) . '</p></body></html>';
    exit;
}

/**
 * Liest einen GET-Parameter als getrimmten Text.
 */
function query_string(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/**
 * Liest einen POST-Parameter als Text.
 */
function post_string(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? $value : $default;
}

/**
 * Aktueller Zeitstempel im Format der Datenbank (Website-Zeitzone).
 */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/**
 * Formatiert einen Datenbank-Zeitstempel für die Anzeige.
 * Ohne Formatangabe gilt das Kurzformat der aktuellen Sprache.
 */
function format_date(?string $datetime, ?string $format = null, string $fallback = '–'): string
{
    if ($datetime === null || $datetime === '') {
        return $fallback;
    }
    $format = $format ?? (string) language_meta('date_short', 'd.m.Y H:i');
    try {
        return (new DateTimeImmutable($datetime))->format($format);
    } catch (Exception) {
        return $fallback;
    }
}

/**
 * Datum im Langformat der aktuellen Sprache, z. B. "28. Dezember 2026"
 * oder "December 28, 2026".
 */
function format_date_long(?string $datetime, string $fallback = '–'): string
{
    if ($datetime === null || $datetime === '') {
        return $fallback;
    }
    try {
        $date = new DateTimeImmutable($datetime);
    } catch (Exception) {
        return $fallback;
    }

    $meta = language_meta();
    $months = is_array($meta['months'] ?? null) ? $meta['months'] : [];
    $month = (string) ($months[(int) $date->format('n')] ?? $date->format('m'));
    $pattern = (string) ($meta['date_long'] ?? '{j}. {F} {Y}');

    return strtr($pattern, [
        '{j}' => $date->format('j'),
        '{n}' => $date->format('n'),
        '{m}' => $date->format('m'),
        '{Y}' => $date->format('Y'),
        '{F}' => $month,
    ]);
}

/**
 * Kurzer Textauszug aus dem Beitragsinhalt.
 */
function excerpt(string $text, int $limit = 220): string
{
    $clean = trim((string) preg_replace('/\s+/u', ' ', $text));
    if ($clean === '' || $limit < 1) {
        return '';
    }
    if (mb_strlen($clean, 'UTF-8') <= $limit) {
        return $clean;
    }
    $cut = mb_substr($clean, 0, $limit, 'UTF-8');
    $space = mb_strrpos($cut, ' ', 0, 'UTF-8');
    if ($space !== false && $space > (int) ($limit * 0.6)) {
        $cut = mb_substr($cut, 0, $space, 'UTF-8');
    }
    return rtrim($cut, " \t\n\r\0\x0B.,;:!?-–—") . '…';
}

/**
 * Teilt einen Beitragstext in Absätze (getrennt durch Leerzeilen).
 *
 * @return list<string>
 */
function text_paragraphs(string $content): array
{
    $content = trim(str_replace(["\r\n", "\r"], "\n", $content));
    if ($content === '') {
        return [];
    }
    $parts = preg_split('/\n{2,}/', $content) ?: [];
    $paragraphs = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $paragraphs[] = $part;
        }
    }
    return $paragraphs;
}

/**
 * Wandelt Text in einen sicheren URL-Slug um (Kleinbuchstaben, Zahlen, Bindestriche).
 */
function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');

    // Symbole und Emojis entfernen, damit nur Buchstaben, Ziffern und Trennzeichen übrig bleiben.
    $cleaned = preg_replace('/[^\p{L}\p{M}\p{N}\s_-]+/u', ' ', $text);
    if (is_string($cleaned)) {
        $text = $cleaned;
    }

    // Deutsche Umlaute und Sonderfälle umschreiben, danach weitere lateinische Akzente auflösen.
    $text = strtr($text, [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
        'æ' => 'ae', 'œ' => 'oe', 'ø' => 'o', 'å' => 'a',
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ā' => 'a', 'ă' => 'a', 'ą' => 'a',
        'ç' => 'c', 'ć' => 'c', 'ĉ' => 'c', 'ċ' => 'c', 'č' => 'c',
        'ď' => 'd', 'đ' => 'd',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ĕ' => 'e', 'ė' => 'e', 'ę' => 'e', 'ě' => 'e',
        'ĝ' => 'g', 'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g',
        'ĥ' => 'h', 'ħ' => 'h',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ĩ' => 'i', 'ī' => 'i', 'ĭ' => 'i', 'į' => 'i', 'ı' => 'i',
        'ĵ' => 'j', 'ķ' => 'k',
        'ĺ' => 'l', 'ļ' => 'l', 'ľ' => 'l', 'ŀ' => 'l', 'ł' => 'l',
        'ñ' => 'n', 'ń' => 'n', 'ņ' => 'n', 'ň' => 'n',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ō' => 'o', 'ŏ' => 'o', 'ő' => 'o',
        'ŕ' => 'r', 'ŗ' => 'r', 'ř' => 'r',
        'ś' => 's', 'ŝ' => 's', 'ş' => 's', 'š' => 's', 'ș' => 's',
        'ţ' => 't', 'ť' => 't', 'ŧ' => 't', 'ț' => 't',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ū' => 'u', 'ŭ' => 'u', 'ů' => 'u', 'ű' => 'u', 'ų' => 'u',
        'ŵ' => 'w', 'ý' => 'y', 'ÿ' => 'y', 'ŷ' => 'y',
        'ź' => 'z', 'ż' => 'z', 'ž' => 'z',
    ]);

    if (class_exists('Normalizer')) {
        $decomposed = Normalizer::normalize($text, Normalizer::FORM_D);
        if (is_string($decomposed)) {
            $stripped = preg_replace('/\p{Mn}+/u', '', $decomposed);
            if (is_string($stripped)) {
                $text = $stripped;
            }
        }
    }

    $text = (string) preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function is_valid_slug(string $slug): bool
{
    return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1;
}

/**
 * Prüft, ob eine PDO-Ausnahme von einer verletzten Eindeutigkeitsregel stammt (SQLSTATE 23000).
 */
function is_unique_violation(PDOException $exception): bool
{
    return ($exception->errorInfo[0] ?? (string) $exception->getCode()) === '23000';
}

/**
 * Speichert eine Flash-Nachricht für die nächste Anfrage.
 */
function flash(string $type, string $message): void
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        $_SESSION['flash'] = [];
    }
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Liefert alle gespeicherten Flash-Nachrichten und leert den Speicher.
 *
 * @return list<array{type: string, message: string}>
 */
function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return is_array($items) ? $items : [];
}

/**
 * CSRF-Token der aktuellen Session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $token = $_POST['_csrf'] ?? '';
    return is_string($token)
        && $token !== ''
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Bricht bei ungültigem CSRF-Token mit HTTP 400 ab.
 */
function verify_csrf(): void
{
    if (!csrf_valid()) {
        abort_request(
            400,
            t('error.csrf_title'),
            t('error.csrf_message')
        );
    }
}

/**
 * Öffentliche URL eines Beitrags.
 */
function post_url(array $post): string
{
    return url('beitrag/' . rawurlencode((string) $post['slug']));
}

/**
 * Ermittelt den Installationspfad, wenn noch keine Konfiguration existiert.
 */
function guess_base_path(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $pos = strpos($script, '/administrator/');
    $dir = $pos !== false ? substr($script, 0, $pos) : dirname($script);
    $dir = rtrim($dir, '/');
    return ($dir === '.' || $dir === '\\') ? '' : $dir;
}

/**
 * Zeigt einen Hinweis an, solange Structura noch nicht installiert ist.
 */
function render_not_installed_page(): never
{
    http_response_code(503);
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
        header('Retry-After: 60');
    }
    $installer = guess_base_path() . '/install.php';
    echo '<!doctype html><html lang="' . e(language_html_code()) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e(t('not_installed.title')) . '</title></head><body>'
        . '<h1>' . e(t('not_installed.heading')) . '</h1>'
        . '<p>' . e(t('not_installed.text')) . '</p>'
        . '<p><a href="' . e($installer) . '">' . e(t('not_installed.link')) . '</a></p>'
        . '</body></html>';
    exit;
}
