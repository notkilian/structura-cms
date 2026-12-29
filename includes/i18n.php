<?php
declare(strict_types=1);

/**
 * Structura CMS – Sprachen und Übersetzungen
 *
 * Die Sprachpakete liegen als Kern-Dateien unter includes/lang/<code>.php.
 * Die gewählte Sprache wird nie in einer Datei gespeichert, sondern:
 * - im Browser-Cookie (Sprachwahl oben rechts in der Administration; gilt nur dort),
 * - als Standardsprache der Website in der Datenbank (settings.site_language).
 * Frontend, Anmeldung und Installer verwenden immer die Website-Sprache.
 * Ein Update, das die Kern-Dateien überschreibt, lässt die Sprachwahl intakt.
 */

const STRUCTURA_DEFAULT_LANGUAGE = 'de';
const STRUCTURA_CORE_LANGUAGES = ['de', 'en', 'fr', 'es', 'zh'];
const STRUCTURA_LANGUAGE_COOKIE = 'structura_lang';
const STRUCTURA_LANGUAGE_COOKIE_LIFETIME = 31536000; // 1 Jahr

/**
 * Lädt ein Sprachpaket (Metadaten und Texte) aus includes/lang/<code>.php.
 *
 * @return array{meta: array<string, mixed>, strings: array<string, string>}|null
 */
function language_pack(string $code): ?array
{
    static $packs = [];

    $code = strtolower($code);
    if (preg_match('/^[a-z]{2}$/', $code) !== 1) {
        return null;
    }
    if (!array_key_exists($code, $packs)) {
        $file = __DIR__ . '/lang/' . $code . '.php';
        $data = is_file($file) ? require $file : null;
        $packs[$code] = (is_array($data) && isset($data['meta'], $data['strings']) && is_array($data['meta']) && is_array($data['strings']))
            ? $data
            : null;
    }

    return $packs[$code];
}

/**
 * Alle verfügbaren Sprachen mit ihren Metadaten, in fester Reihenfolge.
 *
 * @return array<string, array<string, mixed>>
 */
function available_languages(): array
{
    static $languages = null;

    if ($languages === null) {
        $languages = [];
        foreach (STRUCTURA_CORE_LANGUAGES as $code) {
            $pack = language_pack($code);
            if ($pack !== null) {
                $languages[$code] = $pack['meta'];
            }
        }
    }

    return $languages;
}

function is_valid_language(string $code): bool
{
    return array_key_exists(strtolower($code), available_languages());
}

/**
 * Wahr, wenn die Anfrage innerhalb der Administration läuft. Die Konstante
 * wird in administrator/_init.php gesetzt, also auch für die Login-Seite.
 */
function is_admin_area(): bool
{
    return defined('STRUCTURA_ADMIN_AREA') && STRUCTURA_ADMIN_AREA === true;
}

/**
 * Aktuelle Sprache der Anfrage.
 *
 * Im Administrationsbereich gilt zuerst die persönliche Sprachwahl aus dem
 * Cookie. Überall sonst (Frontend, Installer, Fehlerseiten) gilt allein die
 * Website-Sprache aus der Datenbank, danach Deutsch.
 */
function current_language(bool $refresh = false): string
{
    static $language = null;

    if ($language !== null && !$refresh) {
        return $language;
    }

    if (is_admin_area()) {
        $cookie = $_COOKIE[STRUCTURA_LANGUAGE_COOKIE] ?? null;
        if (is_string($cookie)) {
            $candidate = strtolower(trim($cookie));
            if (is_valid_language($candidate)) {
                return $language = $candidate;
            }
        }
    }

    if (is_installed()) {
        try {
            $siteLanguage = strtolower(trim(setting('site_language', STRUCTURA_DEFAULT_LANGUAGE)));
            if (is_valid_language($siteLanguage)) {
                return $language = $siteLanguage;
            }
        } catch (Throwable) {
            // Datenbank nicht erreichbar: Standardsprache verwenden.
        }
    }

    return $language = STRUCTURA_DEFAULT_LANGUAGE;
}

