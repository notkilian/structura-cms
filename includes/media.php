<?php
declare(strict_types=1);

/**
 * Structura CMS – Dateibrowser für den Ordner public/
 *
 * Der Dateibrowser arbeitet ausschließlich innerhalb von public/. Pfade werden
 * streng geprüft (keine Pfadwechsel, keine versteckten Dateien, keine Symlinks
 * nach außen). Dateien werden nur mit erlaubten Endungen hochgeladen; Packen
 * und Entpacken prüfen Pfade, Symlinks und Größengrenzen vor dem Schreiben.
 */

const MEDIA_MAX_UPLOAD_BYTES = 10485760;      // 10 MB pro hochgeladener Datei
const MEDIA_MAX_FILE_BYTES = 10485760;        // 10 MB pro Datei im Archiv
const MEDIA_MAX_TOTAL_BYTES = 26214400;       // 25 MB gesamt (Packen/Entpacken)
const MEDIA_MAX_FILES = 1000;                 // Dateien pro Archiv/Auswahl

/**
 * Erlaubte Dateiendungen für Uploads in public/. Ausführbare Dateitypen
 * (z. B. PHP, CGI, HTML) sind nicht erlaubt; .htaccess und andere versteckte
 * Dateien werden zusätzlich über die Pfadprüfung abgewiesen.
 *
 * @var list<string>
 */
const MEDIA_ALLOWED_UPLOAD_EXTENSIONS = [
    'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'avif', 'ico',
    'css', 'js', 'json', 'xml', 'map', 'webmanifest',
    'pdf', 'txt', 'csv', 'md', 'zip',
    'woff', 'woff2', 'ttf', 'otf', 'eot',
    'mp3', 'ogg', 'wav', 'mp4', 'webm', 'mov',
];

/**
 * Realer Pfad des Ordners public/.
 */
function media_public_root(): ?string
{
    $publicDir = realpath(STRUCTURA_ROOT . '/public');
    if ($publicDir === false || !is_dir($publicDir)) {
        return null;
    }

    return rtrim($publicDir, DIRECTORY_SEPARATOR);
}

/**
 * Prüft einen einzelnen Datei- oder Ordnernamen (kein Pfad, nicht versteckt).
 */
function media_segment_is_valid(string $segment): bool
{
    if ($segment === '' || $segment === '.' || $segment === '..') {
        return false;
    }
    if (strlen($segment) > 255 || preg_match('//u', $segment) !== 1) {
        return false;
    }
    if (str_starts_with($segment, '.')) {
        return false;
    }
    if (str_contains($segment, '/') || str_contains($segment, '\\')) {
        return false;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $segment) === 1) {
        return false;
    }

    return true;
}

/**
 * Prüft, ob ein Name eine serverseitig ausführbare bzw. interpretierte Endung
 * trägt; auch versteckt in Doppelendungen wie "bild.php.png".
 */
function media_segment_has_executable_extension(string $segment): bool
{
    return preg_match('/\.(?:php\d*|phtml|pht|phps|phar|cgi|pl|py|rb|sh|bash|zsh|exe|com|bat|cmd|msi|dll|so|jar|jsp|jspx|asp|aspx|ashx|asmx|cfm|shtml?)(?:\.|$)/i', $segment) === 1;
}

/**
 * Prüft, ob eine Datei eine erlaubte Endung für Upload und Entpacken hat.
 * Dieselbe Dateityp-Richtlinie gilt für beide Schreibwege in public/.
 */
function media_file_extension_is_allowed(string $name): bool
{
    $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    return $extension !== '' && in_array($extension, MEDIA_ALLOWED_UPLOAD_EXTENSIONS, true);
}

/**
 * Prüft einen relativen Pfad unter public/ ("" steht für public/ selbst).
 */
function media_relative_path_is_valid(string $relativePath): bool
{
    if ($relativePath === '') {
        return true;
    }
    if (strlen($relativePath) > 255 || str_contains($relativePath, '\\') || str_contains($relativePath, "\0")) {
        return false;
    }
    if (str_starts_with($relativePath, '/') || str_ends_with($relativePath, '/')) {
        return false;
    }
    foreach (explode('/', $relativePath) as $segment) {
        if (!media_segment_is_valid($segment)) {
            return false;
        }
    }

    return true;
}

/**
 * Löst einen relativen Ordnerpfad innerhalb von public/ auf. Gibt null zurück,
 * wenn der Pfad ungültig ist, nicht existiert oder aus public/ herausführt.
 */
