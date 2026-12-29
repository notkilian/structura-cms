-- Rollen für bestehende Benutzerkonten ergänzen (Standard: Administrator).
-- Idempotent: Bei neuen Installationen existiert die Spalte bereits.
SET @users_role_exists := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'users'
      AND COLUMN_NAME = 'role'
);
SET @users_role_sql := IF(
    @users_role_exists = 0,
    'ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT ''admin'' AFTER password_hash',
    'SET @users_role_noop := 1'
);
PREPARE users_role_stmt FROM @users_role_sql;
EXECUTE users_role_stmt;
DEALLOCATE PREPARE users_role_stmt;