/**
 * Metadaten der aktuellen Sprache oder ein einzelner Wert daraus.
 */
function language_meta(?string $key = null, mixed $default = null): mixed
{
    $pack = language_pack(current_language());
    $meta = $pack['meta'] ?? [];

    if ($key === null) {
        return $meta;
    }

    return $meta[$key] ?? $default;
}

/**
 * Sprachcode für das HTML-Attribut lang (z. B. "de", "zh-CN").
 */
function language_html_code(): string
{
    return (string) language_meta('html_lang', current_language());
}

/**
 * Anzeigename einer Sprache in ihrer eigenen Sprache (z. B. "Français").
 */
function language_name(?string $code = null): string
{
    $code = strtolower(trim((string) ($code ?? current_language())));
    if ($code === '') {
        $code = current_language();
    }
    $languages = available_languages();
    return (string) ($languages[$code]['name'] ?? strtoupper($code));
}

/**
 * Speichert die Sprachwahl für die Administration im Cookie dieses Browsers.
 */
function set_language(string $code): bool
{
    $code = strtolower($code);
    if (!is_valid_language($code)) {
        return false;
    }

    $_COOKIE[STRUCTURA_LANGUAGE_COOKIE] = $code;

    if (!headers_sent()) {
        setcookie(STRUCTURA_LANGUAGE_COOKIE, $code, [
            'expires' => time() + STRUCTURA_LANGUAGE_COOKIE_LIFETIME,
            'path' => base_path() !== '' ? base_path() . '/' : '/',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    current_language(true);
    return true;
}

/**
 * Aktueller Pfad mit Query-String, ohne den Parameter "lang".
 * Beginnt mit "/" und enthält den Basis-Pfad der Installation.
 */
function language_current_url(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $path = parse_url($uri, PHP_URL_PATH);
    $path = is_string($path) && $path !== '' ? $path : '/';
    // Genau ein führender Schrägstrich: Backslashes gelten in Browsern wie "/"
    // und dürfen nicht zu einer Adresse wie "//fremde-domain" führen.
    $path = '/' . ltrim(str_replace('\\', '/', $path), '/');

    $query = parse_url($uri, PHP_URL_QUERY);
    $params = [];
    if (is_string($query) && $query !== '') {
        parse_str($query, $params);
        unset($params['lang']);
    }

    $queryString = http_build_query($params);
    $url = $path . ($queryString !== '' ? '?' . $queryString : '');

    return str_replace(["\r", "\n"], '', $url);
}

/**
 * Link, der dieselbe Seite in einer anderen Sprache öffnet.
 */
function language_switch_url(string $code): string
{
    $current = language_current_url();
    $separator = str_contains($current, '?') ? '&' : '?';
    return $current . $separator . 'lang=' . rawurlencode(strtolower($code));
}

/**
 * Verarbeitet eine Sprachumschaltung per ?lang=<code> im angemeldeten
 * Administrationsbereich und leitet auf dieselbe Adresse ohne den Parameter um.
 */
function structura_handle_language_switch(): void
{
    if (!is_admin_area()) {
        return;
    }

    $requested = is_string($_GET['lang'] ?? null) ? strtolower(trim((string) $_GET['lang'])) : '';
    if (is_valid_language($requested)) {
        set_language($requested);
    }

    if (!headers_sent()) {
        header('Location: ' . language_current_url(), true, 302);
    }
    exit;
}

/**
 * Text in der aktuellen Sprache. Platzhalter der Form {name} werden ersetzt.
 * Fehlt ein Schlüssel, wird der deutsche Text verwendet.
 *
 * @param array<string, string|int> $params
 */
function t(string $key, array $params = []): string
{
    static $strings = [];

    $language = current_language();
    if (!isset($strings[$language])) {
        $pack = language_pack($language);
        $strings[$language] = $pack['strings'] ?? [];
    }

    if (array_key_exists($key, $strings[$language])) {
        $text = (string) $strings[$language][$key];
    } else {
        $fallback = language_pack(STRUCTURA_DEFAULT_LANGUAGE);
        $text = (string) ($fallback['strings'][$key] ?? $key);
    }

    if ($params !== []) {
        $replace = [];
        foreach ($params as $name => $value) {
            $replace['{' . $name . '}'] = (string) $value;
        }
        $text = strtr($text, $replace);
    }

    return $text;
}

/**
 * Text mit Code-Bausteinen: benannte Platzhalter wie {config} werden als
 * <code>…</code> eingesetzt. Der übrige Text und alle weiteren Parameter
 * werden für die HTML-Ausgabe escaped.
 *
 * @param array<string, string> $codes
 * @param array<string, string|int> $params
 */
function t_code(string $key, array $codes = [], array $params = []): string
{
    $replace = [];
    $codeHtml = [];
    $index = 0;
    foreach ($codes as $name => $code) {
        $token = "\x01code" . $index . "\x02";
        $replace[$name] = $token;
        $codeHtml[$token] = '<code>' . e((string) $code) . '</code>';
        $index++;
    }

    $html = e(t($key, $replace + $params));
    return strtr($html, $codeHtml);
}

/**
 * Text mit Einzahl/Mehrzahl: erwartet die Schlüssel <key>_one und <key>_many.
 * {count} wird automatisch gesetzt. Französisch behandelt 0 als Einzahl.
 *
 * @param array<string, string|int> $params
 */
function t_plural(string $key, int $count, array $params = []): string
{
    $zeroIsOne = (bool) language_meta('plural_zero_one', false);
    $form = ($count === 1 || ($count === 0 && $zeroIsOne)) ? 'one' : 'many';

    return t($key . '_' . $form, ['count' => $count] + $params);
}

/**
 * Setzt einen Text in die typografischen Anführungszeichen der Sprache.
 */
function quote_text(string $text): string
{
    return t('common.quote', ['text' => $text]);
}

/**
 * Zahl mit länderspezifischem Tausendertrennzeichen.
 */
function format_number(int $number): string
{
    $separator = (string) language_meta('thousands_sep', '.');
    return number_format($number, 0, ',', $separator);
}

/**
 * Sprachumschaltung (Details-Menü) für die obere rechte Ecke.
 * Funktioniert ohne JavaScript und ohne externe Ressourcen.
 */
function language_switcher(string $class = ''): string
{
    $current = current_language();
    $languages = available_languages();
    $currentName = language_name($current);

    $html = '<details class="lang-switch' . ($class !== '' ? ' ' . e($class) : '') . '">';
    $html .= '<summary class="lang-switch-toggle" aria-label="' . e(t('language.choose_current', ['language' => $currentName])) . '">';
    $html .= svg_icon('globe', 15);
    $html .= '<span class="lang-switch-code" aria-hidden="true">' . e(strtoupper($current)) . '</span>';
    $html .= svg_icon('chevron-down', 13);
    $html .= '</summary>';
    $html .= '<ul class="lang-switch-menu" aria-label="' . e(t('language.label')) . '">';

    foreach ($languages as $code => $meta) {
        $isCurrent = $code === $current;
        $htmlLang = (string) ($meta['html_lang'] ?? $code);
        $name = (string) ($meta['name'] ?? strtoupper($code));

        $html .= '<li><a class="lang-switch-item' . ($isCurrent ? ' is-current' : '') . '"'
            . ' href="' . e(language_switch_url($code)) . '"'
            . ' hreflang="' . e($htmlLang) . '" lang="' . e($htmlLang) . '"'
            . ($isCurrent ? ' aria-current="true"' : '') . '>'
            . '<span class="lang-switch-name">' . e($name) . '</span>'
            . ($isCurrent ? '<span class="lang-switch-check" aria-hidden="true">' . svg_icon('check', 14) . '</span>' : '')
            . '</a></li>';
    }

    $html .= '</ul></details>';

    return $html;
}
