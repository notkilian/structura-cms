<?php
declare(strict_types=1);

/**
 * Structura CMS – Zip-Leser für Upgrade-Pakete
 *
 * Bevorzugt ZipArchive (PHP-Erweiterung zip). Fehlt diese Erweiterung, liest
 * eine kleine Fallback-Implementierung Standard-Zips (Store und Deflate, ohne
 * Zip64 und ohne Verschlüsselung) über die zlib-Funktionen (gzinflate).
 */
final class StructuraUpgradeZip
{
    private ?ZipArchive $native = null;

    /**
     * @var list<array{name: string, size: int, type: int, method: int, csize: int, crc: int, offset: int, flags: int}>
     */
    private array $entries = [];

    private string $data = '';
    private bool $fallback = false;
    private bool $useNative;
    private ?string $lastError = null;

    /**
     * @param bool|null $preferNative null = automatisch (ZipArchive, sonst zlib),
     *                                false = Fallback erzwingen
     */
    public function __construct(?bool $preferNative = null)
    {
        $this->useNative = $preferNative ?? (self::activeReader() === 'zip');
    }

    /**
     * Aktiver Zip-Leser: 'zip' (ZipArchive), 'zlib' (Fallback) oder 'none'.
     */
    public static function activeReader(): string
    {
        if (class_exists('ZipArchive')) {
            return 'zip';
        }
        if (function_exists('gzinflate')) {
            return 'zlib';
        }

        return 'none';
    }

    /**
     * Wahr, wenn mindestens eine der beiden PHP-Erweiterungen verfügbar ist.
     */
    public static function isSupported(): bool
    {
        return self::activeReader() !== 'none';
    }

    /**
     * Grund des letzten Fehlers: null, 'corrupt' oder 'unsupported'
     * (Zip64, Verschlüsselung oder anderes Kompressionsverfahren).
     */
    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public function open(string $path): bool
    {
        $this->close();

        if ($this->useNative && class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                return false;
            }
            $this->native = $zip;
            return true;
        }

