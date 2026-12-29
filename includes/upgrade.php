<?php
declare(strict_types=1);

/**
 * Structura CMS – Upgrade-Pakete und SQL-Migrationen
 *
 * Ein Upgrade-Paket ist ein Zip-Archiv mit genau einem obersten Ordner
 * (z. B. structura/). Darin liegen:
 * - upgrade.json (Manifest mit format, version und optional min_version),
 * - die Kern-Dateien (index.php, administrator/, includes/ ohne config.php,
 *   templates/default/, public/, .htaccess, README.md, UPGRADE.md),
 * - optional migrations/*.sql mit SQL-Migrationen.
 *
 * Nutzerdateien (includes/config.php, eigene Templates unter templates/,
 * Datenbankinhalte) werden nie überschrieben. Die Website-Sprache steht in
 * settings.site_language, die persönliche Sprachwahl im Browser-Cookie.
 *
 * Zum Entpacken wird ZipArchive (PHP-Erweiterung zip) bevorzugt. Fehlt sie,
 * nutzt includes/zip.php den zlib-Fallback für Standard-Zips (Store/Deflate).
 */

require_once __DIR__ . '/zip.php';

const UPGRADE_MAX_UPLOAD_BYTES = 10485760;      // 10 MB Zip-Datei
const UPGRADE_MAX_TOTAL_BYTES = 26214400;       // 25 MB entpackt
const UPGRADE_MAX_FILE_BYTES = 10485760;        // 10 MB pro Datei
const UPGRADE_MAX_FILES = 1000;                 // Dateien im Paket
const UPGRADE_MAX_MANIFEST_BYTES = 65536;       // 64 KB Manifest

/**
 * Kern-Dateien, die in jedem Upgrade-Paket vorhanden sein müssen.
 *
 * @var list<string>
 */
const UPGRADE_REQUIRED_FILES = [
    'index.php',
    'administrator/index.php',
    'includes/bootstrap.php',
    'includes/settings.php',
    'includes/media.php',
    'includes/i18n.php',
    'includes/users.php',
    'includes/categories.php',
    'includes/schema.php',
    'includes/upgrade.php',
    'includes/zip.php',
];

/**
 * Liste der bereits ausgeführten SQL-Migrationen.
 *
 * @return array<string, array{filename: string, checksum: string, applied_at: string}>
 */
function applied_migrations(): array
{
    try {
        $rows = db()->query('SELECT filename, checksum, applied_at FROM migrations ORDER BY filename')->fetchAll();
    } catch (PDOException) {
        // Tabelle fehlt noch (Installation vor der ersten Migration).
        return [];
    }

    $migrations = [];
    foreach ($rows as $row) {
        $filename = (string) $row['filename'];
        $migrations[$filename] = [
            'filename' => $filename,
            'checksum' => (string) $row['checksum'],
            'applied_at' => (string) $row['applied_at'],
        ];
    }

    return $migrations;
}

/**
 * Legt die Tabelle für das Migrationsprotokoll an, falls sie fehlt.
 */
function upgrade_ensure_migrations_table(PDO $pdo): void
{
    require_once __DIR__ . '/schema.php';
    $pdo->exec(structura_migrations_table_statement());
}

/**
 * Formatiert eine Byteanzahl für Hinweistexte (z. B. "10 MB").
 */
function upgrade_format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        $value = number_format($bytes / 1048576, 1, '.', '');
        return rtrim(rtrim($value, '0'), '.') . ' MB';
    }
    if ($bytes >= 1024) {
        return (string) round($bytes / 1024) . ' KB';
    }
    return $bytes . ' B';
}

/**
 * Rechnet PHP-Konfigurationswerte wie "2M" in Bytes um.
 */
function upgrade_ini_bytes(string $value): int
{
    $value = trim($value);
    if ($value === '') {
        return 0;
    }
    $unit = strtolower($value[strlen($value) - 1]);
    $number = (float) $value;

    return (int) match ($unit) {
        'g' => $number * 1073741824,
        'm' => $number * 1048576,
        'k' => $number * 1024,
        default => $number,
    };
}

