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

$timezone = (string) config('app.timezone', 'Europe/Berlin');
if (!in_array($timezone, timezone_identifiers_list(), true)) {
    $timezone = 'Europe/Berlin';
}
date_default_timezone_set($timezone);

// Unerwartete Fehler werden protokolliert und als schlichte Fehlerseite ausgegeben.
set_exception_handler(static function (Throwable $exception): void {
    error_log('[Structura] ' . $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Interner Fehler – Structura</title></head><body>'
        . '<h1>Interner Fehler</h1><p>Die Anfrage konnte nicht verarbeitet werden. Bitte versuchen Sie es später erneut.</p></body></html>';
});
