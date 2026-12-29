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

require_once dirname(__DIR__) . '/includes/bootstrap.php';
structura_session_start();
send_security_headers(true);

if (!is_installed()) {
    render_not_installed_page();
}

if (!defined('STRUCTURA_AUTH_PUBLIC') || STRUCTURA_AUTH_PUBLIC !== true) {
    require_admin();
}
