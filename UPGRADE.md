# Updates, Upgrade-Pakete und SQL-Migrationen

Structura trennt Kern und Nutzerdaten wie Joomla. Ein Update ersetzt nur Kern-Dateien. Konfiguration, eigene Templates und alle Inhalte bleiben erhalten.

Es gibt zwei Wege:

1. **Upgrade über die Administration** (empfohlen): Release-Zip unter „Updates“ hochladen. Prüfung, Sicherung, Austausch der Dateien und SQL-Migrationen laufen automatisch.
2. **Manuelles Update**: Kern-Dateien von Hand überschreiben. SQL-Migrationen werden dabei nicht automatisch ausgeführt.

## Upgrade über die Administration

Voraussetzungen:

- PHP-Erweiterung `zip` oder `zlib`. Mit `ZipArchive` (Erweiterung `zip`) werden alle gängigen Zips entpackt; fehlt sie, nutzt der eingebaute Fallback `includes/zip.php` die zlib-Funktionen (`gzinflate`) für Standard-Zips mit den Verfahren Store und Deflate, ohne Zip64 und ohne Verschlüsselung. Die Seite „Updates“ zeigt den aktiven Entpacker an; Zips mit nicht unterstützten Funktionen werden im Fallback mit einer eigenen Meldung abgelehnt.
- Schreibrechte des Webservers auf die Kern-Dateien und Verzeichnisse der Installation.
- Vor dem Update eine Sicherung von Dateien und Datenbank anlegen.

Ablauf auf der Seite „Updates“ in der Administration:

1. Release-Zip auswählen und „Upgrade installieren“ senden.
2. Das Paket wird vollständig geprüft, bevor eine Datei geschrieben wird: Aufbau, Manifest `upgrade.json`, Version, erlaubte Pfade, Größengrenzen und Übereinstimmung der Version mit `STRUCTURA_VERSION` in `includes/bootstrap.php`.
3. Vorhandene Kern-Dateien werden in einem temporären Ordner gesichert.
4. Die Kern-Dateien werden in die Installation kopiert.
5. Die SQL-Migrationen aus `migrations/*.sql` werden in alphabetischer Reihenfolge ausgeführt und in der Tabelle `migrations` protokolliert. Bereits ausgeführte Migrationen werden übersprungen.
6. Schlägt das Kopieren oder eine Migration fehl, werden die bisherigen Dateien aus der Sicherung wiederhergestellt. Die Fehlermeldung nennt die betroffene Migration bzw. Datei und weist darauf hin, dass bereits ausgeführte Datenbankänderungen bestehen bleiben.

Ein Paket mit derselben Version wie die installierte Version ist erlaubt: Die Kern-Dateien werden erneut installiert, bereits ausgeführte SQL-Migrationen werden übersprungen. Ein Paket mit älterer Version (Downgrade) wird abgelehnt.

Die Seite zeigt die installierte Version, die maximale Paketgröße und alle bereits ausgeführten Migrationen mit Datum.

## Paketformat

Ein Upgrade-Paket ist ein Zip-Archiv mit genau einem obersten Ordner, zum Beispiel `structura/`:

```text
structura/
├── upgrade.json
├── index.php
├── install.php
├── administrator/...
├── includes/...            (ohne config.php)
├── templates/default/...
├── templates/.htaccess
├── public/...
├── migrations/
│   ├── README.md
│   └── 20270115_0001_beispiel.sql
├── .htaccess
├── README.md
└── UPGRADE.md
```

### Manifest `upgrade.json`

Liegt direkt im Paketwurzelordner und ist Pflicht:

```json
{
    "format": 1,
    "version": "1.1.0",
    "min_version": "1.0.0"
}
```

- `format`: muss `1` sein.
- `version`: Version im Format `X.Y.Z` (optional mit Suffix wie `-beta.1`). Sie darf nicht älter als die installierte Version sein (die gleiche Version ist erlaubt, etwa zum erneuten Installieren der Kern-Dateien) und muss mit `STRUCTURA_VERSION` in `includes/bootstrap.php` übereinstimmen.
- `min_version`: optional. Das Paket wird nur installiert, wenn die installierte Version mindestens so hoch ist.

### Erlaubte Dateien

Nur Kern-Dateien werden übernommen:

