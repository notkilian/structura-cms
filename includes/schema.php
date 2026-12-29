<?php
declare(strict_types=1);

/**
 * Structura CMS – Datenbankschema für den Installationsassistenten
 */

/**
 * CREATE-TABLE-Anweisung für das Migrationsprotokoll. Wird vom Installer und
 * vom Upgrade-System (vor dem Ausführen von Migrationen) verwendet.
 */
function structura_migrations_table_statement(): string
{
    return "CREATE TABLE IF NOT EXISTS migrations (
            filename VARCHAR(191) NOT NULL,
            checksum CHAR(64) NOT NULL,
            applied_at DATETIME NOT NULL,
            PRIMARY KEY (filename)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}

/**
 * CREATE-TABLE-Anweisung für Kategorien. Wird vom Installer und von der
 * Schema-Ergänzung für bestehende Installationen verwendet.
 */
function structura_categories_table_statement(): string
{
    return "CREATE TABLE IF NOT EXISTS categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(80) NOT NULL,
            slug VARCHAR(120) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_categories_name (name),
            UNIQUE KEY uq_categories_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}

/**
 * Liefert die CREATE-TABLE-Anweisungen in Ausführungsreihenfolge.
 *
 * @return list<string>
 */
function structura_schema_statements(): array
{
    return [
        structura_categories_table_statement(),

        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(50) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'admin',
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_users_username (username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS posts (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(200) NOT NULL,
            slug VARCHAR(200) NOT NULL,
            content MEDIUMTEXT NOT NULL,
            published TINYINT(1) NOT NULL DEFAULT 0,
            published_at DATETIME NULL DEFAULT NULL,
            category_id INT UNSIGNED NULL DEFAULT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_posts_slug (slug),
            KEY idx_posts_published (published),
            KEY idx_posts_published_at (published_at),
            KEY idx_posts_updated_at (updated_at),
            KEY idx_posts_category (category_id),
            CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(64) NOT NULL,
            setting_value TEXT NOT NULL,
            PRIMARY KEY (setting_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        structura_migrations_table_statement(),
    ];
}
