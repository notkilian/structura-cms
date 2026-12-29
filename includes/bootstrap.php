<?php
declare(strict_types=1);

/**
 * Structura CMS – gemeinsamer Bootstrap für Frontend, Administration und Installer
 */

define('STRUCTURA_ROOT', dirname(__DIR__));
define('STRUCTURA_INCLUDES', __DIR__);
define('STRUCTURA_VERSION', '1.0.0');

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/posts.php';
require_once __DIR__ . '/template.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/i18n.php';

// Sprachwahl über ?lang=<code> wird vor jeder Ausgabe verarbeitet.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['lang'])) {
    structura_handle_language_switch();
}

$timezone = (string) config('app.timezone', 'Europe/Berlin');
if (!in_array($timezone, timezone_identifiers_list(), true)) {
    $timezone = 'Europe/Berlin';
}
date_default_timezone_set($timezone);

// Unerwartete Fehler werden protokolliert und als schlichte Fehlerseite ausgegeben.
set_exception_handler(static function (Throwable $exception): void {
    error_log('[Structura] ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
    try {
        $htmlLang = language_html_code();
        $title = t('error.500_title');
        $message = t('error.500_message');
    } catch (Throwable) {
        $htmlLang = 'de';
        $title = 'Interner Fehler';
        $message = 'Die Anfrage konnte nicht verarbeitet werden. Bitte versuchen Sie es später erneut.';
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="' . e($htmlLang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . ' – Structura</title></head><body>'
        . '<h1>' . e($title) . '</h1><p>' . e($message) . '</p></body></html>';
});
