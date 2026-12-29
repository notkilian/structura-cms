<?php
declare(strict_types=1);

/**
 * Structura CMS – gemeinsame Initialisierung aller Administrationsseiten
 *
 * Startet die Session, setzt Sicherheits-Header, stellt sicher, dass die
 * Installation abgeschlossen ist, und erzwingt die Anmeldung. Nur die
 * öffentlichen Seiten Login und Logout setzen vor dem Einbinden die
 * Konstante STRUCTURA_AUTH_PUBLIC auf true.
 */

define('STRUCTURA_ADMIN_AREA', true);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
structura_session_start();
send_security_headers(true);

if (!is_installed()) {
    render_not_installed_page();
}

if (!defined('STRUCTURA_AUTH_PUBLIC') || STRUCTURA_AUTH_PUBLIC !== true) {
    require_admin();

    // Die Sprachumschaltung gibt es nur im angemeldeten Administrationsbereich.
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && isset($_GET['lang'])) {
        structura_handle_language_switch();
    }
}