- `.htaccess`, `index.php`, `install.php`, `README.md`, `UPGRADE.md`, `upgrade.json`
- `administrator/` (komplett)
- `includes/` (komplett, außer `includes/config.php` und `includes/config.php*`)
- `templates/default/` und `templates/.htaccess`
- `public/` (komplett)

Pflichtdateien: `upgrade.json`, `index.php`, `administrator/index.php`, `includes/bootstrap.php`, `includes/settings.php`, `includes/media.php`, `includes/i18n.php`, `includes/users.php`, `includes/categories.php`, `includes/schema.php`, `includes/upgrade.php`, `includes/zip.php`. Ab Version 1.0.2 ist `includes/settings.php` Pflichtdatei, ab Version 1.1.0 zusätzlich `includes/media.php`.

Nicht erlaubt und führen zur Ablehnung des ganzen Pakets:

- `includes/config.php` (auch `config.php.tmp-*` und andere Varianten)
- eigene Templates unter `templates/<eigenname>/`
- Pfade mit `..`, absolutem Pfad, Laufwerksbuchstaben, Backslash oder Sonderzeichen
- Symlinks, doppelte Einträge oder mehr als ein Wurzelordner

Dateien unter `migrations/` sind keine Kern-Dateien. Sie werden nicht in die Installation kopiert, sondern nur ausgeführt. Erlaubt sind dort ausschließlich `migrations/README.md` und Dateien `migrations/*.sql` mit der oben genannten Benennung (Endung klein geschrieben). Jede andere Datei unter `migrations/` führt zur Ablehnung des Pakets.

Das Archiv muss sauber sein: Zusätzliche Einträge wie `__MACOSX/`, `.DS_Store`, `.gitignore` oder `.gitattributes` werden abgelehnt. Mit `git archive` (siehe unten) oder `zip -r -X` entsteht ein sauberes Paket. Pfade werden ohne Rücksicht auf Groß-/Kleinschreibung geprüft: `includes/Config.php` und `includes/config.PHP` sind ebenso verboten wie doppelte Pfade, die sich nur in der Schreibweise unterscheiden.

Grenzen: höchstens 1000 Dateien, 25 MB entpackt, 10 MB pro Datei, 64 KB Manifest, 10 MB Zip-Datei. Zusätzlich gilt das kleinere der PHP-Einstellungen `upload_max_filesize` und `post_max_size`; die Seite „Updates“ zeigt die wirksame Grenze an. Die tatsächliche Größe beim Entpacken wird zusätzlich zur Angabe im Zip-Archiv geprüft.

## Kern-Dateien (werden bei Updates überschrieben)

Kern sind alle versionierten Projektdateien:

- `index.php`, `install.php`, `upgrade.json`, `README.md`, `UPGRADE.md`, `.htaccess`
- `administrator/` (komplett)
- `includes/` (ohne `config.php`), darunter `i18n.php`, `media.php`, `upgrade.php` und `lang/` mit den fünf Sprachpaketen
- `templates/default/` und `templates/.htaccess`
- `public/`

Kern-Dateien werden nicht angepasst. Eigene Anpassungen gehören in ein eigenes Template oder in die Konfiguration. Das gilt auch für die `.htaccess` im Projektstamm: Sie ist Kern und wird bei einem Update ersetzt.

## Nutzerdateien (werden nie überschrieben)

| Bereich | Ort | Hinweis |
|---|---|---|
| Konfiguration | `includes/config.php` | Wird vom Installer erzeugt. Enthält Datenbankzugang, `base_path`, aktives Template und Zeitzone. Steht in `.gitignore` und ist nie in einem Release-Paket. |
| Eigenes Template | `templates/<eigener-name>/` | Eigenes Design, zum Beispiel `templates/site/`. In `includes/config.php` unter `app.template` eintragen. Der Name `default` ist dem Kern vorbehalten. |
| Inhalte und Einstellungen | Datenbank | Beiträge, Kategorien, Benutzerkonten und Rollen, Website-Titel, Kurzbeschreibung, Website-Sprache (`settings.site_language`), Logo (`settings.site_logo`, relativer Pfad unter `public/`) und Titel-Option (`settings.site_show_title`, `1` oder `0`). |
| Eigene Dateien unter `public/` | `public/` (z. B. `public/logo.svg`, `public/assets/images/logo.svg` oder Unterordner) | Dateien, die nicht im Upgrade-Paket liegen, werden bei Updates nicht verändert. Sie lassen sich im Dateibrowser (Administratoren und Redakteure) verwalten und in den Einstellungen (nur Administratoren) als Logo auswählen. |
| Persönliche Sprachwahl | Browser-Cookie `structura_lang` | Gilt nur im Administrationsbereich. Die Umschaltung oben rechts erscheint nur nach der Anmeldung; die Sprachpakete selbst sind Kern-Dateien unter `includes/lang/`. |