function media_resolve_directory(string $relativePath): ?string
{
    if (!media_relative_path_is_valid($relativePath)) {
        return null;
    }
    $root = media_public_root();
    if ($root === null) {
        return null;
    }
    if ($relativePath === '') {
        return $root;
    }

    $current = $root;
    foreach (explode('/', $relativePath) as $segment) {
        $current .= DIRECTORY_SEPARATOR . $segment;
        if (is_link($current)) {
            return null;
        }
    }

    $real = realpath($current);
    if ($real === false || !is_dir($real) || !str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return rtrim($real, DIRECTORY_SEPARATOR);
}

/**
 * relativer Pfad (für Anzeige und URLs) zu einem realen Ordner unter public/.
 */
function media_relative_from_real(string $realDir): string
{
    $root = media_public_root();
    if ($root === null) {
        return '';
    }
    if ($realDir === $root) {
        return '';
    }
    $prefix = $root . DIRECTORY_SEPARATOR;
    if (!str_starts_with($realDir, $prefix)) {
        return '';
    }

    return str_replace(DIRECTORY_SEPARATOR, '/', substr($realDir, strlen($prefix)));
}

/**
 * Öffentliche URL einer Datei unter public/.
 */
function media_public_url(string $relativePath): string
{
    $encoded = array_map('rawurlencode', explode('/', $relativePath));

    return url('public/' . implode('/', $encoded));
}

/**
 * Liest den Inhalt eines Ordners unter public/ (ohne versteckte Dateien und
 * ohne Symlinks). Ordner und Dateien werden jeweils natürlich sortiert.
 *
 * @return array{
 *     directories: list<array{name: string, path: string}>,
 *     files: list<array{name: string, path: string, size: int, modified: int, extension: string, is_image: bool, is_archive: bool, url: string}>
 * }
 */
function media_list_directory(string $relativePath): array
{
    $realDir = media_resolve_directory($relativePath);
    if ($realDir === null) {
        throw new RuntimeException(t('media.error_folder_invalid'));
    }

    $directories = [];
    $files = [];
    try {
        $iterator = new DirectoryIterator($realDir);
        foreach ($iterator as $item) {
            if ($item->isDot()) {
                continue;
            }
            $name = $item->getFilename();
            if (!media_segment_is_valid($name) || $item->isLink()) {
                continue;
            }
            $relative = $relativePath === '' ? $name : $relativePath . '/' . $name;
            if ($item->isDir()) {
                $directories[] = ['name' => $name, 'path' => $relative];
                continue;
            }
            if (!$item->isFile()) {
                continue;
            }
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $mtime = @filemtime($item->getPathname());
            $files[] = [
                'name' => $name,
                'path' => $relative,
                'size' => (int) @filesize($item->getPathname()),
                'modified' => is_int($mtime) ? $mtime : 0,
                'extension' => $extension,
                'is_image' => in_array($extension, SITE_LOGO_EXTENSIONS, true),
                'is_archive' => $extension === 'zip',
                'url' => media_public_url($relative),
            ];
        }
    } catch (UnexpectedValueException) {
        throw new RuntimeException(t('media.error_folder_invalid'));
    }

    $sort = static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']);
    usort($directories, $sort);
    usort($files, $sort);

    return ['directories' => $directories, 'files' => $files];
}

/**
 * Wirksames Größenlimit pro hochgeladener Datei (eigenes Limit und PHP-Limit).
 */
function media_upload_limit_bytes(): int
{
    $iniLimit = upgrade_ini_bytes((string) ini_get('upload_max_filesize'));

    return $iniLimit > 0 ? min(MEDIA_MAX_UPLOAD_BYTES, $iniLimit) : MEDIA_MAX_UPLOAD_BYTES;
}

/**
 * Legt einen neuen Ordner direkt im angegebenen Ordner an und gibt dessen Namen zurück.
 */
function media_create_folder(string $relativeDir, string $name): string
{
    $realDir = media_resolve_directory($relativeDir);
    if ($realDir === null) {
        throw new RuntimeException(t('media.error_folder_invalid'));
    }

    $name = trim($name);
    if (!media_segment_is_valid($name) || strlen($name) > 200) {
        throw new RuntimeException(t('media.error_folder_name'));
    }

    $target = $realDir . DIRECTORY_SEPARATOR . $name;
    if (file_exists($target) || is_link($target)) {
        throw new RuntimeException(t('media.error_folder_exists', ['name' => $name]));
    }
    if (!@mkdir($target, 0755)) {
        throw new RuntimeException(t('media.error_folder_create', ['name' => $name]));
    }
    $created = realpath($target);
    if ($created === false || !is_dir($created) || !str_starts_with($created, $realDir . DIRECTORY_SEPARATOR)) {
        @rmdir($target);
        throw new RuntimeException(t('media.error_folder_create', ['name' => $name]));
    }

    return $name;
}

/**
 * Normalisiert $_FILES['files'] (Einzel- oder Mehrfachauswahl) zu einer Liste.
 *
 * @return list<array{name: string, tmp_name: string, error: int, size: int}>
 */
function media_normalize_uploaded_files(mixed $files): array
{
    if (!is_array($files) || !isset($files['name'])) {
        return [];
    }
    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $tmpNames = is_array($files['tmp_name'] ?? null) ? $files['tmp_name'] : [$files['tmp_name'] ?? ''];
    $errors = is_array($files['error'] ?? null) ? $files['error'] : [$files['error'] ?? UPLOAD_ERR_NO_FILE];
    $sizes = is_array($files['size'] ?? null) ? $files['size'] : [$files['size'] ?? 0];

    $list = [];
    foreach ($names as $index => $name) {
        if (is_array($name)) {
            continue;
        }
        $error = (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE);
        $name = (string) $name;
        if ($error === UPLOAD_ERR_NO_FILE && $name === '') {
            continue;
        }
        $list[] = [
            'name' => $name,
            'tmp_name' => (string) ($tmpNames[$index] ?? ''),
            'error' => $error,
            'size' => (int) ($sizes[$index] ?? 0),
        ];
    }

    return $list;
}

/**
 * Prüft eine hochgeladene Datei vor dem Verschieben und gibt den bereinigten Namen zurück.
 *
 * @param array{name: string, tmp_name: string, error: int, size: int} $item
 */
function media_validate_upload_item(array $item, string $realDir): string
{
    $name = trim($item['name']);
    $limit = media_upload_limit_bytes();
    $limitLabel = upgrade_format_bytes($limit);

    if ($item['error'] === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException(t('media.error_upload_empty'));
    }
    if ($item['error'] === UPLOAD_ERR_INI_SIZE || $item['error'] === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException(t('media.error_upload_size', ['name' => $name, 'size' => $limitLabel]));
    }
    if ($item['error'] !== UPLOAD_ERR_OK || $item['tmp_name'] === '' || !is_uploaded_file($item['tmp_name'])) {
        throw new RuntimeException(t('media.error_upload_failed', ['name' => $name]));
    }
    if (!media_segment_is_valid($name) || strlen($name) > 200) {
        throw new RuntimeException(t('media.error_upload_name', ['name' => $name]));
    }
    if (media_segment_has_executable_extension($name) || !media_file_extension_is_allowed($name)) {
        throw new RuntimeException(t('media.error_upload_type', ['name' => $name]));
    }
    $actualSize = @filesize($item['tmp_name']);
    if ($item['size'] > $limit || (is_int($actualSize) && $actualSize > $limit)) {
        throw new RuntimeException(t('media.error_upload_size', ['name' => $name, 'size' => $limitLabel]));
    }
    if (file_exists($realDir . DIRECTORY_SEPARATOR . $name) || is_link($realDir . DIRECTORY_SEPARATOR . $name)) {
        throw new RuntimeException(t('media.error_upload_exists', ['name' => $name]));
    }

    return $name;
}

/**
 * Speichert hochgeladene Dateien im angegebenen Ordner. Alle Dateien werden
 * zuerst geprüft; schlägt ein Verschieben fehl, werden bereits verschobene
 * Dateien wieder entfernt.
 *
 * @return list<string> gespeicherte Dateinamen
 */
function media_upload_files(string $relativeDir, mixed $files): array
{
    $realDir = media_resolve_directory($relativeDir);
    if ($realDir === null) {
        throw new RuntimeException(t('media.error_folder_invalid'));
    }

    $items = media_normalize_uploaded_files($files);
    if ($items === []) {
        throw new RuntimeException(t('media.error_upload_empty'));
    }

    $names = [];
    $seen = [];
    foreach ($items as $item) {
        $name = media_validate_upload_item($item, $realDir);
        $key = strtolower($name);
        if (isset($seen[$key])) {
            throw new RuntimeException(t('media.error_upload_exists', ['name' => $name]));
        }
        $seen[$key] = true;
        $names[] = $name;
    }

    $moved = [];
    foreach ($items as $index => $item) {
        $name = $names[$index];
        $target = $realDir . DIRECTORY_SEPARATOR . $name;
        if (file_exists($target) || is_link($target)) {
            foreach ($moved as $path) {
                @unlink($path);
            }
            throw new RuntimeException(t('media.error_upload_exists', ['name' => $name]));
        }
        if (!@move_uploaded_file($item['tmp_name'], $target)) {
            foreach ($moved as $path) {
                @unlink($path);
            }
            throw new RuntimeException(t('media.error_upload_failed', ['name' => $name]));
        }
        @chmod($target, 0644);
        $moved[] = $target;
    }

    return $names;
}

/**
 * Löst die ausgewählten Einträge (direkte Kinder des aktuellen Ordners) auf.
 *
 * @param array<int|string, mixed> $rawItems
 * @return array<string, string> Name => realer Pfad, natürlich sortiert
 */
function media_resolve_selected_items(string $realDir, array $rawItems): array
{
    $selected = [];
    foreach ($rawItems as $raw) {
        if (!is_string($raw) || $raw === '') {
            continue;
        }
        if (!media_segment_is_valid($raw)) {
            throw new RuntimeException(t('media.error_item_invalid'));
        }
        $candidate = $realDir . DIRECTORY_SEPARATOR . $raw;
        if (is_link($candidate) || !file_exists($candidate)) {
            throw new RuntimeException(t('media.error_item_invalid'));
        }
        $real = realpath($candidate);
        if ($real === false || !str_starts_with($real, $realDir . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException(t('media.error_item_invalid'));
        }
        if (!is_file($real) && !is_dir($real)) {
            throw new RuntimeException(t('media.error_item_invalid'));
        }
        $selected[$raw] = $real;
    }
    if ($selected === []) {
        throw new RuntimeException(t('media.error_pack_selection'));
    }
    uksort($selected, static fn ($a, $b): int => strnatcasecmp((string) $a, (string) $b));

    return $selected;
}

/**
 * Bestimmt den Archivnamen (ergänzt .zip, erzeugt bei leerer Eingabe einen
 * eindeutigen Standardnamen) und prüft, dass das Archiv noch nicht existiert.
 */
function media_archive_name(string $input, string $realDir): string
{
    $name = trim($input);
    if ($name === '') {
        $base = 'archiv-' . date('Ymd-His');
        $name = $base . '.zip';
        $counter = 2;
        while (file_exists($realDir . DIRECTORY_SEPARATOR . $name) || is_link($realDir . DIRECTORY_SEPARATOR . $name)) {
            $name = $base . '-' . $counter . '.zip';
            $counter++;
            if ($counter > 1000) {
                throw new RuntimeException(t('media.error_archive_exists', ['name' => $name]));
            }
        }
    } else {
        if (!str_ends_with(strtolower($name), '.zip')) {
            $name .= '.zip';
        }
        if (!media_segment_is_valid($name) || strlen($name) > 200) {
            throw new RuntimeException(t('media.error_archive_name'));
        }
        if (file_exists($realDir . DIRECTORY_SEPARATOR . $name) || is_link($realDir . DIRECTORY_SEPARATOR . $name)) {
            throw new RuntimeException(t('media.error_archive_exists', ['name' => $name]));
        }
    }
    if (!media_segment_is_valid($name)) {
        throw new RuntimeException(t('media.error_archive_name'));
    }

    return $name;
}

/**
 * Sammelt rekursiv alle Dateien und Ordner (ohne versteckte Einträge und
 * Symlinks) für ein Zip-Archiv.
 *
 * @param list<array{type: string, name: string, abs: string, mtime: int, size: int}> $entries
 */
function media_collect_zip_entries(string $realDir, string $prefix, array &$entries, int &$fileCount, int &$totalBytes): void
{
    $items = @scandir($realDir);
    if (!is_array($items)) {
        throw new RuntimeException(t('media.error_pack_read'));
    }
    $names = [];
    foreach ($items as $name) {
        if ($name === '.' || $name === '..' || !media_segment_is_valid($name)) {
            continue;
        }
        $abs = $realDir . DIRECTORY_SEPARATOR . $name;
        if (is_link($abs)) {
            continue;
        }
        $names[] = $name;
    }
    usort($names, 'strnatcasecmp');

    foreach ($names as $name) {
        $abs = $realDir . DIRECTORY_SEPARATOR . $name;
        $entryName = $prefix === '' ? $name : $prefix . '/' . $name;
        $mtime = @filemtime($abs);
        $mtime = is_int($mtime) ? $mtime : time();
        if (is_dir($abs)) {
            $entries[] = ['type' => 'dir', 'name' => $entryName, 'abs' => $abs, 'mtime' => $mtime, 'size' => 0];
            if (count($entries) > MEDIA_MAX_FILES * 2) {
                throw new RuntimeException(t('media.error_pack_too_large', [
                    'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                    'files' => MEDIA_MAX_FILES,
                ]));
            }
            media_collect_zip_entries($abs, $entryName, $entries, $fileCount, $totalBytes);
            continue;
        }
        if (!is_file($abs)) {
            continue;
        }
        $size = @filesize($abs);
        if (!is_int($size) || $size < 0) {
            throw new RuntimeException(t('media.error_pack_read'));
        }
        $fileCount++;
        $totalBytes += $size;
        if ($fileCount > MEDIA_MAX_FILES || $totalBytes > MEDIA_MAX_TOTAL_BYTES || $size > MEDIA_MAX_FILE_BYTES) {
            throw new RuntimeException(t('media.error_pack_too_large', [
                'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                'files' => MEDIA_MAX_FILES,
            ]));
        }
        $entries[] = ['type' => 'file', 'name' => $entryName, 'abs' => $abs, 'mtime' => $mtime, 'size' => $size];
    }
}

/**
 * Schreibt Daten vollständig in ein Dateihandle.
 *
 * @param resource $handle
 */
function media_zip_write_all($handle, string $data): void
{
    $length = strlen($data);
    $written = 0;
    while ($written < $length) {
        $chunk = @fwrite($handle, substr($data, $written));
        if ($chunk === false || $chunk === 0) {
            throw new RuntimeException(t('media.error_zip_write'));
        }
        $written += $chunk;
    }
}

/**
 * DOS-Zeitstempel (Zeit, Datum) für Zip-Einträge.
 *
 * @return array{0: int, 1: int}
 */
function media_zip_dos_datetime(int $timestamp): array
{
    $parts = getdate($timestamp > 0 ? $timestamp : time());
    $year = max(1980, min(2107, (int) $parts['year']));
    $date = (($year - 1980) << 9) | ((int) $parts['mon'] << 5) | (int) $parts['mday'];
    $time = ((int) $parts['hours'] << 11) | ((int) $parts['minutes'] << 5) | ((int) $parts['seconds'] >> 1);

    return [$time, $date];
}

/**
 * Schreibt ein Standard-Zip (Store/Deflate) ohne ZipArchive über zlib.
 *
 * @param list<array{type: string, name: string, abs: string, mtime: int, size: int}> $entries
 */
function media_write_zip_fallback(string $path, array $entries): void
{
    $handle = @fopen($path, 'wb');
    if ($handle === false) {
        throw new RuntimeException(t('media.error_zip_write'));
    }

    try {
        $central = [];
        $flags = 0x0800; // Dateinamen sind UTF-8
        foreach ($entries as $entry) {
            $isDir = $entry['type'] === 'dir';
            $name = rtrim((string) $entry['name'], '/');
            if ($name === '') {
                throw new RuntimeException(t('media.error_zip_write'));
            }
            if ($isDir) {
                $name .= '/';
            }

            $raw = '';
            if (!$isDir) {
                $raw = @file_get_contents((string) $entry['abs']);
                if (!is_string($raw)) {
                    throw new RuntimeException(t('media.error_pack_read'));
                }
                if (strlen($raw) > MEDIA_MAX_FILE_BYTES) {
                    throw new RuntimeException(t('media.error_pack_too_large', [
                        'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                        'files' => MEDIA_MAX_FILES,
                    ]));
                }
            }

            $size = strlen($raw);
            $crc = $isDir ? 0 : (int) crc32($raw);
            $method = 0;
            $compressed = $raw;
            if (!$isDir && $raw !== '' && function_exists('gzdeflate')) {
                $deflated = @gzdeflate($raw, 6);
                if (is_string($deflated) && strlen($deflated) < $size) {
                    $compressed = $deflated;
                    $method = 8;
                }
            }
            $compressedSize = strlen($compressed);
            [$time, $date] = media_zip_dos_datetime((int) $entry['mtime']);
            $offset = ftell($handle);
            if ($offset === false || $offset > 0xFFFFFFFF) {
                throw new RuntimeException(t('media.error_zip_write'));
            }

            $local = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                $flags,
                $method,
                $time,
                $date,
                $crc,
                $compressedSize,
                $size,
                strlen($name),
                0
            ) . $name . $compressed;
            media_zip_write_all($handle, $local);

            $mode = $isDir ? 0040755 : 0100644;
            $external = ($mode << 16) | ($isDir ? 0x10 : 0);
            $central[] = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                0x031E,
                20,
                $flags,
                $method,
                $time,
                $date,
                $crc,
                $compressedSize,
                $size,
                strlen($name),
                0,
                0,
                0,
                0,
                $external,
                $offset
            ) . $name;
        }

        $cdOffset = ftell($handle);
        if ($cdOffset === false) {
            throw new RuntimeException(t('media.error_zip_write'));
        }
        foreach ($central as $record) {
            media_zip_write_all($handle, $record);
        }
        $cdEnd = ftell($handle);
        if ($cdEnd === false) {
            throw new RuntimeException(t('media.error_zip_write'));
        }
        $cdSize = $cdEnd - $cdOffset;
        $count = count($entries);
        if ($count > 0xFFFF || $cdSize > 0xFFFFFFFF || $cdOffset > 0xFFFFFFFF) {
            throw new RuntimeException(t('media.error_zip_write'));
        }
        media_zip_write_all($handle, pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $cdSize, $cdOffset, 0));
    } finally {
        @fclose($handle);
    }
}