        return $this->openFallback($path);
    }

    public function close(): void
    {
        if ($this->native !== null) {
            @$this->native->close();
            $this->native = null;
        }
        $this->entries = [];
        $this->data = '';
        $this->fallback = false;
        $this->lastError = null;
    }

    public function count(): int
    {
        if ($this->native !== null) {
            return (int) $this->native->numFiles;
        }

        return $this->fallback ? count($this->entries) : 0;
    }

    public function entryName(int $index): ?string
    {
        if ($this->native !== null) {
            $name = $this->native->getNameIndex($index);
            return is_string($name) ? $name : null;
        }

        return isset($this->entries[$index]) ? $this->entries[$index]['name'] : null;
    }

    public function entrySize(int $index): ?int
    {
        if ($this->native !== null) {
            $stat = $this->native->statIndex($index);
            if (!is_array($stat)) {
                return null;
            }
            return (int) ($stat['size'] ?? 0);
        }

        return isset($this->entries[$index]) ? $this->entries[$index]['size'] : null;
    }

    /**
     * Dateityp aus den externen Attributen: 0 = unbekannt, 0100000 = Datei,
     * 0040000 = Verzeichnis, 0120000 = Symlink.
     */
    public function entryType(int $index): int
    {
        if ($this->native !== null) {
            $opsys = 0;
            $attributes = 0;
            if (!$this->native->getExternalAttributesIndex($index, $opsys, $attributes)) {
                return 0;
            }
            return ((int) $attributes >> 16) & 0170000;
        }

        return isset($this->entries[$index]) ? $this->entries[$index]['type'] : 0;
    }

    public function entryData(int $index): ?string
    {
        if ($this->native !== null) {
            $data = $this->native->getFromIndex($index);
            return is_string($data) ? $data : null;
        }

        if (!isset($this->entries[$index])) {
            return null;
        }

        return $this->extractFallback($this->entries[$index]);
    }

    /**
     * Liest das End-of-Central-Directory und alle Einträge aus dem Zip.
     */
    private function openFallback(string $path): bool
    {
        if (!function_exists('gzinflate')) {
            return false;
        }
        $data = @file_get_contents($path);
        if (!is_string($data) || strlen($data) < 22) {
            return false;
        }

        $length = strlen($data);
        $searchStart = max(0, $length - 22 - 65535);
        $eocd = null;
        for ($pos = $length - 22; $pos >= $searchStart; $pos--) {
            if (substr($data, $pos, 4) !== "PK\x05\x06") {
                continue;
            }
            $commentLength = unpack('v', substr($data, $pos + 20, 2));
            if (is_array($commentLength) && $pos + 22 + (int) $commentLength[1] === $length) {
                $eocd = $pos;
                break;
            }
        }
        if ($eocd === null) {
            return false;
        }

        $end = unpack(
            'vdisk/vcd_disk/ventries_disk/ventries/Vcd_size/Vcd_offset/vcomment_len',
            substr($data, $eocd + 4, 18)
        );
        if (!is_array($end)) {
            return false;
        }
        if ((int) $end['disk'] !== 0 || (int) $end['cd_disk'] !== 0 || (int) $end['entries_disk'] !== (int) $end['entries']) {
            return false;
        }
        // Zip64 (oder mehr als 65535 Einträge) wird nicht unterstützt; die
        // Paketgrenzen liegen weit darunter.
        if ((int) $end['entries'] === 0xFFFF || (int) $end['cd_size'] === 0xFFFFFFFF || (int) $end['cd_offset'] === 0xFFFFFFFF) {
            $this->lastError = 'unsupported';
            return false;
        }

        $cdOffset = (int) $end['cd_offset'];
        $cdEnd = $cdOffset + (int) $end['cd_size'];
        if ($cdOffset < 0 || $cdEnd > $eocd) {
            return false;
        }

        $entries = [];
        $pos = $cdOffset;
        $totalEntries = (int) $end['entries'];
        for ($i = 0; $i < $totalEntries; $i++) {
            if ($pos + 46 > $length || substr($data, $pos, 4) !== "PK\x01\x02") {
                return false;
            }
            $header = unpack(
                'vmade/vneed/vflags/vmethod/vmtime/vmdate/Vcrc/Vcsize/Vsize/vnlen/velen/vclen/vdisk/vint/Vext/Voffset',
                substr($data, $pos + 4, 42)
            );
            if (!is_array($header)) {
                return false;
            }
            $recordLength = 46 + (int) $header['nlen'] + (int) $header['elen'] + (int) $header['clen'];
            if ($pos + $recordLength > $length || (int) $header['disk'] !== 0) {
                return false;
            }
            if (((int) $header['flags'] & 0x1) !== 0
                || !in_array((int) $header['method'], [0, 8], true)) {
                // Verschlüsselung und andere Kompressionsverfahren werden nicht unterstützt.
                $this->lastError = 'unsupported';
                return false;
            }

            $entries[] = [
                'name' => substr($data, $pos + 46, (int) $header['nlen']),
                'size' => (int) $header['size'],
                'type' => (((int) $header['ext'] >> 16) & 0170000),
                'method' => (int) $header['method'],
                'csize' => (int) $header['csize'],
                'crc' => (int) $header['crc'],
                'offset' => (int) $header['offset'],
                'flags' => (int) $header['flags'],
            ];
            $pos += $recordLength;
        }
        if ($pos > $cdEnd) {
            return false;
        }

        $this->entries = $entries;
        $this->data = $data;
        $this->fallback = true;

        return true;
    }

    /**
     * Entpackt einen Eintrag (Store oder Deflate) und prüft Größe und CRC32.
     *
     * @param array{name: string, size: int, type: int, method: int, csize: int, crc: int, offset: int, flags: int} $entry
     */
    private function extractFallback(array $entry): ?string
    {
        if (($entry['flags'] & 0x1) !== 0) {
            $this->lastError = 'unsupported';
            return null;
        }
        $maxFileBytes = defined('UPGRADE_MAX_FILE_BYTES') ? UPGRADE_MAX_FILE_BYTES : 10485760;
        if ($entry['size'] < 0 || $entry['size'] > $maxFileBytes) {
            return null;
        }

        $offset = $entry['offset'];
        $length = strlen($this->data);
        if ($offset < 0 || $offset + 30 > $length || substr($this->data, $offset, 4) !== "PK\x03\x04") {
            return null;
        }
        $local = unpack('vnlen/velen', substr($this->data, $offset + 26, 4));
        if (!is_array($local)) {
            return null;
        }
        $dataStart = $offset + 30 + (int) $local['nlen'] + (int) $local['elen'];
        $compressedSize = $entry['csize'];
        if ($dataStart < 0 || $compressedSize < 0 || $dataStart + $compressedSize > $length) {
            return null;
        }

        $raw = substr($this->data, $dataStart, $compressedSize);
        if ($entry['method'] === 0) {
            $result = $raw;
        } elseif ($entry['method'] === 8) {
            $result = @gzinflate($raw, $maxFileBytes + 1);
            if (!is_string($result)) {
                $this->lastError = 'corrupt';
                return null;
            }
        } else {
            $this->lastError = 'unsupported';
            return null;
        }

        if (strlen($result) !== $entry['size'] || strlen($result) > $maxFileBytes) {
            $this->lastError = 'corrupt';
            return null;
        }
        if (sprintf('%08x', crc32($result)) !== sprintf('%08x', $entry['crc'])) {
            $this->lastError = 'corrupt';
            return null;
        }

        return $result;
    }
}