`templates/default/` ist Kern und wird bei einem Update ersetzt. Wer das Standarddesign anpassen will, kopiert es nach `templates/eigenname/` und stellt `app.template` auf `eigenname` um. Eigene Templates stehen in `.gitignore` und gelangen nicht versehentlich ins Kern-Repository oder in ein Release-Paket.

## SQL-Migrationen

- Ort im Paket: `migrations/`. Dateiname im Format `JJJJMMTT_NNNN_kurze-beschreibung.sql`, z. B. `20270115_0001_add_categories.sql`. Erlaubt sind Buchstaben, Zahlen, Punkt, Unterstrich und Bindestrich, maximal 180 Zeichen.
- Reihenfolge: alphabetisch nach Dateiname.
- Inhalt: eine oder mehrere SQL-Anweisungen, getrennt durch Semikolon. Semikolons in Zeichenketten (`'...'`, `"..."`) und Bezeichnern (`` `...` ``) werden korrekt erkannt. Kommentare mit `--`, `#` und `/* ... */` werden übersprungen; ausführbare MySQL-Kommentare der Form `/*! ... */` bleiben erhalten und werden mit ausgeführt. `DELIMITER` wird nicht unterstützt.
- Jede Datei wird nur einmal ausgeführt. Die Tabelle `migrations` speichert `filename`, `checksum` (SHA-256) und `applied_at`. Eine bereits protokollierte Datei wird bei späteren Paketen übersprungen.
- Leere Migrationen (nur Kommentare oder Leerraum) werden übersprungen und nicht protokolliert.
- MySQL kann DDL-Anweisungen (`CREATE TABLE`, `ALTER TABLE`) nicht zurückrollen. Schreibe Migrationen daher möglichst wiederholbar, etwa mit `CREATE TABLE IF NOT EXISTS`. Schlägt eine Migration fehl, werden die Dateien der Installation aus der Sicherung wiederhergestellt; bereits ausgeführte Datenbankänderungen bleiben bestehen. Die Fehlermeldung in der Administration weist ausdrücklich darauf hin. In diesem Fall die Sicherung der Datenbank einspielen.
- Die Tabelle `migrations` wird vom Installer angelegt und vor dem Ausführen von Migrationen zusätzlich per `CREATE TABLE IF NOT EXISTS` sichergestellt.
- Upgrade-Pakete und Updates können nur von Administratoren hochgeladen und installiert werden. Redakteure erhalten auf der Updates-Seite die HTTP-Antwort 403.
- Bestehende Installationen erhalten die Spalte `users.role` beim ersten Seitenaufruf automatisch (Standard `admin`) und zusätzlich über die idempotente Migration `20261229_0001_add_user_roles.sql`; das erneute Installieren der Kern-Dateien der Version 1.0.0 bleibt damit gefahrlos möglich.
- Ab Version 1.0.1 kommen die Tabelle `categories` und die Spalte `posts.category_id` (nullable, Fremdschlüssel auf `categories.id` mit `ON DELETE SET NULL`) hinzu. Das Upgrade-Paket 1.0.1 führt dafür die idempotente Migration `20261229_0002_add_categories.sql` aus; zusätzlich legt die Anwendung fehlende Schema-Teile beim ersten Bedarf an. Ein Upgrade von 1.0.0 auf 1.0.1 überspringt bereits ausgeführte Migrationen (z. B. `20261229_0001_add_user_roles.sql`) und führt nur die neue Kategorien-Migration aus.
- Version 1.0.2 enthält keine neue SQL-Migration. Logo (Einstellung `settings.site_logo`) und Hamburgermenü sind reine Datei- und Konfigurationsänderungen; Einstellungen, Inhalte und eigene Dateien unter `public/` bleiben erhalten.
- Version 1.1.0 enthält keine neue SQL-Migration. Titel-Option (Einstellung `settings.site_show_title`), Dateibrowser (für Administratoren und Redakteure) und die Umstellung der Logo-Auswahl auf den Dateibrowser (nur Administratoren) sind reine Datei- und Konfigurationsänderungen; Einstellungen, Inhalte und eigene Dateien unter `public/` bleiben erhalten.
- Eigene Templates unter `templates/<eigenname>/` werden bei Updates nicht überschrieben. Ab 1.0.1 die Kategorienavigation aus `templates/default/header.php` in die eigene `header.php` übernehmen, damit die Kategorien im Website-Header erscheinen. Fehlen in einem älteren eigenen Template `category.php` oder `post_list.php`, verwendet Structura automatisch die Standarddateien und bindet weiterhin die eigene `header.php` und `footer.php` ein. Für die kategoriespezifische 404-Meldung in eigenen Templates `$notFoundText` wie in `templates/default/404.php` ausgeben. Ab 1.0.2 gehören das optionale Logo (`$siteLogoUrl` bzw. `site_logo_url()`) und der Menü-Schalter in `header.php` sowie `nav.js` und die passenden CSS-Regeln aus `templates/default/style.css` zum Standard-Template; ab 1.1.0 kommt die Titel-Option (`$siteShowTitle` bzw. `site_show_title_enabled()`) hinzu. Eigene Templates müssen diese Teile übernehmen, um Logo, Titel-Option und Hamburgermenü zu nutzen.

