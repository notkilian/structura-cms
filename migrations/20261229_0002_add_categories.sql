-- Kategorien und Zuordnung zu Beiträgen ergänzen.
-- Idempotent: Bei neuen Installationen existieren Tabelle, Spalte, Index und
-- Fremdschlüssel bereits; dann wird jeweils nichts geändert.
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @posts_category_column_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'posts'
      AND COLUMN_NAME = 'category_id'
);
SET @posts_category_column_sql := IF(
    @posts_category_column_exists = 0,
    'ALTER TABLE posts ADD COLUMN category_id INT UNSIGNED NULL DEFAULT NULL AFTER published_at',
    'SET @posts_category_column_noop := 1'
);
PREPARE posts_category_column_stmt FROM @posts_category_column_sql;
EXECUTE posts_category_column_stmt;
DEALLOCATE PREPARE posts_category_column_stmt;

SET @posts_category_index_exists := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'posts'
      AND INDEX_NAME = 'idx_posts_category'
);
SET @posts_category_index_sql := IF(
    @posts_category_index_exists = 0,
    'ALTER TABLE posts ADD KEY idx_posts_category (category_id)',
    'SET @posts_category_index_noop := 1'
);
PREPARE posts_category_index_stmt FROM @posts_category_index_sql;
EXECUTE posts_category_index_stmt;
DEALLOCATE PREPARE posts_category_index_stmt;

SET @posts_category_fk_exists := (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE()
      AND TABLE_NAME = 'posts'
      AND CONSTRAINT_NAME = 'fk_posts_category'
      AND CONSTRAINT_TYPE = 'FOREIGN KEY'
);
SET @posts_category_fk_sql := IF(
    @posts_category_fk_exists = 0,
    'ALTER TABLE posts ADD CONSTRAINT fk_posts_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL',
    'SET @posts_category_fk_noop := 1'
);
PREPARE posts_category_fk_stmt FROM @posts_category_fk_sql;
EXECUTE posts_category_fk_stmt;
DEALLOCATE PREPARE posts_category_fk_stmt;
