<?php
declare(strict_types=1);

/**
 * Structura CMS – Kategorien, Zuordnung und Validierung
 *
 * Kategorien erscheinen im Header der öffentlichen Website und gruppieren
 * Beiträge auf eigenen Kategorieseiten. Beiträge können optional einer
 * Kategorie zugeordnet werden; wird eine Kategorie gelöscht, bleiben die
 * Beiträge erhalten und verlieren nur ihre Zuordnung.
 *
 * Für bestehende Installationen ohne Tabelle categories oder ohne Spalte
 * posts.category_id werden beide bei Bedarf ergänzt; die gleichnamige
 * SQL-Migration bleibt für das Upgrade-System da.
 */

const CATEGORY_NAME_MAX = 80;
const CATEGORY_SLUG_MAX = 120;

/**
 * Stellt sicher, dass die Tabelle categories und die Spalte posts.category_id
 * vorhanden sind. Gibt false zurück, wenn das Schema nicht angepasst werden
 * kann.
 */
function categories_ensure_schema(): bool
{
    static $ready = null;

    if ($ready !== null) {
        return $ready;
    }

    require_once __DIR__ . '/schema.php';

    try {
        $pdo = db();

        // Zuerst nur lesen und DDL ausschließlich bei tatsächlich fehlenden
        // Schema-Teilen ausführen. So funktioniert eine bereits migrierte
        // Installation auch mit einem Datenbankkonto ohne CREATE-/ALTER-Rechte.
        $table = $pdo->query("SHOW TABLES LIKE 'categories'");
        if ($table === false || $table->fetchColumn() === false) {
            $pdo->exec(structura_categories_table_statement());
        }

        $column = $pdo->query("SHOW COLUMNS FROM posts LIKE 'category_id'");
        if ($column === false || $column->fetch() === false) {
            $pdo->exec('ALTER TABLE posts ADD COLUMN category_id INT UNSIGNED NULL DEFAULT NULL AFTER published_at');
        }

        // Index und Fremdschlüssel ergänzen. Schlägt einer der beiden fehl,
        // bleibt die Kategorie-Funktion nutzbar; das Löschen setzt Zuordnungen
        // zusätzlich selbst zurück.
        try {
            $index = $pdo->query(
                "SELECT COUNT(*) FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'posts' AND INDEX_NAME = 'idx_posts_category'"
            );
            if ($index !== false && (int) $index->fetchColumn() === 0) {
                $pdo->exec('ALTER TABLE posts ADD KEY idx_posts_category (category_id)');
            }
        } catch (PDOException) {
            // Ohne Index arbeitet die Zuordnung weiterhin.
        }

        try {
            $foreignKey = $pdo->query(
                "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
                 WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'posts'
                   AND CONSTRAINT_NAME = 'fk_posts_category' AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
            );
            if ($foreignKey !== false && (int) $foreignKey->fetchColumn() === 0) {
                $pdo->exec(
                    'ALTER TABLE posts ADD CONSTRAINT fk_posts_category
                     FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL'
                );
            }
        } catch (PDOException) {
            // Ohne Fremdschlüssel bleibt das Schema nutzbar.
        }

        $ready = true;
    } catch (PDOException) {
        $ready = false;
    }

    return $ready;
}

/**
 * Alle Kategorien, alphabetisch nach Namen sortiert.
 *
 * @return list<array{id: int, name: string, slug: string, created_at: string, updated_at: string}>
 */
function categories_all(): array
{
    if (!categories_ensure_schema()) {
        return [];
    }

    $rows = db()->query(
        'SELECT id, name, slug, created_at, updated_at FROM categories ORDER BY name ASC, id ASC'
    )->fetchAll();

    return array_map('category_normalize_row', $rows);
}

/**
 * Kategorien mit der Anzahl aller zugeordneten Beiträge (auch Entwürfe).
 *
 * @return list<array{id: int, name: string, slug: string, created_at: string, updated_at: string, post_count: int}>
 */