/**
 * Schreibt ein Zip-Archiv. Bevorzugt ZipArchive, sonst den zlib-Fallback.
 *
 * @param list<array{type: string, name: string, abs: string, mtime: int, size: int}> $entries
 * @param bool|null $preferNative null = automatisch, false = Fallback erzwingen
 */
function media_write_zip(string $targetPath, array $entries, ?bool $preferNative = null): void
{
    $useNative = $preferNative ?? class_exists('ZipArchive');
    if (!$useNative && !function_exists('gzdeflate')) {
        throw new RuntimeException(t('media.error_zip_unavailable'));
    }

    $tmpPath = $targetPath . '.tmp-' . bin2hex(random_bytes(4));
    try {
        if ($useNative) {
            $zip = new ZipArchive();
            if ($zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException(t('media.error_zip_write'));
            }
            $ok = true;
            foreach ($entries as $entry) {
                if ($entry['type'] === 'dir') {
                    $ok = $zip->addEmptyDir(rtrim((string) $entry['name'], '/')) && $ok;
                } else {
                    $ok = $zip->addFile((string) $entry['abs'], (string) $entry['name']) && $ok;
                }
            }
            if (!$zip->close() || !$ok) {
                throw new RuntimeException(t('media.error_zip_write'));
            }
        } else {
            media_write_zip_fallback($tmpPath, $entries);
        }
        if (!@rename($tmpPath, $targetPath)) {
            throw new RuntimeException(t('media.error_zip_write'));
        }
    } catch (RuntimeException $exception) {
        @unlink($tmpPath);
        throw $exception;
    }
}