/**
 * Größte zulässige Paketgröße: kleiner aus eigenem Limit, upload_max_filesize
 * und post_max_size.
 */
function upgrade_upload_limit_bytes(): int
{
    $upload = upgrade_ini_bytes((string) ini_get('upload_max_filesize'));
    $post = upgrade_ini_bytes((string) ini_get('post_max_size'));
    $limits = array_filter([$upload, $post], static fn (int $bytes): bool => $bytes > 0);
    $serverLimit = $limits === [] ? UPGRADE_MAX_UPLOAD_BYTES : min($limits);

    return min(UPGRADE_MAX_UPLOAD_BYTES, $serverLimit);
}

/**
 * Prüft das Format einer Versionsnummer (z. B. 1.2.0 oder 1.2.0-beta.1).
 */
function upgrade_version_is_valid(string $version): bool
{
    return preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $version) === 1;
}

/**
 * Teilt eine SQL-Datei in einzelne Anweisungen. Semikolons in Zeichenketten,
 * Bezeichnern und Kommentaren werden nicht als Trenner behandelt.
 * DELIMITER wird nicht unterstützt.
 *
 * @return list<string>
 */
function upgrade_split_sql(string $sql): array
{
    $sql = str_replace(["\r\n", "\r"], "\n", $sql);
    if (str_starts_with($sql, "\xEF\xBB\xBF")) {
        $sql = substr($sql, 3);
    }

    $length = strlen($sql);
    $statements = [];
    $current = '';
    $quote = null;
    $i = 0;

    while ($i < $length) {
        $char = $sql[$i];
        $next = $i + 1 < $length ? $sql[$i + 1] : '';

        if ($quote !== null) {
            $current .= $char;
            if ($char === '\\' && $quote !== '`' && $next !== '') {
                $current .= $next;
                $i += 2;
                continue;
            }
            if ($char === $quote) {
                if ($next === $quote) {
                    $current .= $next;
                    $i += 2;
                    continue;
                }
                $quote = null;
            }
            $i++;
            continue;
        }

        // Zeilenkommentare (-- mit folgendem Leerraum oder #)
        if ($char === '#' || ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2])))) {
            $lineEnd = strpos($sql, "\n", $i);
            if ($lineEnd === false) {
                break;
            }
            $current .= "\n";
            $i = $lineEnd + 1;
            continue;
        }

        // Blockkommentar (ausführbare Kommentare /*! ... */ bleiben erhalten)
        if ($char === '/' && $next === '*' && ($i + 2 >= $length || $sql[$i + 2] !== '!')) {
            $end = strpos($sql, '*/', $i + 2);
            if ($end === false) {
                break;
            }
            $current .= ' ';
            $i = $end + 2;
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $current .= $char;
            $i++;
            continue;
        }

        if ($char === ';') {
            $statement = trim($current);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $current = '';
            $i++;
            continue;
        }

        $current .= $char;
        $i++;
    }

    $statement = trim($current);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}

/**
 * Wahr, wenn der Pfad die Nutzerkonfiguration ist. Groß- und Kleinschreibung
 * zählen nicht, damit includes/Config.php auf Windows oder macOS nicht
 * includes/config.php überschreibt.
 */
function upgrade_is_config_path(string $relativePath): bool
{
    return str_starts_with(strtolower($relativePath), 'includes/config.php');
}

/**
 * Wahr, wenn der relative Pfad eine Kern-Datei ist, die ein Upgrade-Paket
 * überschreiben darf. includes/config.php und eigene Templates sind
 * ausdrücklich nicht erlaubt.
 */
