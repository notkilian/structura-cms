# SQL-Migrationen

Dieser Ordner enthält die SQL-Migrationen eines Release-Pakets. Die Dateien
werden beim Update über die Administration (Seite „Updates“) in der
alphabetischen Reihenfolge ihres Dateinamens ausgeführt und in der Tabelle
`migrations` protokolliert.

- Dateiname: `JJJJMMTT_NNNN_kurze-beschreibung.sql` (Endung klein), zum
  Beispiel `20270115_0001_add_categories.sql`. In diesem Ordner sind nur
  `README.md` und solche `.sql`-Dateien erlaubt; andere Dateien führen zur
  Ablehnung des Pakets.
- Inhalt: ein oder mehrere SQL-Anweisungen, getrennt durch Semikolon.
  Kommentare mit `--`, `#` oder `/* ... */` werden übersprungen;
  ausführbare Kommentare `/*! ... */` bleiben erhalten. `DELIMITER` wird
  nicht unterstützt.
- Jede Datei wird nur einmal ausgeführt. MySQL kann DDL-Anweisungen nicht
  zurückrollen; schreibe Migrationen daher möglichst wiederholbar
  (`CREATE TABLE IF NOT EXISTS`, `ADD COLUMN IF NOT EXISTS`). Die
  Fehlermeldung nach einem Fehlschlag weist darauf hin, dass bereits
  ausgeführte Datenbankänderungen bestehen bleiben.
- Die SQL-Dateien werden nicht in die Installation kopiert, sondern nur aus
  dem Paket ausgeführt. Die Tabelle `migrations` speichert Dateiname,
  SHA-256-Prüfsumme und Zeitpunkt.

Weitere Hinweise zum Paketformat stehen in `UPGRADE.md`.
