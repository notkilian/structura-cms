<?php
declare(strict_types=1);

/**
 * Structura CMS – Benutzerkonten, Rollen und Validierung
 *
 * Rollen:
 * - admin:  verwaltet Benutzer, Einstellungen und Updates
 * - editor: bearbeitet Beiträge und das eigene Konto
 *
 * Benutzerkonten werden ausschließlich im Administrationsbereich angelegt.
 * Für bestehende Installationen ohne Spalte users.role wird sie bei Bedarf
 * ergänzt; die gleichnamige SQL-Migration bleibt für das Upgrade-System da.
 */

const USER_ROLE_ADMIN = 'admin';
const USER_ROLE_EDITOR = 'editor';
const USER_USERNAME_MAX = 50;
const USER_PASSWORD_MIN = 8;
const USER_PASSWORD_MAX = 72;

/**
 * Verfügbare Rollen mit Anzeigenamen.
 *
 * @return array<string, string>
 */
function users_roles(): array
{
    return [
        USER_ROLE_ADMIN => t('users.role_admin'),
        USER_ROLE_EDITOR => t('users.role_editor'),
    ];
}

function users_valid_role(string $role): bool
{
    return in_array($role, [USER_ROLE_ADMIN, USER_ROLE_EDITOR], true);
}

/**
 * Unbekannte Rollen werden sicherheitshalber als Redakteur behandelt.
 */
function users_normalize_role(string $role): string
{
    return $role === USER_ROLE_ADMIN ? USER_ROLE_ADMIN : USER_ROLE_EDITOR;
}

function user_role_label(string $role): string
{
    return $role === USER_ROLE_ADMIN ? t('users.role_admin') : t('users.role_editor');
}

/**
 * Stellt sicher, dass die Spalte users.role vorhanden ist.
 * Gibt false zurück, wenn das Datenbankschema nicht angepasst werden kann.
 */
function users_ensure_role_column(): bool
{
    static $ready = null;

    if ($ready !== null) {
        return $ready;
    }

    try {
        $statement = db()->query("SHOW COLUMNS FROM users LIKE 'role'");
        $hasColumn = $statement !== false && $statement->fetch() !== false;
        if (!$hasColumn) {
            db()->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'admin' AFTER password_hash");
        }
        $ready = true;
    } catch (PDOException) {
        $ready = false;
    }

    return $ready;
}

/**
 * Alle Benutzerkonten, sortiert nach ID.
 *
 * @return list<array{id: int, username: string, role: string, created_at: string}>
 */
function users_all(): array
{
    if (users_ensure_role_column()) {
        $rows = db()->query('SELECT id, username, role, created_at FROM users ORDER BY id ASC')->fetchAll();
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['username'] = (string) $row['username'];
            $row['role'] = users_normalize_role((string) $row['role']);
            $row['created_at'] = (string) $row['created_at'];
        }
        unset($row);

        return $rows;
    }

    // Ältere Installation ohne role-Spalte: alle vorhandenen Konten sind Administratoren.
    $rows = db()->query('SELECT id, username, created_at FROM users ORDER BY id ASC')->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['username'] = (string) $row['username'];
        $row['role'] = USER_ROLE_ADMIN;
        $row['created_at'] = (string) $row['created_at'];
    }
    unset($row);

    return $rows;
}

/**
 * @return array{id: int, username: string, role: string, created_at: string}|null
 */
function users_find(int $id): ?array
{
    if (users_ensure_role_column()) {
        $stmt = db()->prepare('SELECT id, username, role, created_at FROM users WHERE id = ? LIMIT 1');
    } else {
        $stmt = db()->prepare('SELECT id, username, created_at FROM users WHERE id = ? LIMIT 1');
    }
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        return null;
    }

    return [
        'id' => (int) $row['id'],
        'username' => (string) $row['username'],
        'role' => array_key_exists('role', $row) ? users_normalize_role((string) $row['role']) : USER_ROLE_ADMIN,
        'created_at' => (string) $row['created_at'],
    ];
}

function users_username_exists(string $username, ?int $exceptId = null): bool
{
    if ($exceptId !== null) {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $stmt->execute([$username, $exceptId]);
    } else {
        $stmt = db()->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
    }

    return $stmt->fetch() !== false;
}

function users_count_admins(): int
{
    if (!users_ensure_role_column()) {
        return (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    return (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
}

function users_create(string $username, string $password, string $role): int
{
    if (!users_ensure_role_column()) {
        throw new RuntimeException(t('users.error_schema'));
    }

    $stmt = db()->prepare('INSERT INTO users (username, password_hash, role, created_at) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        $username,
        password_hash($password, PASSWORD_DEFAULT),
        users_normalize_role($role),
        now(),
    ]);

    return (int) db()->lastInsertId();
}

/**
 * Aktualisiert Benutzername und Rolle. Ein leeres Passwort lässt den Hash unverändert.
 */
function users_update(int $id, string $username, string $role, ?string $newPassword = null): void
{
    if (!users_ensure_role_column()) {
        throw new RuntimeException(t('users.error_schema'));
    }

    if ($newPassword !== null) {
        $stmt = db()->prepare('UPDATE users SET username = ?, role = ?, password_hash = ? WHERE id = ?');
        $stmt->execute([$username, users_normalize_role($role), password_hash($newPassword, PASSWORD_DEFAULT), $id]);
    } else {
        $stmt = db()->prepare('UPDATE users SET username = ?, role = ? WHERE id = ?');
        $stmt->execute([$username, users_normalize_role($role), $id]);
    }
}

function users_delete(int $id): void
{
    $stmt = db()->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$id]);
}

/**
 * Prüft Benutzername und liefert eine Fehlermeldung oder null.
 */
function users_validate_username(string $username): ?string
{
    if (preg_match('/^[A-Za-z0-9._-]{3,' . USER_USERNAME_MAX . '}$/', $username) !== 1) {
        return t('users.error_username_invalid');
    }

    return null;
}

/**
 * Prüft ein neues Passwort und liefert eine Fehlermeldung oder null.
 */
function users_validate_password(string $password): ?string
{
    if ($password === '') {
        return t('users.error_password_required');
    }
    if (mb_strlen($password, 'UTF-8') < USER_PASSWORD_MIN) {
        return t('users.error_new_short');
    }
    if (strlen($password) > USER_PASSWORD_MAX) {
        return t('users.error_new_long');
    }

    return null;
}

/**
 * Prüft die Passwortwiederholung und liefert eine Fehlermeldung oder null.
 */
function users_validate_password_confirm(string $password, string $confirm): ?string
{
    if ($confirm === '') {
        return t('users.error_confirm_required');
    }
    if ($confirm !== $password) {
        return t('users.error_confirm_mismatch');
    }

    return null;
}