function upgrade_is_core_file(string $relativePath): bool
{
    if (in_array($relativePath, ['.htaccess', 'index.php', 'install.php', 'README.md', 'UPGRADE.md', 'upgrade.json'], true)) {
        return true;
    }
    if (str_starts_with($relativePath, 'administrator/')) {
        return true;
    }
    if (str_starts_with($relativePath, 'includes/')) {
        return !upgrade_is_config_path($relativePath);
    }
    if ($relativePath === 'templates/.htaccess' || str_starts_with($relativePath, 'templates/default/')) {
        return true;
    }
    if (str_starts_with($relativePath, 'public/')) {
        return true;
    }

    return false;
}

/**
 * Prüft Inhalt und Aufbau des Zip-Archivs, ohne Dateien zu schreiben.
 *
 * @return array{
 *     manifest: array{version: string},
 *     files: array<string, array{index: int, size: int}>,
 *     core: list<string>,
 *     migrations: list<string>
 * }
 */
function upgrade_inspect_archive(StructuraUpgradeZip $zip): array
{
    $entryCount = $zip->count();
    if ($entryCount < 1 || $entryCount > UPGRADE_MAX_FILES * 2) {
        throw new RuntimeException(t('updates.error_package_invalid'));
    }

    $root = null;
    $files = [];
    $seenLower = [];
    $totalBytes = 0;

    for ($i = 0; $i < $entryCount; $i++) {
        $name = $zip->entryName($i);
        if (!is_string($name) || $name === '') {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }
        if (str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) === 1) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }

        $isDirectory = str_ends_with($name, '/');
        $trimmed = rtrim($name, '/');
        $segments = explode('/', $trimmed);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || preg_match('/^[A-Za-z0-9._-]+$/', $segment) !== 1) {
                throw new RuntimeException(t('updates.error_package_invalid'));
            }
        }

        $entryRoot = $segments[0];
        if ($root === null) {
            $root = $entryRoot;
        } elseif ($root !== $entryRoot) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }
        if (count($segments) === 1) {
            if (!$isDirectory) {
                throw new RuntimeException(t('updates.error_package_invalid'));
            }
            continue;
        }

        // Dateityp aus den externen Attributen prüfen (Symlinks ablehnen).
        $size = $zip->entrySize($i);
        if ($size === null) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }
        $type = $zip->entryType($i);
        if ($type === 0120000) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }
        if ($type !== 0 && $type !== ($isDirectory ? 0040000 : 0100000)) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }

        if ($isDirectory) {
            continue;
        }

        $relativePath = implode('/', array_slice($segments, 1));
        $lowerPath = strtolower($relativePath);
        if (isset($files[$relativePath]) || isset($seenLower[$lowerPath])) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }
        $seenLower[$lowerPath] = true;

        $totalBytes += $size;
        if ($size < 0 || $size > UPGRADE_MAX_FILE_BYTES || $totalBytes > UPGRADE_MAX_TOTAL_BYTES || count($files) >= UPGRADE_MAX_FILES) {
            throw new RuntimeException(t('updates.error_too_large', ['size' => upgrade_format_bytes(UPGRADE_MAX_TOTAL_BYTES)]));
        }

        $files[$relativePath] = ['index' => $i, 'size' => $size];
    }

    if ($root === null || $files === []) {
        throw new RuntimeException(t('updates.error_package_invalid'));
    }

    if (!isset($files['upgrade.json'])) {
        throw new RuntimeException(t('updates.error_manifest_missing'));
    }
    if ($files['upgrade.json']['size'] > UPGRADE_MAX_MANIFEST_BYTES) {
        throw new RuntimeException(t('updates.error_manifest_invalid'));
    }

    $manifestRaw = $zip->entryData($files['upgrade.json']['index']);
    if ($manifestRaw === null && $zip->lastError() === 'unsupported') {
        throw new RuntimeException(t('updates.error_zip_unsupported'));
    }
    if (!is_string($manifestRaw) || strlen($manifestRaw) > UPGRADE_MAX_MANIFEST_BYTES) {
        throw new RuntimeException(t('updates.error_manifest_invalid'));
    }

    try {
        $manifest = json_decode($manifestRaw, true, 8, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        throw new RuntimeException(t('updates.error_manifest_invalid'));
    }
    if (!is_array($manifest) || ($manifest['format'] ?? null) !== 1) {
        throw new RuntimeException(t('updates.error_manifest_invalid'));
    }

    $version = $manifest['version'] ?? null;
    if (!is_string($version) || !upgrade_version_is_valid($version)) {
        throw new RuntimeException(t('updates.error_manifest_invalid'));
    }
    $minVersion = $manifest['min_version'] ?? null;
    if ($minVersion !== null && (!is_string($minVersion) || !upgrade_version_is_valid($minVersion))) {
        throw new RuntimeException(t('updates.error_manifest_invalid'));
    }

    if (version_compare($version, STRUCTURA_VERSION, '<')) {
        throw new RuntimeException(t('updates.error_downgrade', ['version' => $version, 'current' => STRUCTURA_VERSION]));
    }
    if ($minVersion !== null && version_compare(STRUCTURA_VERSION, $minVersion, '<')) {
        throw new RuntimeException(t('updates.error_min_version', ['version' => $version, 'min' => $minVersion, 'current' => STRUCTURA_VERSION]));
    }

    $core = [];
    $migrations = [];
    foreach (array_keys($files) as $relativePath) {
        if ($relativePath === 'upgrade.json') {
            $core[] = $relativePath;
            continue;
        }

        if (str_starts_with($relativePath, 'migrations/')) {
            $sub = substr($relativePath, strlen('migrations/'));
            if (str_contains($sub, '/')) {
                throw new RuntimeException(t('updates.error_package_invalid'));
            }
            if ($sub === 'README.md') {
                continue;
            }
            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.sql$/', $sub) !== 1 || strlen($sub) > 180) {
                throw new RuntimeException(t('updates.error_package_invalid'));
            }
            $migrations[] = $relativePath;
            continue;
        }

        if (upgrade_is_config_path($relativePath)) {
            throw new RuntimeException(t('updates.error_package_config'));
        }
        if (str_starts_with($relativePath, 'templates/') && !upgrade_is_core_file($relativePath)) {
            throw new RuntimeException(t('updates.error_package_templates'));
        }
        if (!upgrade_is_core_file($relativePath)) {
            throw new RuntimeException(t('updates.error_package_invalid'));
        }
        $core[] = $relativePath;
    }

    foreach (UPGRADE_REQUIRED_FILES as $required) {
        if (!in_array($required, $core, true)) {
            throw new RuntimeException(t('updates.error_package_incomplete', ['file' => $required]));
        }
    }

    sort($migrations, SORT_STRING);

    return [
        'manifest' => ['version' => $version],
        'files' => $files,
        'core' => $core,
        'migrations' => $migrations,
    ];
}