/**
 * Packt ausgewählte Dateien und Ordner des aktuellen Ordners in ein Zip-Archiv
 * im selben Ordner.
 *
 * @param array<int|string, mixed> $selectedItems
 * @return string relativer Pfad des erstellten Archivs
 */
function media_create_zip(string $relativeDir, array $selectedItems, string $archiveNameInput): string
{
    $realDir = media_resolve_directory($relativeDir);
    if ($realDir === null) {
        throw new RuntimeException(t('media.error_folder_invalid'));
    }
    $selected = media_resolve_selected_items($realDir, $selectedItems);
    $archiveName = media_archive_name($archiveNameInput, $realDir);

    $entries = [];
    $fileCount = 0;
    $totalBytes = 0;
    foreach ($selected as $name => $abs) {
        // Numerische Ordnernamen werden von PHP als Integer-Key gespeichert.
        $name = (string) $name;
        $mtime = @filemtime($abs);
        $mtime = is_int($mtime) ? $mtime : time();
        if (is_dir($abs)) {
            $entries[] = ['type' => 'dir', 'name' => $name, 'abs' => $abs, 'mtime' => $mtime, 'size' => 0];
            media_collect_zip_entries($abs, $name, $entries, $fileCount, $totalBytes);
        } else {
            $size = @filesize($abs);
            if (!is_int($size) || $size < 0) {
                throw new RuntimeException(t('media.error_pack_read'));
            }
            $fileCount++;
            $totalBytes += $size;
            if ($fileCount > MEDIA_MAX_FILES || $totalBytes > MEDIA_MAX_TOTAL_BYTES || $size > MEDIA_MAX_FILE_BYTES) {
                throw new RuntimeException(t('media.error_pack_too_large', [
                    'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                    'files' => MEDIA_MAX_FILES,
                ]));
            }
            $entries[] = ['type' => 'file', 'name' => $name, 'abs' => $abs, 'mtime' => $mtime, 'size' => $size];
        }
    }
    if (count($entries) > MEDIA_MAX_FILES * 2) {
        throw new RuntimeException(t('media.error_pack_too_large', [
            'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
            'files' => MEDIA_MAX_FILES,
        ]));
    }

    $archivePath = $realDir . DIRECTORY_SEPARATOR . $archiveName;
    if (file_exists($archivePath) || is_link($archivePath)) {
        throw new RuntimeException(t('media.error_archive_exists', ['name' => $archiveName]));
    }
    media_write_zip($archivePath, $entries);
    if (!is_file($archivePath)) {
        throw new RuntimeException(t('media.error_pack_failed', ['name' => $archiveName]));
    }

    return $relativeDir === '' ? $archiveName : $relativeDir . '/' . $archiveName;
}

