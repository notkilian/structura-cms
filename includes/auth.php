<?php
declare(strict_types=1);

/**
 * Structura CMS – Sessions, Anmeldung und Rollenprüfung
 *
 * Jede angemeldete Person hat eine Rolle (admin oder editor). Die Rolle wird
 * bei jeder Anfrage frisch aus der Datenbank gelesen, damit Änderungen sofort
 * greifen. Seiten mit Administratorrechten rufen require_admin_user() auf.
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
 * Fingerabdruck des Passwort-Hashes für die Session. Ändert sich der Hash
 * (z. B. nach Zurücksetzen des Passworts), werden ältere Sessions ungültig.
 */
function auth_password_fingerprint(string $passwordHash): string
{
    return hash('sha256', $passwordHash);
}

function auth_update_session_fingerprint(string $passwordHash): void
{
    $_SESSION['auth_fingerprint'] = auth_password_fingerprint($passwordHash);
}

/**
 * Leert die Anmeldedaten der aktuellen Session.
 */
function auth_clear_session_user(): void
{
    unset(
        $_SESSION['user_id'],
        $_SESSION['username'],
        $_SESSION['login_time'],
        $_SESSION['auth_fingerprint'],
        $_SESSION['admin_id'],
        $_SESSION['admin_username']
    );
}

/**
 * Liefert den aktuell angemeldeten Benutzer oder null.
 *
 * @return array{id: int, username: string, role: string, created_at: string}|null
 */
function current_user(bool $refresh = false): ?array
{
    static $user = false;

    if ($refresh) {
        $user = false;
    }
    if ($user !== false) {
        return $user;
    }

    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
        return $user = null;
    }

    try {
        if (users_ensure_role_column()) {
            $stmt = db()->prepare('SELECT id, username, role, password_hash, created_at FROM users WHERE id = ? LIMIT 1');
        } else {
            $stmt = db()->prepare('SELECT id, username, password_hash, created_at FROM users WHERE id = ? LIMIT 1');
        }
        $stmt->execute([(int) $id]);
        $row = $stmt->fetch();
    } catch (PDOException) {
        $row = false;
    }

    if (!$row) {
        auth_clear_session_user();
        return $user = null;
    }

    $fingerprint = $_SESSION['auth_fingerprint'] ?? null;
    if (!is_string($fingerprint) || $fingerprint === ''
        || !hash_equals(auth_password_fingerprint((string) $row['password_hash']), $fingerprint)) {
        auth_clear_session_user();
        return $user = null;
    }

    $user = [
        'id' => (int) $row['id'],
        'username' => (string) $row['username'],
        'role' => array_key_exists('role', $row) ? users_normalize_role((string) $row['role']) : USER_ROLE_ADMIN,
        'created_at' => (string) $row['created_at'],
    ];

    return $user;
}

/**
 * Prüft Benutzername und Passwort und meldet die Person an.
 */
function login_user(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT id, username, password_hash FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    $hash = (string) $user['password_hash'];

    // Hash-Verfahren aktualisieren, falls PHP inzwischen einen neueren Standard nutzt.
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([$hash, (int) $user['id']]);
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['username'] = (string) $user['username'];
    $_SESSION['login_time'] = time();
    $_SESSION['auth_fingerprint'] = auth_password_fingerprint($hash);

    current_user(true);
    return true;
}

/**
 * Beendet die Benutzer-Session vollständig.
 */
function logout_user(): void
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

function is_admin_user(?array $user = null): bool
{
    $user = $user ?? current_user();
    return $user !== null && ($user['role'] ?? '') === USER_ROLE_ADMIN;
}

/**
 * Schützt eine Administrationsseite: nicht angemeldete Besucher werden zum Login geleitet.
 */
function require_login(): void
{
    if (current_user() === null) {
        redirect('administrator/login.php');
    }
}

/**
 * Zeigt die 403-Seite im Administrationslayout mit Rückweg zum Dashboard.
 */
function render_admin_forbidden(): never
{
    http_response_code(403);
    if (!headers_sent()) {
        header('Content-Type: text/html; charset=UTF-8');
    }

    $pageTitle = t('error.forbidden_title');
    $topbarTitle = $pageTitle;
    $activeNav = '';
    require STRUCTURA_INCLUDES . '/admin_header.php';
    ?>
    <div class="page-head">
        <div class="page-head-text">
            <h1><?= e(t('error.forbidden_title')) ?></h1>
            <p class="page-lead"><?= e(t('error.forbidden_message')) ?></p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="<?= e(url('administrator/')) ?>"><?= svg_icon('arrow-left', 15) ?><?= e(t('nav.dashboard')) ?></a>
        </div>
    </div>
    <?php
    require STRUCTURA_INCLUDES . '/admin_footer.php';
    exit;
}

/**
 * Schützt Seiten, die nur Administratoren nutzen dürfen (Benutzer, Einstellungen, Updates).
 */
function require_admin_user(): void
{
    $user = current_user();
    if ($user === null) {
        redirect('administrator/login.php');
    }
    if (!is_admin_user($user)) {
        render_admin_forbidden();
    }
}