/**
 * Schreibt eine Datei aus dem Archiv in den Arbeitsordner und liefert die
 * tatsächlich geschriebene Byteanzahl.
 */
function upgrade_extract_entry(StructuraUpgradeZip $zip, int $index, string $relativePath, string $stageDir): int
{
    $data = $zip->entryData($index);
    if (!is_string($data)) {
        if ($zip->lastError() === 'unsupported') {
            throw new RuntimeException(t('updates.error_zip_unsupported'));
        }
        throw new RuntimeException(t('updates.error_package_invalid'));
    }

    $target = $stageDir . '/' . $relativePath;
    $directory = dirname($target);
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException(t('updates.error_temp_dir'));
    }
    $length = strlen($data);
    if (file_put_contents($target, $data) !== $length) {
        throw new RuntimeException(t('updates.error_temp_dir'));
    }

    return $length;
}

/**
 * Entfernt einen Arbeitsordner mit allem Inhalt.
 */
function upgrade_remove_dir(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    $items = scandir($directory);
    if ($items === false) {
        return;
    }
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $path = $directory . '/' . $item;
        if (is_dir($path) && !is_link($path)) {
            upgrade_remove_dir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($directory);
}

/**
 * Stellt die Dateien aus der Sicherung wieder her und löscht neu angelegte
 * Dateien. Wird nur nach einem Fehler während des Kopierens oder der
 * Migrationen aufgerufen.
 *
 * @param list<string> $coreFiles
 * @param array<string, bool> $existed
 */
function upgrade_restore_files(array $coreFiles, array $existed, string $backupDir): bool
{
    $ok = true;
    foreach ($coreFiles as $relativePath) {
        $target = STRUCTURA_ROOT . '/' . $relativePath;
        if (isset($existed[$relativePath])) {
            if (!@copy($backupDir . '/' . $relativePath, $target)) {
                $ok = false;
            }
        } elseif (is_file($target)) {
            if (!@unlink($target)) {
                $ok = false;
            }
        }
    }

    return $ok;
}

/**
 * Installiert ein Upgrade-Paket: prüfen, entpacken, Kern-Dateien mit Sicherung
 * überschreiben, SQL-Migrationen ausführen. Bei einem Fehler werden die
 * bisherigen Dateien wiederhergestellt.
 *
 * @return array{version: string, migrations: list<string>, same_version: bool}
 */
function upgrade_install_package(string $zipPath): array
{
    if (!StructuraUpgradeZip::isSupported()) {
        throw new RuntimeException(t('updates.error_zip_extension'));
    }
    if (!is_file($zipPath) || !is_readable($zipPath)) {
        throw new RuntimeException(t('updates.error_upload'));
    }
    if ((int) filesize($zipPath) > UPGRADE_MAX_UPLOAD_BYTES) {
        throw new RuntimeException(t('updates.error_too_large', ['size' => upgrade_format_bytes(UPGRADE_MAX_UPLOAD_BYTES)]));
    }

    $zip = new StructuraUpgradeZip();
    if (!$zip->open($zipPath)) {
        if ($zip->lastError() === 'unsupported') {
            throw new RuntimeException(t('updates.error_zip_unsupported'));
        }
        throw new RuntimeException(t('updates.error_not_zip'));
    }

    $workDir = rtrim(sys_get_temp_dir(), '/\\') . '/structura-upgrade-' . bin2hex(random_bytes(8));
    $stageDir = $workDir . '/package';
    $backupDir = $workDir . '/backup';
    $zipOpen = true;
    $appliedMigrations = [];
    $databasePhase = false;

    try {
        $package = upgrade_inspect_archive($zip);
        $sameVersion = version_compare($package['manifest']['version'], STRUCTURA_VERSION, '==');

        if (!mkdir($stageDir, 0700, true) && !is_dir($stageDir)) {
            throw new RuntimeException(t('updates.error_temp_dir'));
        }
        $extractedBytes = 0;
        foreach ($package['files'] as $relativePath => $file) {
            $extractedBytes += upgrade_extract_entry($zip, $file['index'], $relativePath, $stageDir);
            // Tatsächliche Größe prüfen (nicht nur die Angabe im Zip-Header).
            if ($extractedBytes > UPGRADE_MAX_TOTAL_BYTES) {
                throw new RuntimeException(t('updates.error_too_large', ['size' => upgrade_format_bytes(UPGRADE_MAX_TOTAL_BYTES)]));
            }
        }
        $zip->close();
        $zipOpen = false;

        // Version im Paket muss zum Manifest passen.
        $bootstrapSource = (string) file_get_contents($stageDir . '/includes/bootstrap.php');
        if (preg_match("/define\\(\\s*'STRUCTURA_VERSION'\\s*,\\s*'([^']+)'\\s*\\)/", $bootstrapSource, $match) !== 1) {
            throw new RuntimeException(t('updates.error_manifest_invalid'));
        }
        if ($match[1] !== $package['manifest']['version']) {
            throw new RuntimeException(t('updates.error_version_mismatch', [
                'manifest' => $package['manifest']['version'],
                'code' => $match[1],
            ]));
        }

        $coreFiles = $package['core'];

        // Vorab prüfen, ob alle Ziele schreibbar sind.
        foreach ($coreFiles as $relativePath) {
            $target = STRUCTURA_ROOT . '/' . $relativePath;
            if (is_link($target) || (file_exists($target) && !is_file($target))) {
                throw new RuntimeException(t('updates.error_not_writable', ['file' => $relativePath]));
            }
            if (is_file($target) && !is_writable($target)) {
                throw new RuntimeException(t('updates.error_not_writable', ['file' => $relativePath]));
            }
            $directory = dirname($target);
            while (!file_exists($directory) && dirname($directory) !== $directory) {
                $directory = dirname($directory);
            }
            if (!is_dir($directory) || !is_writable($directory)) {
                throw new RuntimeException(t('updates.error_not_writable', ['file' => $relativePath]));
            }
        }

        // Sicherung der vorhandenen Kern-Dateien.
        $existed = [];
        foreach ($coreFiles as $relativePath) {
            $target = STRUCTURA_ROOT . '/' . $relativePath;
            if (!is_file($target)) {
                continue;
            }
            $backup = $backupDir . '/' . $relativePath;
            $backupParent = dirname($backup);
            if (!is_dir($backupParent) && !mkdir($backupParent, 0700, true) && !is_dir($backupParent)) {
                throw new RuntimeException(t('updates.error_backup_failed'));
            }
            if (!copy($target, $backup)) {
                throw new RuntimeException(t('updates.error_backup_failed'));
            }
            $existed[$relativePath] = true;
        }

        try {
            foreach ($coreFiles as $relativePath) {
                $target = STRUCTURA_ROOT . '/' . $relativePath;
                $directory = dirname($target);
                if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                    throw new RuntimeException(t('updates.error_write_failed', ['file' => $relativePath]));
                }
                if (!copy($stageDir . '/' . $relativePath, $target)) {
                    throw new RuntimeException(t('updates.error_write_failed', ['file' => $relativePath]));
                }
            }

            $databasePhase = true;
            $pdo = db();
            try {
                upgrade_ensure_migrations_table($pdo);
            } catch (PDOException $exception) {
                throw new RuntimeException(t('updates.error_migrations', ['message' => $exception->getMessage()]), 0, $exception);
            }
            $alreadyApplied = applied_migrations();
            $insertMigration = $pdo->prepare('INSERT INTO migrations (filename, checksum, applied_at) VALUES (?, ?, ?)');

            foreach ($package['migrations'] as $migrationFile) {
                $filename = basename($migrationFile);
                if (isset($alreadyApplied[$filename])) {
                    continue;
                }
                $sql = (string) file_get_contents($stageDir . '/' . $migrationFile);
                $statements = upgrade_split_sql($sql);
                if ($statements === []) {
                    continue;
                }
                try {
                    foreach ($statements as $statement) {
                        $pdo->exec($statement);
                    }
                    $insertMigration->execute([$filename, hash('sha256', $sql), now()]);
                } catch (PDOException $exception) {
                    throw new RuntimeException(t('updates.error_migration_failed', [
                        'file' => $filename,
                        'message' => $exception->getMessage(),
                    ]), 0, $exception);
                }
                $appliedMigrations[] = $filename;
            }
        } catch (Throwable $exception) {
            $rollbackOk = upgrade_restore_files($coreFiles, $existed, $backupDir);
            $message = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : t('updates.error_unexpected');
            $message .= ' ' . ($rollbackOk ? t('updates.rollback_done') : t('updates.rollback_failed'));
            if ($databasePhase) {
                $message .= ' ' . t('updates.rollback_db_warning');
            }
            throw new RuntimeException($message, 0, $exception);
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        return [
            'version' => $package['manifest']['version'],
            'migrations' => $appliedMigrations,
            'same_version' => $sameVersion,
        ];
    } finally {
        if ($zipOpen) {
            $zip->close();
        }
        upgrade_remove_dir($workDir);
    }
}