/**
 * Entpackt ein Zip-Archiv aus dem aktuellen Ordner in denselben Ordner.
 * Unsichere Pfade, Symlinks und zu große Archive werden vor dem Schreiben
 * abgelehnt; versteckte Einträge und __MACOSX werden übersprungen.
 *
 * @return array{files: int, dirs: int}
 */
function media_extract_zip(string $relativeDir, string $archiveName): array
{
    $realDir = media_resolve_directory($relativeDir);
    if ($realDir === null) {
        throw new RuntimeException(t('media.error_folder_invalid'));
    }
    $archiveName = trim($archiveName);
    if (!media_segment_is_valid($archiveName) || strtolower(pathinfo($archiveName, PATHINFO_EXTENSION)) !== 'zip') {
        throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
    }
    $archivePath = $realDir . DIRECTORY_SEPARATOR . $archiveName;
    if (is_link($archivePath) || !is_file($archivePath)) {
        throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
    }

    $zip = new StructuraUpgradeZip();
    try {
        if (!$zip->open($archivePath)) {
            if ($zip->lastError() === 'unsupported') {
                throw new RuntimeException(t('media.error_archive_unsupported', ['name' => $archiveName]));
            }
            throw new RuntimeException(t('media.error_archive_corrupt', ['name' => $archiveName]));
        }

        $entryCount = $zip->count();
        if ($entryCount < 1) {
            throw new RuntimeException(t('media.error_archive_empty', ['name' => $archiveName]));
        }
        if ($entryCount > MEDIA_MAX_FILES * 2) {
            throw new RuntimeException(t('media.error_archive_too_large', [
                'name' => $archiveName,
                'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                'files' => MEDIA_MAX_FILES,
            ]));
        }

        $plan = [];
        $plannedDirs = [];
        $plannedFiles = [];
        $fileCount = 0;
        $dirCount = 0;
        $totalBytes = 0;

        for ($i = 0; $i < $entryCount; $i++) {
            $name = $zip->entryName($i);
            if (!is_string($name) || $name === '') {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            if (str_contains($name, "\0") || str_contains($name, '\\') || str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) === 1) {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            $isDirEntry = str_ends_with($name, '/');
            $trimmed = rtrim($name, '/');
            if ($trimmed === '') {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            $segments = explode('/', $trimmed);
            foreach ($segments as $segment) {
                if ($segment === '' || $segment === '.' || $segment === '..'
                    || preg_match('//u', $segment) !== 1
                    || preg_match('/[\x00-\x1F\x7F]/', $segment) === 1) {
                    throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
                }
            }

            // Metadaten (versteckte Einträge, __MACOSX) werden nach der Pfadprüfung übersprungen.
            $skip = $segments[0] === '__MACOSX';
            foreach ($segments as $segment) {
                if (str_starts_with($segment, '.')) {
                    $skip = true;
                }
            }
            if ($skip) {
                continue;
            }
            foreach ($segments as $segment) {
                if (!media_segment_is_valid($segment)) {
                    throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
                }
                // Auch Ordnernamen mit ausführbarer Endung (z. B. "x.php/") abweisen.
                if (media_segment_has_executable_extension($segment)) {
                    throw new RuntimeException(t('media.error_archive_entry', ['name' => $archiveName, 'file' => $trimmed]));
                }
            }

            $type = $zip->entryType($i);
            if ($type === 0120000) {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            if ($type !== 0 && $type !== 0040000 && $type !== 0100000) {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            $isDir = $isDirEntry || $type === 0040000;
            if ($isDirEntry && $type === 0100000) {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            if (!$isDir && !media_file_extension_is_allowed($segments[count($segments) - 1])) {
                throw new RuntimeException(t('media.error_archive_entry', ['name' => $archiveName, 'file' => $trimmed]));
            }
            $size = $zip->entrySize($i);
            if ($size === null || $size < 0) {
                throw new RuntimeException(t('media.error_archive_invalid', ['name' => $archiveName]));
            }
            if ($isDir) {
                $dirCount++;
                if ($dirCount > MEDIA_MAX_FILES) {
                    throw new RuntimeException(t('media.error_archive_too_large', [
                        'name' => $archiveName,
                        'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                        'files' => MEDIA_MAX_FILES,
                    ]));
                }
                if (isset($plannedFiles[$trimmed])) {
                    throw new RuntimeException(t('media.error_archive_conflict', ['name' => $archiveName]));
                }
                $plannedDirs[$trimmed] = true;
            } else {
                $fileCount++;
                $totalBytes += $size;
                if ($fileCount > MEDIA_MAX_FILES || $totalBytes > MEDIA_MAX_TOTAL_BYTES || $size > MEDIA_MAX_FILE_BYTES) {
                    throw new RuntimeException(t('media.error_archive_too_large', [
                        'name' => $archiveName,
                        'size' => upgrade_format_bytes(MEDIA_MAX_TOTAL_BYTES),
                        'files' => MEDIA_MAX_FILES,
                    ]));
                }
                if (isset($plannedDirs[$trimmed]) || isset($plannedFiles[$trimmed])) {
                    throw new RuntimeException(t('media.error_archive_conflict', ['name' => $archiveName]));
                }
                $plannedFiles[$trimmed] = true;
            }

            // Bestehende Dateien, Ordner und Symlinks im Zielpfad prüfen.
            $target = $realDir;
            $segmentCount = count($segments);
            for ($s = 0; $s < $segmentCount; $s++) {
                $segment = $segments[$s];
                $target .= DIRECTORY_SEPARATOR . $segment;
                $prefixPath = implode('/', array_slice($segments, 0, $s + 1));
                $needsDir = $s < $segmentCount - 1 || $isDir;
                if (is_link($target)) {
                    throw new RuntimeException(t('media.error_archive_conflict', ['name' => $archiveName]));
                }
                if ($needsDir) {
                    if (isset($plannedFiles[$prefixPath]) || (file_exists($target) && !is_dir($target))) {
                        throw new RuntimeException(t('media.error_archive_conflict', ['name' => $archiveName]));
                    }
                } elseif (file_exists($target) && is_dir($target)) {
                    throw new RuntimeException(t('media.error_archive_conflict', ['name' => $archiveName]));
                }
            }
            for ($s = 0; $s < $segmentCount - 1; $s++) {
                $prefixPath = implode('/', array_slice($segments, 0, $s + 1));
                if (isset($plannedFiles[$prefixPath])) {
                    throw new RuntimeException(t('media.error_archive_conflict', ['name' => $archiveName]));
                }
                $plannedDirs[$prefixPath] = true;
            }

            $plan[] = ['type' => $isDir ? 'dir' : 'file', 'index' => $i, 'segments' => $segments];
        }

        if ($plan === []) {
            throw new RuntimeException(t('media.error_archive_empty', ['name' => $archiveName]));
        }

        // Ordner flach anlegen (Eltern zuerst), damit ein Fehler sauber
        // zurückgerollt werden kann. Geplante Ordner enthalten auch die
        // impliziten Elternordner aller Dateien.
        $plannedDirList = array_map('strval', array_keys($plannedDirs));
        usort($plannedDirList, static function (string $a, string $b): int {
            $depthA = substr_count($a, '/');
            $depthB = substr_count($b, '/');

            return $depthA === $depthB ? strcmp($a, $b) : $depthA <=> $depthB;
        });

        $createdDirs = [];
        $writtenFiles = [];
        $backups = [];
        $extractedFiles = 0;

        try {
            foreach ($plannedDirList as $dirPath) {
                $target = $realDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $dirPath);
                if (is_link($target)) {
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }
                if (is_dir($target)) {
                    continue;
                }
                if (file_exists($target) || !@mkdir($target, 0755)) {
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }
                $createdDirs[] = $target;
            }

            foreach ($plan as $item) {
                if ($item['type'] === 'dir') {
                    continue;
                }
                $target = $realDir . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $item['segments']);
                $parent = dirname($target);
                $parentReal = realpath($parent);
                if (is_link($parent) || $parentReal === false || ($parentReal !== $realDir && !str_starts_with($parentReal, $realDir . DIRECTORY_SEPARATOR))) {
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }
                $data = $zip->entryData($item['index']);
                if (!is_string($data) || strlen($data) > MEDIA_MAX_FILE_BYTES) {
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }
                if (is_link($target) || (file_exists($target) && !is_file($target))) {
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }

                // Erst in eine temporäre Datei schreiben, dann vorhandene Datei
                // sichern und die neue Datei an ihren Platz verschieben.
                $tmpTarget = $target . '.structura-tmp-' . bin2hex(random_bytes(4));
                if (@file_put_contents($tmpTarget, $data) === false) {
                    @unlink($tmpTarget);
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }
                @chmod($tmpTarget, 0644);

                $backup = null;
                if (file_exists($target)) {
                    $backup = $target . '.structura-backup-' . bin2hex(random_bytes(4));
                    if (!@rename($target, $backup)) {
                        @unlink($tmpTarget);
                        throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                    }
                    $backups[$target] = $backup;
                }
                if (!@rename($tmpTarget, $target)) {
                    @unlink($tmpTarget);
                    if ($backup !== null) {
                        @rename($backup, $target);
                        unset($backups[$target]);
                    }
                    throw new RuntimeException(t('media.error_extract_failed', ['name' => $archiveName]));
                }
                $writtenFiles[] = $target;
                $extractedFiles++;
            }

            // Erfolgreich geschrieben: Sicherungen überschriebener Dateien entfernen.
            foreach ($backups as $backupPath) {
                @unlink($backupPath);
            }
        } catch (Throwable $exception) {
            // Rollback: neue Dateien entfernen, überschriebene Dateien
            // wiederherstellen, neu angelegte Ordner (tiefste zuerst) entfernen.
            foreach ($writtenFiles as $writtenPath) {
                if (is_file($writtenPath) && !is_link($writtenPath)) {
                    @unlink($writtenPath);
                }
            }
            foreach ($backups as $originalPath => $backupPath) {
                if (is_file($backupPath)) {
                    @rename($backupPath, (string) $originalPath);
                }
            }
            usort($createdDirs, static fn (string $a, string $b): int => substr_count($b, DIRECTORY_SEPARATOR) <=> substr_count($a, DIRECTORY_SEPARATOR));
            foreach ($createdDirs as $createdDir) {
                @rmdir($createdDir);
            }
            throw $exception;
        }

        return ['files' => $extractedFiles, 'dirs' => $dirCount];
    } finally {
        $zip->close();
    }
}