function categories_for_admin(): array
{
    if (!categories_ensure_schema()) {
        return [];
    }

    $rows = db()->query(
        'SELECT c.id, c.name, c.slug, c.created_at, c.updated_at,
                (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS post_count
         FROM categories c
         ORDER BY c.name ASC, c.id ASC'
    )->fetchAll();

    $categories = [];
    foreach ($rows as $row) {
        $category = category_normalize_row($row);
        $category['post_count'] = (int) ($row['post_count'] ?? 0);
        $categories[] = $category;
    }

    return $categories;
}

/**
 * @param array<string, mixed> $row
 * @return array{id: int, name: string, slug: string, created_at: string, updated_at: string}
 */
function category_normalize_row(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'name' => (string) $row['name'],
        'slug' => (string) $row['slug'],
        'created_at' => (string) $row['created_at'],
        'updated_at' => (string) $row['updated_at'],
    ];
}

/**
 * Einzelne Kategorie anhand der ID laden.
 *
 * @return array{id: int, name: string, slug: string, created_at: string, updated_at: string}|null
 */
function category_find(int $id): ?array
{
    if (!categories_ensure_schema()) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, slug, created_at, updated_at FROM categories WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    return $row ? category_normalize_row($row) : null;
}

/**
 * Kategorie anhand des Slugs laden (öffentliches Frontend).
 *
 * @return array{id: int, name: string, slug: string, created_at: string, updated_at: string}|null
 */
function category_find_by_slug(string $slug): ?array
{
    if (!categories_ensure_schema()) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, slug, created_at, updated_at FROM categories WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    $row = $stmt->fetch();

    return $row ? category_normalize_row($row) : null;
}

function category_name_exists(string $name, ?int $excludeId = null): bool
{
    if (!categories_ensure_schema()) {
        return false;
    }

    if ($excludeId !== null) {
        $stmt = db()->prepare('SELECT id FROM categories WHERE name = ? AND id <> ? LIMIT 1');
        $stmt->execute([$name, $excludeId]);
    } else {
        $stmt = db()->prepare('SELECT id FROM categories WHERE name = ? LIMIT 1');
        $stmt->execute([$name]);
    }

    return $stmt->fetch() !== false;
}

