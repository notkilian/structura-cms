<?php
declare(strict_types=1);

/**
 * Structura CMS – Grundeinstellungen (Tabelle "settings")
 */

/**
 * Lädt alle Einstellungen als Schlüssel-Wert-Paare.
 *
 * @return array<string, string>
 */
function all_settings(bool $refresh = false): array
{
    static $settings = null;

    if ($settings === null || $refresh) {
        $settings = [];
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $settings[(string) $row['setting_key']] = (string) $row['setting_value'];
        }
    }

    return $settings;
}

function setting(string $key, string $default = ''): string
{
    $settings = all_settings();
    return array_key_exists($key, $settings) ? $settings[$key] : $default;
}

/**
 * Speichert mehrere Einstellungen dauerhaft.
 *
 * @param array<string, string> $values
 */
function save_settings(array $values): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?'
    );
    foreach ($values as $key => $value) {
        $value = (string) $value;
        $stmt->execute([(string) $key, $value, $value]);
    }
    all_settings(true);
}
