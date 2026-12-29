<?php
declare(strict_types=1);

/**
 * Structura CMS – Beitragsdaten und Validierung
 */

const POST_TITLE_MAX = 200;
const POST_SLUG_MAX = 200;
const POST_CONTENT_MAX = 1000000;

/**
 * Kennzahlen für Dashboard und Übersicht.
 *
 * @return array{total: int, published: int, drafts: int}
 */
function post_counts(): array
{
    $row = db()->query(
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(published = 1), 0) AS published,
                COALESCE(SUM(published = 0), 0) AS drafts
         FROM posts'
    )->fetch();

    return [
        'total' => (int) ($row['total'] ?? 0),
        'published' => (int) ($row['published'] ?? 0),
        'drafts' => (int) ($row['drafts'] ?? 0),
    ];
}

/**
 * Zuletzt bearbeitete Beiträge.
 *
 * @return list<array<string, mixed>>
 */
function posts_recent(int $limit = 5): array
{
    $limit = max(1, min(50, $limit));
    return db()->query(
        'SELECT id, title, slug, published, created_at, updated_at
         FROM posts
         ORDER BY updated_at DESC, id DESC
         LIMIT ' . $limit
    )->fetchAll();
}

/**
 * Veröffentlichte Beiträge für das öffentliche Frontend, optional auf eine
 * Kategorie eingeschränkt.
 *
 * @return list<array<string, mixed>>
 */
function posts_published(?int $categoryId = null): array
{
    $withCategory = categories_ensure_schema();
    if ($categoryId !== null && !$withCategory) {
        return [];
    }

    $fields = 'id, title, slug, content, published_at, created_at' . ($withCategory ? ', category_id' : '');
    $sql = 'SELECT ' . $fields . ' FROM posts WHERE published = 1';
    $params = [];
    if ($categoryId !== null) {
        $sql .= ' AND category_id = ?';
        $params[] = $categoryId;
    }
    $sql .= ' ORDER BY published_at DESC, id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $posts = $stmt->fetchAll();
    foreach ($posts as &$post) {
        $post['id'] = (int) $post['id'];
        $post['category_id'] = isset($post['category_id']) ? (int) $post['category_id'] : null;
    }
    unset($post);

    return $posts;
}

/**
 * Beitragsliste für den Administrationsbereich mit Suche und Statusfilter.
 *
 * @return list<array<string, mixed>>
 */
function posts_for_admin(string $search = '', string $status = '', ?int $categoryId = null): array
{
    $withCategory = categories_ensure_schema();
    if ($categoryId !== null && !$withCategory) {
        return [];
    }

    $fields = 'id, title, slug, published, created_at, updated_at' . ($withCategory ? ', category_id' : '');
    $sql = 'SELECT ' . $fields . ' FROM posts';
    $where = [];
    $params = [];

    if ($search !== '') {
        // Platzhalterzeichen in LIKE maskieren (Backslash ist das Standard-Escapezeichen in MySQL/MariaDB).
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $where[] = 'title LIKE ?';
        $params[] = '%' . $escaped . '%';
    }

    if ($status === 'published') {
        $where[] = 'published = 1';
    } elseif ($status === 'draft') {
        $where[] = 'published = 0';
    }

    if ($categoryId !== null) {
        $where[] = 'category_id = ?';
        $params[] = $categoryId;
    }

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY updated_at DESC, id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    $posts = $stmt->fetchAll();
    foreach ($posts as &$post) {
        $post['id'] = (int) $post['id'];
        $post['published'] = (int) $post['published'];
        $post['category_id'] = isset($post['category_id']) ? (int) $post['category_id'] : null;
    }
    unset($post);

    return $posts;
}

/**
 * Einzelnen Beitrag anhand der ID laden.
 *
 * @return array<string, mixed>|null
 */
