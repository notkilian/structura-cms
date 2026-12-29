<?php
declare(strict_types=1);

/**
 * Structura CMS – Sessions und Administrator-Authentifizierung
 */

/**
 * Startet die Session mit sicheren Cookie-Einstellungen.
 */
function structura_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_name('structura_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Liefert den aktuell angemeldeten Administrator oder null.
 */
function current_admin(bool $refresh = false): ?array
{
    static $admin = false;

    if ($refresh) {
        $admin = false;
    }
    if ($admin !== false) {
        return $admin;
    }

    $id = $_SESSION['admin_id'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return $admin = null;
    }

    $stmt = db()->prepare('SELECT id, username, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $id]);
    $row = $stmt->fetch();

    if (!$row) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['login_time']);
        return $admin = null;
    }

    $row['id'] = (int) $row['id'];
    return $admin = $row;
}

/**
 * Prüft Benutzername und Passwort und meldet den Administrator an.
 */
function login_admin(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    // Hash-Verfahren aktualisieren, falls PHP inzwischen einen neueren Standard nutzt.
    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([$newHash, (int) $user['id']]);
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['admin_id'] = (int) $user['id'];
    $_SESSION['admin_username'] = (string) $user['username'];
    $_SESSION['login_time'] = time();

    current_admin(true);
    return true;
}

/**
 * Beendet die Administrator-Session vollständig.
 */
function logout_admin(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => (string) ($params['domain'] ?? ''),
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => (bool) ($params['httponly'] ?? true),
            'samesite' => (string) ($params['samesite'] ?? 'Lax'),
        ]);
    }

    session_destroy();
}

/**
 * Schützt eine Administrationsseite: nicht angemeldete Besucher werden zum Login geleitet.
 */
function require_admin(): void
{
    if (current_admin() === null) {
        redirect('administrator/login.php');
    }
}