function category_slug_exists(string $slug, ?int $excludeId = null): bool
{
    if (!categories_ensure_schema()) {
        return false;
    }

    if ($excludeId !== null) {
        $stmt = db()->prepare('SELECT id FROM categories WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$slug, $excludeId]);
    } else {
        $stmt = db()->prepare('SELECT id FROM categories WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
    }

    return $stmt->fetch() !== false;
}

/**
 * Erzeugt aus einem Basis-Slug einen freien, eindeutigen Slug.
 */
function category_unique_slug(string $base, ?int $excludeId = null): string
{
    $base = rtrim(substr($base, 0, CATEGORY_SLUG_MAX), '-');
    if ($base === '') {
        $base = 'kategorie';
    }

    $candidate = $base;
    $suffix = 2;

    while (category_slug_exists($candidate, $excludeId)) {
        if ($suffix > 999) {
            $random = bin2hex(random_bytes(3));
            $candidate = rtrim(substr($base, 0, CATEGORY_SLUG_MAX - 1 - strlen($random)), '-') . '-' . $random;
            break;
        }
        $tail = '-' . $suffix;
        $candidate = rtrim(substr($base, 0, CATEGORY_SLUG_MAX - strlen($tail)), '-') . $tail;
        $suffix++;
    }

    return $candidate;
}

/**
 * Anzahl aller Beiträge einer Kategorie (auch Entwürfe).
 */
function category_post_count(int $categoryId): int
{
    if (!categories_ensure_schema()) {
        return 0;
    }

    $stmt = db()->prepare('SELECT COUNT(*) FROM posts WHERE category_id = ?');
    $stmt->execute([$categoryId]);

    return (int) $stmt->fetchColumn();
}

/**
 * Validiert und normalisiert die Formulareingaben einer Kategorie.
 *
 * @param array<string, mixed> $input
 * @return array{
 *   errors: list<string>,
 *   fieldErrors: array<string, string>,
 *   data: array{name: string, slug: string},
 *   input: array{name: string, slug: string}
 * }
 */
function category_validate_input(array $input, ?int $editingId = null): array
{
    $inputName = is_string($input['name'] ?? null) ? $input['name'] : '';
    $inputSlug = is_string($input['slug'] ?? null) ? $input['slug'] : '';

    $name = trim((string) preg_replace('/\s+/u', ' ', $inputName));
    $slugRaw = trim($inputSlug);

    $errors = [];
    $fieldErrors = [];
    $addError = static function (string $field, string $message) use (&$errors, &$fieldErrors): void {
        $errors[] = $message;
        if (!isset($fieldErrors[$field])) {
            $fieldErrors[$field] = $message;
        }
    };

    if ($name === '') {
        $addError('name', t('categories.error_name_required'));
    } elseif (mb_strlen($name, 'UTF-8') > CATEGORY_NAME_MAX) {
        $addError('name', t('categories.error_name_long', ['max' => CATEGORY_NAME_MAX]));
    } elseif (category_name_exists($name, $editingId)) {
        $addError('name', t('categories.error_name_taken'));
    }

    $slug = '';
    if ($slugRaw !== '') {
        $slug = slugify($slugRaw);
        if ($slug === '') {
            $addError('slug', t('categories.error_slug_invalid'));
        } elseif (strlen($slug) > CATEGORY_SLUG_MAX) {
            $addError('slug', t('categories.error_slug_long', ['max' => CATEGORY_SLUG_MAX]));
        } elseif (category_slug_exists($slug, $editingId)) {
            $addError('slug', t('categories.error_slug_taken', ['slug' => $slug]));
        }
    } else {
        $slug = slugify($name);
        if (strlen($slug) > CATEGORY_SLUG_MAX) {
            $slug = rtrim(substr($slug, 0, CATEGORY_SLUG_MAX), '-');
        }
        if ($slug === '') {
            if ($name !== '') {
                $addError('slug', t('categories.error_slug_from_name'));
            }
        } else {
            $slug = category_unique_slug($slug, $editingId);
        }
    }

    return [
        'errors' => $errors,
        'fieldErrors' => $fieldErrors,
        'data' => [
            'name' => $name,
            'slug' => $slug,
        ],
        'input' => [
            'name' => $inputName,
            'slug' => $inputSlug,
        ],
    ];
}

/**
 * Legt eine neue Kategorie an und liefert die neue ID.
 *
 * @param array{name: string, slug: string} $data
 */
function category_create(array $data): int
{
    if (!categories_ensure_schema()) {
        throw new RuntimeException(t('categories.error_schema'));
    }

    $timestamp = now();
    $stmt = db()->prepare(
        'INSERT INTO categories (name, slug, created_at, updated_at) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$data['name'], $data['slug'], $timestamp, $timestamp]);

    return (int) db()->lastInsertId();
}

/**
 * Aktualisiert eine vorhandene Kategorie.
 *
 * @param array{name: string, slug: string} $data
 */
function category_update(int $id, array $data): void
{
    if (!categories_ensure_schema()) {
        throw new RuntimeException(t('categories.error_schema'));
    }

    if (category_find($id) === null) {
        throw new RuntimeException(t('flash.category_not_found'));
    }

    $stmt = db()->prepare('UPDATE categories SET name = ?, slug = ?, updated_at = ? WHERE id = ?');
    $stmt->execute([$data['name'], $data['slug'], now(), $id]);
}

/**
 * Löscht eine Kategorie endgültig. Beiträge bleiben erhalten und verlieren
 * ihre Zuordnung.
 */
function category_delete(int $id): bool
{
    if (!categories_ensure_schema()) {
        throw new RuntimeException(t('categories.error_schema'));
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $unlink = $pdo->prepare('UPDATE posts SET category_id = NULL WHERE category_id = ?');
        $unlink->execute([$id]);

        $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
        $stmt->execute([$id]);
        $deleted = $stmt->rowCount() > 0;

        $pdo->commit();
        return $deleted;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/**
 * Öffentliche URL einer Kategorie.
 *
 * @param array<string, mixed> $category
 */
function category_url(array $category): string
{
    return url('kategorie/' . rawurlencode((string) $category['slug']));
}