function post_find(int $id): ?array
{
    $withCategory = categories_ensure_schema();
    $fields = 'id, title, slug, content, published, published_at, created_at, updated_at'
        . ($withCategory ? ', category_id' : '');
    $stmt = db()->prepare(
        'SELECT ' . $fields . ' FROM posts WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $post = $stmt->fetch();

    if (!$post) {
        return null;
    }

    $post['id'] = (int) $post['id'];
    $post['published'] = (int) $post['published'];
    $post['category_id'] = isset($post['category_id']) ? (int) $post['category_id'] : null;
    return $post;
}

/**
 * Veröffentlichten Beitrag anhand des Slugs laden (öffentliches Frontend).
 *
 * @return array<string, mixed>|null
 */
function post_find_published_by_slug(string $slug): ?array
{
    $withCategory = categories_ensure_schema();
    $fields = 'id, title, slug, content, published_at, created_at, updated_at'
        . ($withCategory ? ', category_id' : '');
    $stmt = db()->prepare(
        'SELECT ' . $fields . ' FROM posts WHERE slug = ? AND published = 1 LIMIT 1'
    );
    $stmt->execute([$slug]);
    $post = $stmt->fetch();

    if (!$post) {
        return null;
    }

    $post['id'] = (int) $post['id'];
    $post['category_id'] = isset($post['category_id']) ? (int) $post['category_id'] : null;
    return $post;
}

/**
 * Zeitpunkt der letzten Veröffentlichung.
 */
function latest_publication_date(): ?string
{
    $value = db()->query('SELECT MAX(published_at) FROM posts WHERE published = 1')->fetchColumn();
    return is_string($value) && $value !== '' ? $value : null;
}

function slug_exists(string $slug, ?int $excludeId = null): bool
{
    if ($excludeId === null) {
        $stmt = db()->prepare('SELECT 1 FROM posts WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
    } else {
        $stmt = db()->prepare('SELECT 1 FROM posts WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$slug, $excludeId]);
    }
    return (bool) $stmt->fetchColumn();
}

/**
 * Erzeugt aus einem Basis-Slug einen freien, eindeutigen Slug.
 */
function post_unique_slug(string $base, ?int $excludeId = null): string
{
    // Der Basis-Slug wird so gekürzt, dass Basis und Endung zusammen nie POST_SLUG_MAX überschreiten.
    $base = rtrim(substr($base, 0, POST_SLUG_MAX), '-');
    if ($base === '') {
        $base = 'beitrag';
    }

    $candidate = $base;
    $suffix = 2;

    while (slug_exists($candidate, $excludeId)) {
        if ($suffix > 999) {
            $random = bin2hex(random_bytes(3));
            $candidate = rtrim(substr($base, 0, POST_SLUG_MAX - 1 - strlen($random)), '-') . '-' . $random;
            break;
        }
        $tail = '-' . $suffix;
        $candidate = rtrim(substr($base, 0, POST_SLUG_MAX - strlen($tail)), '-') . $tail;
        $suffix++;
    }

    return $candidate;
}

/**
 * Validiert und normalisiert die Formulareingaben eines Beitrags.
 *
 * @param array<string, mixed> $input
 * @return array{
 *   errors: list<string>,
 *   fieldErrors: array<string, string>,
 *   data: array{title: string, slug: string, content: string, published: int, category_id: int|null},
 *   input: array{title: string, slug: string, content: string, published: string, category_id: string}
 * }
 */
function post_validate_input(array $input, ?int $editingId = null): array
{
    $inputTitle = is_string($input['title'] ?? null) ? $input['title'] : '';
    $inputSlug = is_string($input['slug'] ?? null) ? $input['slug'] : '';
    $inputContent = is_string($input['content'] ?? null) ? $input['content'] : '';
    $rawPublished = $input['published'] ?? '0';
    if (!is_string($rawPublished) && !is_int($rawPublished)) {
        $rawPublished = '';
    }
    $rawPublished = (string) $rawPublished;
    $rawCategory = $input['category_id'] ?? '';
    if (!is_string($rawCategory) && !is_int($rawCategory)) {
        $rawCategory = '';
    }
    $rawCategory = trim((string) $rawCategory);
    if ($rawCategory === '0') {
        $rawCategory = '';
    }

    $title = trim($inputTitle);
    $slugRaw = trim($inputSlug);
    $content = rtrim(str_replace(["\r\n", "\r"], "\n", $inputContent));
    $published = $rawPublished === '1' ? 1 : 0;

    $errors = [];
    $fieldErrors = [];
    $addError = static function (string $field, string $message) use (&$errors, &$fieldErrors): void {
        $errors[] = $message;
        if (!isset($fieldErrors[$field])) {
            $fieldErrors[$field] = $message;
        }
    };

    if ($title === '') {
        $addError('title', t('validation.title_required'));
    } elseif (mb_strlen($title, 'UTF-8') > POST_TITLE_MAX) {
        $addError('title', t('validation.title_long', ['max' => POST_TITLE_MAX]));
    }

    if (mb_strlen($content, 'UTF-8') > POST_CONTENT_MAX) {
        $addError('content', t('validation.content_long', ['max' => format_number(POST_CONTENT_MAX)]));
    }

    if (!in_array($rawPublished, ['0', '1'], true)) {
        $addError('published', t('validation.status_invalid'));
    }

    $categoryId = null;
    if ($rawCategory !== '') {
        if (ctype_digit($rawCategory) && (int) $rawCategory > 0) {
            $categoryId = (int) $rawCategory;
        }
        if ($categoryId === null || category_find($categoryId) === null) {
            $addError('category_id', t('validation.category_invalid'));
            $categoryId = null;
        }
    }

    $slug = '';
    if ($slugRaw !== '') {
        $slug = slugify($slugRaw);
        if ($slug === '') {
            $addError('slug', t('validation.slug_invalid'));
        } elseif (strlen($slug) > POST_SLUG_MAX) {
            $addError('slug', t('validation.slug_long', ['max' => POST_SLUG_MAX]));
        } elseif (slug_exists($slug, $editingId)) {
            $addError('slug', t('validation.slug_taken', ['slug' => $slug]));
        }
    } else {
        $slug = slugify($title);
        if (strlen($slug) > POST_SLUG_MAX) {
            $slug = rtrim(substr($slug, 0, POST_SLUG_MAX), '-');
        }
        if ($slug === '') {
            if ($title !== '') {
                $addError('slug', t('validation.slug_from_title'));
            }
        } else {
            $slug = post_unique_slug($slug, $editingId);
        }
    }

    return [
        'errors' => $errors,
        'fieldErrors' => $fieldErrors,
        'data' => [
            'title' => $title,
            'slug' => $slug,
            'content' => $content,
            'published' => $published,
            'category_id' => $categoryId,
        ],
        'input' => [
            'title' => $inputTitle,
            'slug' => $inputSlug,
            'content' => $inputContent,
            'published' => $rawPublished,
            'category_id' => $rawCategory,
        ],
    ];
}

/**
 * Legt einen neuen Beitrag an und liefert die neue ID.
 *
 * @param array{title: string, slug: string, content: string, published: int, category_id?: int|null} $data
 */
function post_create(array $data): int
{
    $timestamp = now();
    $published = !empty($data['published']) ? 1 : 0;
    $withCategory = categories_ensure_schema();
    $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : null;
    if ($categoryId !== null && !$withCategory) {
        $categoryId = null;
    }

    if ($withCategory) {
        $stmt = db()->prepare(
            'INSERT INTO posts (title, slug, content, category_id, published, published_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $categoryId,
            $published,
            $published === 1 ? $timestamp : null,
            $timestamp,
            $timestamp,
        ]);
    } else {
        $stmt = db()->prepare(
            'INSERT INTO posts (title, slug, content, published, published_at, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $published,
            $published === 1 ? $timestamp : null,
            $timestamp,
            $timestamp,
        ]);
    }

    return (int) db()->lastInsertId();
}

/**
 * Aktualisiert einen vorhandenen Beitrag.
 *
 * @param array{title: string, slug: string, content: string, published: int, category_id?: int|null} $data
 */
function post_update(int $id, array $data): void
{
    $existing = post_find($id);
    if ($existing === null) {
        throw new RuntimeException('Der Beitrag wurde nicht gefunden.');
    }

    $timestamp = now();
    $published = !empty($data['published']) ? 1 : 0;
    $publishedAt = $published === 1 ? ($existing['published_at'] ?? $timestamp) : null;
    $withCategory = categories_ensure_schema();
    $categoryId = isset($data['category_id']) ? (int) $data['category_id'] : null;

    if ($withCategory) {
        $stmt = db()->prepare(
            'UPDATE posts
             SET title = ?, slug = ?, content = ?, category_id = ?, published = ?, published_at = ?, updated_at = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $categoryId,
            $published,
            $publishedAt,
            $timestamp,
            $id,
        ]);
    } else {
        $stmt = db()->prepare(
            'UPDATE posts
             SET title = ?, slug = ?, content = ?, published = ?, published_at = ?, updated_at = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['title'],
            $data['slug'],
            $data['content'],
            $published,
            $publishedAt,
            $timestamp,
            $id,
        ]);
    }
}

/**
 * Veröffentlicht einen Beitrag oder setzt ihn zurück auf Entwurf.
 */
function post_set_published(int $id, bool $published): bool
{
    $existing = post_find($id);
    if ($existing === null) {
        return false;
    }

    $timestamp = now();
    $publishedAt = null;
    if ($published) {
        $publishedAt = ($existing['published'] === 1 && $existing['published_at'] !== null)
            ? $existing['published_at']
            : $timestamp;
    }

    $stmt = db()->prepare('UPDATE posts SET published = ?, published_at = ?, updated_at = ? WHERE id = ?');
    $stmt->execute([$published ? 1 : 0, $publishedAt, $timestamp, $id]);

    return true;
}

/**
 * Löscht einen Beitrag endgültig.
 */
function post_delete(int $id): bool
{
    $stmt = db()->prepare('DELETE FROM posts WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}