## Manuelles Update

1. Sicherung anlegen: Dateien und Datenbank exportieren.
2. Kern-Release der neuen Version entpacken.
3. Die Kern-Dateien über die bestehende Installation kopieren und vorhandene Kern-Dateien überschreiben. `includes/config.php` und `templates/<eigenname>/` sind nicht im Paket und bleiben unangetastet.
4. SQL-Migrationen aus `migrations/*.sql` in Dateinamen-Reihenfolge mit einem MySQL-Client ausführen und in `migrations` eintragen, falls die Datenbankänderungen gebraucht werden. Alternativ das Update über die Administration durchführen. Die Tabelle `migrations` wird vom Installer bzw. beim ersten Upgrade angelegt; bei einer älteren Installation ohne diese Tabelle zuerst `structura_migrations_table_statement()` aus `includes/schema.php` ausführen. Eintrag je Datei:

   ```sql
   INSERT INTO migrations (filename, checksum, applied_at)
   VALUES ('20270115_0001_beispiel.sql', '<SHA-256-Hexwert>', NOW());
   ```

   Den SHA-256-Hexwert der Datei liefert z. B. `sha256sum migrations/20270115_0001_beispiel.sql`.
5. Den Administrationsbereich öffnen und Version, Beiträge und Einstellungen prüfen. Der Installer bleibt gesperrt, solange `includes/config.php` existiert.
6. Bei Bedarf den Browser-Cache leeren.

## Release-Paket bauen

Vor jedem Release:

1. `STRUCTURA_VERSION` in `includes/bootstrap.php` für ein neues Release erhöhen, z. B. auf `1.2.0`. Nur wenn dieselbe Version bewusst erneut gebaut wird, bleibt der Wert unverändert.
2. `version` in `upgrade.json` auf denselben Wert setzen. Der Wert muss zu `STRUCTURA_VERSION` passen und darf gleich der installierten Version sein (Neuinstallation der Kern-Dateien); ältere Versionen werden abgelehnt. `min_version` nennt die älteste Version, von der aus das Upgrade erlaubt ist.
3. SQL-Migrationen unter `migrations/` ablegen (Dateiname mit Datum und Nummer).
4. Paket direkt aus dem Repository bauen, damit keine Nutzerdatei enthalten ist.

Hinweis für neue Kern-Pfade: Das Upgrade-System akzeptiert nur Pfade, die in der bereits installierten Version in `upgrade_is_core_file()` (`includes/upgrade.php`) erlaubt sind. Ein neuer Top-Level-Pfad (z. B. ein künftiges `plugins/`) muss deshalb zuerst in einer ausgelieferten Version freigegeben werden, bevor ein späteres Paket Dateien daraus mitbringt.

```bash
git archive --format=zip --prefix=structura/ -o structura-core-1.2.0.zip HEAD
```

Kontrolle, dass keine Konfiguration im Paket liegt:

```bash
unzip -l structura-core-1.2.0.zip | grep "includes/config.php"
```

Der `grep` darf nichts finden. Unter `templates/` enthält das Paket nur `default/` und `.htaccess`. Eigene Templates und `includes/config.php` werden nicht versioniert und sind deshalb nie Teil des Archivs.
