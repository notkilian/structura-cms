# Structura CMS

Structura ist ein schlankes Content-Management-System in klassischem PHP. Es besteht aus einem öffentlichen Frontend, einem geschützten Administrationsbereich unter `/administrator` und einer gemeinsamen MySQL- bzw. MariaDB-Datenbank. Die erste Version konzentriert sich auf einen stabilen Kern: Anmeldung mit Rollen (Administrator und Redakteur), Benutzerverwaltung im Administrationsbereich, Beitragsverwaltung mit Kategorien, die Anzeige veröffentlichter Beiträge und eine mehrsprachige Oberfläche auf Deutsch, Englisch, Französisch, Spanisch und Chinesisch.

Es werden keine Frameworks, kein Build-Prozess und kein JavaScript-Paketmanager verwendet.

## Funktionen

**Öffentliches Frontend (`/`)**

- Startseite mit Website-Titel, Kurzbeschreibung und allen veröffentlichten Beiträgen (Titel, Kategorie, Veröffentlichungsdatum, Textauszug, Link zum Beitrag). Kategorien erscheinen als Navigation im Header der Website.
- Kategorieseiten unter `/kategorie/<slug>` mit allen veröffentlichten Beiträgen der Kategorie. Kategorien ohne veröffentlichte Beiträge zeigen einen eigenen Leerzustand; unbekannte Kategorien erhalten dieselbe 404-Seite wie unbekannte Beiträge.
- Logo und Titel im Header: In den Einstellungen öffnet die Logo-Auswahl den Dateibrowser und übernimmt eine Bilddatei aus dem Ordner `public/` als Logo (z. B. `public/assets/images/logo.svg`). Die Option „Titel anzeigen“ (Ja/Nein) legt fest, ob der Website-Titel zusätzlich zum Logo erscheint (Standard: Ja). Ohne Logo bleibt der Titel immer sichtbar; der Website-Titel steht außerdem im Browser-Titel und bei ausgeblendetem Titel als Alternativtext des Logos.
- Hamburgermenü: Auf kleinen Bildschirmen (bis 640 px Breite) klappt die Kategorienavigation in ein Menü zusammen. Der Menü-Schalter wird per JavaScript eingeblendet; ohne JavaScript bleibt die Navigation sichtbar. Das Menü schließt mit Escape oder einem Klick außerhalb.
- Einzelne Beitragsseiten unter `/beitrag/<slug>` mit Kategorie, Titel, Veröffentlichungsdatum und vollständigem Inhalt.
- Entwürfe sind öffentlich nicht erreichbar, auch nicht über die direkte URL. Nicht gefundene und unveröffentlichte Beiträge erhalten dieselbe 404-Seite.
- Beitragstexte werden als reiner Text behandelt und vollständig maskiert ausgegeben (`htmlspecialchars`). Absätze werden durch Leerzeilen gebildet, einzeilige Umbrüche bleiben erhalten.
- Eigenes Template-System unter `templates/`. Aktiv ist das Template `default`; weitere Vorlagen lassen sich später über `templates/<name>/` und die Einstellung `app.template` ergänzen.
- Die Sprache des Frontends folgt der Website-Sprache aus den Einstellungen (Deutsch, Englisch, Französisch, Spanisch oder Chinesisch). Eine Sprachumschaltung gibt es nur in der Administration. Beitragsinhalte bleiben in der Sprache, in der sie geschrieben wurden.

**Administration (`/administrator`)**

- Anmeldung mit Benutzername und Passwort, Logout, geschützte Seiten. Nicht angemeldete Aufrufe werden zum Login umgeleitet. Jedes Konto hat eine Rolle: Administratoren verwalten Benutzer, Einstellungen und Updates; Redakteure bearbeiten Beiträge und Kategorien, nutzen den Dateibrowser und verwalten ihr eigenes Konto.
- Dashboard mit Kennzahlen aus der Datenbank (Beiträge gesamt, veröffentlicht, Entwürfe), zuletzt bearbeiteten Beiträgen, Schnellzugriffen und Website-Status.
- Beitragsverwaltung: Übersicht mit Suche nach Titel, Filter nach Status (alle, veröffentlicht, Entwürfe) und Kategorie, Schnellwechsel zwischen Entwurf und veröffentlicht. Die Kategorie eines Beitrags wird in der Übersicht angezeigt.
- Beitrag erstellen und bearbeiten: Titel (Pflichtfeld), Inhalt (Textarea), Slug (wird automatisch aus dem Titel erzeugt und auf Eindeutigkeit geprüft), Kategorie (optional), Status (Entwurf oder veröffentlicht). Erstellt- und Geändert-Datum werden automatisch gesetzt.
- Kategorien (Redakteure und Administratoren): Kategorien anlegen, bearbeiten und löschen. Name ist Pflichtfeld, Slug wird automatisch aus dem Namen erzeugt (oder frei vergeben) und auf Eindeutigkeit geprüft. Kategorien erscheinen im Header der Website und auf eigenen Kategorieseiten. Beim Löschen einer Kategorie bleiben ihre Beiträge erhalten und verlieren nur die Zuordnung; das Löschen ist durch eine Bestätigungsseite abgesichert.
- Beitrag löschen mit vorgeschalteter Bestätigungsseite (Sicherheitsabfrage). Gelöscht wird erst nach Bestätigung per POST.
- Benutzer (nur Administratoren): Benutzerkonten erstellen, bearbeiten und löschen, Rolle (Administrator oder Redakteur) vergeben. Benutzerkonten können ausschließlich hier im Administrationsbereich erstellt werden; es gibt keine öffentliche Registrierung. Der letzte Administrator und das eigene Konto sind vor Löschen und Herabstufen geschützt; die eigene Rolle ist nicht änderbar.
- Mein Konto (alle angemeldeten Rollen): eigene Kontodaten anzeigen und das eigene Passwort mit Abfrage des aktuellen Passworts ändern.
- Einstellungen (nur Administratoren): Website-Titel, Kurzbeschreibung, Logo und Option „Titel anzeigen“ sowie Standardsprache der Website bearbeiten, Systeminformationen anzeigen. Die Logo-Auswahl öffnet den Dateibrowser, zeigt eine Vorschau und erlaubt das Entfernen des Logos. Die Schaltfläche „Einstellungen speichern“ steht oben im Seitenkopf.
- Dateibrowser (Administratoren und Redakteure): Dateien und Ordner unter `public/` durchsuchen, Ordner erstellen, Dateien hochladen (erlaubte Endungen für Bilder, Web-Assets wie CSS/JS/JSON/XML, PDF, Text, Zip, Schriften, Audio und Video; bis 10 MB pro Datei, begrenzt durch die PHP-Einstellung `upload_max_filesize`), markierte Dateien und Ordner als Zip-Archiv packen und Zip-Archive entpacken. Bilder erscheinen mit Vorschau; versteckte Dateien und Symlinks werden ausgeblendet. Der Auswahlmodus für das Logo in den Einstellungen ist Administratoren vorbehalten; die Auswahl einer Bilddatei führt zurück zu den Einstellungen.
- Updates (nur Administratoren): Upgrade-Paket (Zip) hochladen, prüfen lassen und installieren. Die Kern-Dateien werden gesichert und überschrieben; SQL-Migrationen aus dem Paket werden ausgeführt und protokolliert. Bei einem Fehler werden die Dateien wiederhergestellt. Redakteure haben keinen Zugriff auf Updates, Einstellungen und Benutzerverwaltung (HTTP 403).
- Sprachumschaltung oben rechts in der oberen Leiste – nur im angemeldeten Administrationsbereich. Die gewählte Sprache gilt für die Oberfläche in diesem Browser (Cookie) und ändert nicht die Website-Sprache.
- Eigenständiges, ruhiges Design mit dunkelmariner Seitenleiste, blauer Aktionsfarbe, hellem Blau für aktive Navigation, Grün für veröffentlichte Beiträge und Erfolge, Orange für Entwürfe und Hinweise, Violett für Systembereiche und Türkis für Informationsbereiche. Die Farben haben feste Funktionen und werden über CSS-Variablen gesteuert.

**Installation (`/install.php`)**

- Vier Schritte: Systemprüfung, Datenbankverbindung mit Verbindungstest, Administrator und Website, Zusammenfassung und Abschluss.
- Der Assistent läuft auf Deutsch und speichert Deutsch als Website-Sprache. Die Sprache der Website und der Administration wird danach im Administrationsbereich gewählt.
- Legt die Tabellen `categories`, `users`, `posts`, `settings` und `migrations` an, speichert den Administrator mit `password_hash()` und schreibt die Konfiguration nach `includes/config.php`.
- Nach der Installation ist der Assistent gesperrt, solange `includes/config.php` existiert.

## Voraussetzungen

- PHP 8.3 oder neuer mit den Erweiterungen `pdo_mysql`, `mbstring` und `session`. Für Updates über die Administration wird `zip` oder `zlib` benötigt; `zlib` ist meist vorhanden und dient als Fallback, wenn die `zip`-Erweiterung fehlt.
- MySQL oder MariaDB. Die Datenbank muss vor der Installation angelegt sein und leer sein.
- Apache mit `mod_rewrite` und aktivierten `.htaccess`-Überschreibungen (üblich bei Shared Hosting). Alternativ muss die Umschreibung von `/beitrag/<slug>` auf `index.php?route=post&slug=<slug>` und von `/kategorie/<slug>` auf `index.php?route=category&slug=<slug>` erfolgen.

## Installation

1. Die Projektdateien in das gewünschte Verzeichnis auf dem Webserver kopieren (Wurzelverzeichnis oder Unterordner).
2. Eine leere Datenbank mit `utf8mb4`-Zeichensatz anlegen und die Zugangsdaten bereithalten.
3. In einem Browser `https://ihre-domain.example/install.php` öffnen.
4. Die Systemprüfung bestätigen, die Datenbankdaten eingeben und die Verbindung testen lassen.
5. Benutzername, Passwort sowie Website-Titel und Kurzbeschreibung eintragen.
6. Die Zusammenfassung prüfen und die Installation abschließen.

Nach dem Abschluss:

- `install.php` löschen oder umbenennen. Der Assistent ist bereits durch `includes/config.php` gesperrt; das Entfernen der Datei erhöht die Sicherheit zusätzlich.
- Die Konfiguration liegt in `includes/config.php`. Das Verzeichnis `includes/` ist per `.htaccess` vor direktem Zugriff geschützt. Auf Servern ohne `.htaccess`-Unterstützung muss dieser Schutz anderweitig sichergestellt werden.
- Für eine Neuinstallation `includes/config.php` löschen und die Datenbank leeren bzw. neu anlegen.

Eine Beispielkonfiguration, die der Installer erzeugt:

```php
return [
    'installed' => true,
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'structura',
        'user' => 'db_benutzer',
        'pass' => 'db_passwort',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'base_path' => '',
        'template' => 'default',
        'timezone' => 'Europe/Berlin',
    ],
];
```

`base_path` wird vom Installer automatisch erkannt (leer im Wurzelverzeichnis, z. B. `/structura` in einem Unterordner). Zeitzone und Template können in dieser Datei geändert werden.

## Sprachen

Die Oberfläche von Structura ist in fünf Sprachen verfügbar: Deutsch (`de`), Englisch (`en`), Französisch (`fr`), Spanisch (`es`) und Chinesisch (`zh`, vereinfacht).

- **Sprachumschaltung nur in der Administration:** Nach der Anmeldung lässt sich die Sprache oben rechts in der oberen Leiste umstellen. Die Wahl wird für diesen Browser im Cookie `structura_lang` gespeichert und gilt für alle Seiten der Administration. Frontend, Installationsassistent und die Anmeldeseite haben keine Sprachumschaltung.
- **Website-Sprache:** Sie wird in der Administration unter „Einstellungen“ gewählt und gilt für das Frontend sowie als Ausgangssprache der Administration. Der Installationsassistent speichert Deutsch (`de`). Die Anmeldeseite folgt der im Admin-Bereich gewählten Browsersprache, sonst der Website-Sprache.
- **Inhalte:** Beiträge und eigene Texte werden nicht automatisch übersetzt. Übersetzt werden die Oberfläche, Meldungen, Datumsformate und die Standardtexte des Templates.
- **Sprachpakete:** Die Übersetzungen liegen als Kern-Dateien unter `includes/lang/<code>.php`. Jede Datei enthält die Metadaten (Anzeigename, Datumsformat, Monatsnamen) und alle Texte. Die Website-Sprache steht in der Datenbank (`settings.site_language`), die persönliche Sprachwahl im Admin-Cookie; beide bleiben bei einem Update erhalten.

## Updates und Nutzerdateien

Structura trennt Kern und Nutzerdaten wie Joomla. Ein Update lässt sich über die Administration hochladen oder manuell einspielen. Kern-Dateien werden überschrieben, Nutzerdateien bleiben erhalten:

- **Kern:** alle versionierten Dateien, insbesondere `administrator/`, `includes/` ohne `config.php` (einschließlich `includes/i18n.php`, `includes/categories.php`, `includes/media.php`, `includes/lang/` und `includes/upgrade.php`), `templates/default/`, `public/` (nur die im Paket enthaltenen Dateien wie `assets/images/favicon.svg`), `upgrade.json` und die SQL-Migrationen unter `migrations/`. Sie werden bei einem Update ersetzt bzw. ausgeführt; weitere eigene Dateien unter `public/` bleiben erhalten.
- **Nutzerdateien:** `includes/config.php`, eigene Templates unter `templates/<eigenname>/`, eigene Dateien unter `public/` (z. B. ein Logo, das nicht im Paket liegt) sowie alle Inhalte und Einstellungen in der Datenbank (Beiträge, Kategorien, Website-Titel, Kurzbeschreibung, Logo, Titel-Option `settings.site_show_title`, Website-Sprache) und die persönliche Sprachwahl im Admin-Cookie. Sie sind nicht Teil eines Release-Pakets und werden nie überschrieben.
- **Upgrade über die Administration:** Unter „Updates“ ein Release-Zip hochladen. Das Paket wird vor dem Entpacken geprüft (Manifest `upgrade.json`, Version, erlaubte Pfade), vorhandene Kern-Dateien werden gesichert, dann überschrieben und die SQL-Migrationen ausgeführt. Schlägt das Kopieren oder eine Migration fehl, werden die Dateien wiederhergestellt. Zum Entpacken wird die PHP-Erweiterung `zip` bevorzugt; fehlt sie, entpackt der eingebaute Fallback über `zlib` Standard-Zips (Store/Deflate). Die Seite „Updates“ zeigt den aktiven Entpacker an. Ein Paket mit derselben Version ist erlaubt und installiert die Kern-Dateien erneut; Pakete mit älterer Version werden abgelehnt.
- **SQL-Migrationen:** Jede Datei `migrations/*.sql` wird in Dateinamen-Reihenfolge einmalig ausgeführt und mit Prüfsumme und Datum in der Tabelle `migrations` protokolliert.
- Das Standard-Template `templates/default/` ist Kern. Für eigene Anpassungen das Verzeichnis nach `templates/<eigenname>/` kopieren und in `includes/config.php` unter `app.template` umstellen.
- Ab Version 1.0.1 enthält das Standard-Template die Kategorieseite `category.php`, die Beitragsliste `post_list.php` und die Kategorienavigation in `header.php`. Eigene Templates werden bei Updates nicht überschrieben. Für die Kategorienanzeige im Header die Navigation aus `templates/default/header.php` in die eigene `header.php` übernehmen (dabei `$headerCategories`, `$activeCategorySlug` und `category_url()` verwenden). Fehlen in einem älteren eigenen Template `category.php` oder `post_list.php`, greift Structura für diese Ansichten auf das Standard-Template zurück und bindet weiterhin die vorhandene eigene `header.php` und `footer.php` ein. Für die kategoriespezifische 404-Meldung in eigenen Templates `$notFoundText` wie in `templates/default/404.php` ausgeben. Ab Version 1.0.2 zeigt `templates/default/header.php` ein optionales Logo (`$siteLogoUrl` bzw. `site_logo_url()`) und lädt für das Hamburgermenü `templates/default/nav.js`. Ab Version 1.1.0 kommt der Website-Titel entsprechend der Einstellung „Titel anzeigen“ (`$siteShowTitle` bzw. `site_show_title_enabled()`) hinzu. Für eigene Templates das Markup aus `header.php`, die passenden Regeln aus `style.css` und die Datei `nav.js` übernehmen.

Die vollständigen Regeln, das Paketformat und die Update-Schritte stehen in [UPGRADE.md](UPGRADE.md).

## Datenbank

Alle Zugriffe erfolgen über PDO mit Prepared Statements, `PDO::ATTR_EMULATE_PREPARES` ist deaktiviert.

**categories**: `id`, `name` (eindeutig), `slug` (eindeutig), `created_at`, `updated_at`

**users**: `id`, `username` (eindeutig), `password_hash`, `role` (`admin` oder `editor`, Standard `admin`), `created_at`

**posts**: `id`, `title`, `slug` (eindeutig), `content`, `category_id` (nullable, Fremdschlüssel auf `categories.id` mit `ON DELETE SET NULL`), `published`, `published_at`, `created_at`, `updated_at`. `published_at` speichert das Veröffentlichungsdatum für die Anzeige im Frontend; es wird beim Veröffentlichen gesetzt und beim Zurückziehen auf Entwurf geleert. Indizes liegen auf `published`, `published_at`, `updated_at` und `category_id`.

**settings**: `setting_key` (Primärschlüssel), `setting_value`. Gespeichert sind `site_title`, `site_tagline`, `site_logo` (relativer Pfad einer Bilddatei unter `public/`, z. B. `assets/images/logo.svg`; leer oder fehlend = kein Logo), `site_show_title` (`1` = Website-Titel zusätzlich zum Logo anzeigen, `0` = bei aktivem Logo ausblenden; fehlend = `1`) und `site_language` (Sprachcode der Website, z. B. `de`).

**migrations**: `filename` (Primärschlüssel), `checksum` (SHA-256), `applied_at`. Protokolliert jede ausgeführte SQL-Migration aus Upgrade-Paketen.

Die Tabellen sind so angelegt, dass spätere Erweiterungen (weitere Inhaltstypen, Medien, Menüs) möglich sind. Bestehende Installationen ohne Spalte `users.role` erhalten sie automatisch als `admin`; die Migration `migrations/20261229_0001_add_user_roles.sql` ist idempotent und Teil des Upgrade-Pakets. Ab Version 1.0.1 kommen die Tabelle `categories` und die Spalte `posts.category_id` hinzu; bestehende Installationen erhalten sie über die idempotente Migration `migrations/20261229_0002_add_categories.sql` aus dem Upgrade-Paket, zusätzlich legt die Anwendung fehlende Schema-Teile beim ersten Bedarf an.

## Sicherheit

- Passwörter werden ausschließlich mit `password_hash()` gespeichert und mit `password_verify()` geprüft.
- Alle schreibenden Formulare (Login, Beiträge, Kategorien, Löschen, Statuswechsel, Benutzer, eigenes Passwort, Einstellungen, Upgrade-Upload, Installer) sind durch CSRF-Tokens geschützt. Ungültige Tokens werden abgewiesen.
- Upgrade-Pakete werden vor dem Entpacken geprüft: genau ein Wurzelordner, keine Pfadwechsel oder Symlinks, nur Kern-Dateien (kein `includes/config.php`, keine eigenen Templates), Manifest und Version müssen passen, Größengrenzen werden eingehalten.
- Sessions nutzen `use_strict_mode`, `use_only_cookies`, `HttpOnly`, `SameSite=Lax` und `secure`, wenn HTTPS aktiv ist. Nach Login, Passwortänderung und Installation wird die Session-ID erneuert (`session_regenerate_id`). Die Session ist an einen Fingerabdruck des Passwort-Hashes gebunden; eine Passwortänderung macht ältere Sessions desselben Kontos ungültig.
- Zugriffskontrolle: Die Anmeldepflicht wird zentral in `administrator/_init.php` erzwungen. Nur Login und Logout sind ausdrücklich öffentlich. Benutzerverwaltung, Einstellungen und Updates prüfen zusätzlich `require_admin_user()` (HTTP 403 für Redakteure); der Dateibrowser ist für alle angemeldeten Benutzer nutzbar, der Logo-Auswahlmodus darin bleibt Administratoren vorbehalten. Die Rolle wird bei jeder Anfrage frisch aus der Datenbank gelesen. Benutzerkonten werden ausschließlich im Administrationsbereich erstellt, es gibt keine öffentliche Registrierung.
- Eingaben werden serverseitig validiert und normalisiert. Slugs erlauben nur Kleinbuchstaben, Zahlen und Bindestriche und sind eindeutig.
- Sämtliche Ausgaben werden mit `htmlspecialchars()` maskiert.
- Sicherheits-Header werden zentral gesetzt: `Content-Security-Policy`, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`.
- `includes/` und direkte Aufrufe von Template-Skripten sind per `.htaccess` gesperrt, Verzeichnisauflistungen sind deaktiviert.

## Projektstruktur

```text
structura/
├── administrator/
│   ├── index.php            Dashboard
│   ├── login.php            Anmeldung
│   ├── logout.php           Abmeldung (POST mit CSRF-Schutz)
│   ├── _init.php            gemeinsamer Start der Admin-Seiten
│   ├── posts/               index.php, create.php, edit.php, delete.php, toggle.php
│   ├── categories/          index.php, create.php, edit.php, delete.php
│   ├── users/               index.php, create.php, edit.php, delete.php (nur Administratoren)
│   ├── profile/index.php    Mein Konto und Passwortänderung
│   ├── media/index.php      Dateibrowser für public/ (Administratoren und Redakteure)
│   ├── settings/index.php   Website-Einstellungen (nur Administratoren)
│   ├── updates/index.php    Upgrade per Paket-Upload und SQL-Migrationen
│   └── assets/              admin.css, admin.js, Schriften
├── includes/
│   ├── bootstrap.php        gemeinsamer Bootstrap
│   ├── config.php           vom Installer erzeugt (nicht im Repository)
│   ├── database.php         PDO-Verbindung
│   ├── auth.php             Session, Anmeldung und Rollenprüfung
│   ├── users.php            Benutzerkonten, Rollen und Validierung
│   ├── categories.php       Kategorien, Zuordnung und Validierung
│   ├── functions.php        Helfer (URLs, Escaping, CSRF, Slugs, Datum)
│   ├── i18n.php             Sprachen, Sprachumschaltung, Übersetzungsfunktionen
│   ├── lang/                Sprachpakete de.php, en.php, fr.php, es.php, zh.php
│   ├── posts.php            Beitragsdaten und Validierung
│   ├── settings.php         Einstellungen und Logo-Helfer
│   ├── media.php            Dateibrowser-Helfer (Pfade, Upload, Packen, Entpacken)
│   ├── schema.php           Tabellendefinitionen für den Installer
│   ├── template.php         Template-Lader
│   ├── upgrade.php          Upgrade-Pakete prüfen, installieren, SQL-Migrationen
│   ├── zip.php              Zip-Leser (ZipArchive oder zlib-Fallback)
│   ├── icons.php            SVG-Icons und Markenzeichen
│   ├── post_form.php        gemeinsames Beitragsformular
│   ├── category_form.php    gemeinsames Kategorieformular
│   └── admin_header.php, admin_sidebar.php, admin_footer.php
├── templates/
│   ├── .htaccess
│   └── default/             index.php, category.php, post.php, 404.php, header.php, footer.php, post_list.php, nav.js, style.css, Schriften
├── migrations/              SQL-Migrationen (README.md, *.sql je Release, u. a. Benutzerrollen und Kategorien)
├── public/                  favicon.svg unter assets/images/ und Platz für eigene Logo-Dateien
├── index.php                öffentliches Frontend
├── install.php              Installationsassistent
├── upgrade.json             Manifest des Release-Pakets
├── .htaccess                URL-Rewriting für das Frontend
├── UPGRADE.md               Update-Konzept, Paketformat und SQL-Migrationen
└── README.md
```

## Versionsverlauf

### Version 1.1.0

**Hinzugefügt**

- Dateibrowser (Administratoren und Redakteure): Dateien und Ordner unter `public/` durchsuchen, Ordner erstellen, Dateien hochladen, markierte Dateien und Ordner als Zip-Archiv packen sowie Zip-Archive entpacken. Versteckte Dateien und Symlinks bleiben ausgeblendet; Pfade, Dateitypen und Größengrenzen werden geprüft. Für Upload und Entpacken gilt dieselbe Endungs-Whitelist (Bilder, Web-Assets wie CSS, JS, JSON und XML, PDF, Text, Zip, Schriften, Audio und Video); ausführbare Dateien und Ordner werden auch in Archiven abgelehnt. Das Entpacken schreibt erst nach vollständiger Prüfung und stellt bei einem Fehler bereits geschriebene Dateien wieder her.
- Logo-Auswahl über den Dateibrowser (nur Administratoren): Bilddatei aus dem Ordner `public/` mit den Endungen SVG, PNG, JPG/JPEG, WebP, GIF und AVIF wählen. Die Auswahl zeigt eine Vorschau; gespeichert wird der relative Pfad in `settings.site_logo`.
- Logo und Titel im Header der Website: Standardmäßig erscheinen Logo und Website-Titel gemeinsam. Die Einstellung „Titel anzeigen“ (Ja/Nein, `settings.site_show_title`) blendet den Titel bei aktivem Logo aus; ohne Logo bleibt der Titel sichtbar. Bei ausgeblendetem Titel bleibt der Website-Titel als Alternativtext und im Browser-Titel erhalten.
- Template-Variablen und Helfer für eigene Templates: `$siteShowTitle` und `site_show_title_enabled()`.

**Geändert**

- Einstellungsseite: Logo-Feld mit Vorschau, Entfernen-Option und Hinweis für eigene Templates; die Logo-Auswahl öffnet den Dateibrowser statt einer Dropdown-Liste. Die Schaltfläche „Einstellungen speichern“ steht oben im Seitenkopf.
- Rollen: Der Dateibrowser steht jetzt auch Redakteuren zur Verfügung; Einstellungen, Logo-Auswahl und Updates bleiben Administratoren vorbehalten.
- Upgrade-Pakete: Ab Version 1.1.0 ist `includes/media.php` Pflichtdatei im Upgrade-Paket; Version 1.1.0 in `STRUCTURA_VERSION` und `upgrade.json` (`min_version` 1.0.0). Es gibt keine neue SQL-Migration.
- Übersetzungen (fünf Sprachen), Administrations- und Template-Styles, JavaScript sowie `README.md` und `UPGRADE.md` erweitert.

### Version 1.0.2

**Hinzugefügt**

- Logo-Auswahl in den Einstellungen (nur Administratoren): Bilddatei aus dem Ordner `public/` mit den Endungen SVG, PNG, JPG/JPEG, WebP, GIF und AVIF wählen. Die Auswahl zeigt eine Vorschau; gespeichert wird der relative Pfad in `settings.site_logo`.
- Logo im Header der Website: Das Logo ersetzt den Text des Website-Titels; der Titel bleibt als Alternativtext und im Browser-Titel erhalten. Ohne Logo oder bei fehlender Datei bleibt der Header textbasiert.
- Hamburgermenü: Auf kleinen Bildschirmen (bis 640 px Breite) klappt die Kategorienavigation hinter einem Menü-Schalter oben rechts zusammen. Das Menü schließt per Escape, Klick außerhalb und beim Wechsel auf Desktop-Breite; ohne JavaScript bleibt die Navigation sichtbar. Neue Datei `templates/default/nav.js`.
- Template-Variablen und Helfer für eigene Templates: `$siteLogoUrl` und `site_logo_url()`.

**Geändert**

- Einstellungsseite: Logo-Feld als Dropdown-Liste mit Vorschau und Hinweis für eigene Templates, die die Logo-Ausgabe aus dem Standard-Template übernehmen müssen.
- Upgrade-Pakete: Ab Version 1.0.2 ist `includes/settings.php` Pflichtdatei im Upgrade-Paket; Version 1.0.2 in `STRUCTURA_VERSION` und `upgrade.json` (`min_version` 1.0.0). Es gibt keine neue SQL-Migration.
- Übersetzungen (fünf Sprachen), Administrations- und Template-Styles, JavaScript sowie `README.md` und `UPGRADE.md` erweitert.

### Version 1.0.1

**Hinzugefügt**

- Kategorienverwaltung im Administrationsbereich (Administratoren und Redakteure): Kategorien anlegen, bearbeiten und löschen; Name und Slug sind eindeutig, der Slug wird aus dem Namen erzeugt oder frei vergeben.
- Zuordnung von Beiträgen zu optional einer Kategorie sowie Kategorie-Spalte, Kategorie-Filter und Kategorie-Auswahl in der Beitragsverwaltung.
- Kategorieseiten unter `/kategorie/<slug>` mit den veröffentlichten Beiträgen der Kategorie, eigenem Leerzustand und eigener 404-Meldung; Kategorien als Navigation im Header der Website mit aktiver Markierung (`aria-current`) und als Label auf Beitragskarten und Beitragsseiten.
- Migration `migrations/20261229_0002_add_categories.sql`: Tabelle `categories` und Spalte `posts.category_id` (nullable, `ON DELETE SET NULL`); bestehende Installationen ergänzen fehlende Schema-Teile automatisch.
- Template-Dateien `category.php` und `post_list.php` sowie `$notFoundText` für die Kategorie-404-Meldung.

**Geändert**

- Beim Löschen einer Kategorie bleiben die Beiträge erhalten und verlieren nur ihre Zuordnung.
- Template-Lader: Fehlen `category.php`, `post_list.php` oder andere Vorlagen in einem älteren eigenen Template, greift Structura auf `templates/default/` zurück und nutzt weiterhin die vorhandene eigene `header.php` und `footer.php`.
- Version 1.0.1 in `STRUCTURA_VERSION` und `upgrade.json` (`min_version` 1.0.0); `includes/categories.php` ist Pflichtdatei im Upgrade-Paket; `.htaccess` leitet `/kategorie/<slug>` an das Frontend um.
- Übersetzungen (fünf Sprachen), Styles sowie `README.md`, `UPGRADE.md` und `migrations/README.md` erweitert.

### Version 1.0.0

Erstes Release.

**Hinzugefügt**

- Öffentliches Frontend: Startseite mit veröffentlichten Beiträgen (Titel, Veröffentlichungsdatum, Textauszug), Beitragsseiten unter `/beitrag/<slug>`, 404-Seite für unbekannte und unveröffentlichte Beiträge; Beiträge werden als reiner Text maskiert ausgegeben.
- Administrationsbereich unter `/administrator`: Anmeldung und Abmeldung, Dashboard mit Kennzahlen, Beitragsverwaltung (Suche, Statusfilter, Erstellen, Bearbeiten, Veröffentlichen, Zurückziehen, Löschen mit Bestätigungsseite, automatische Slugs) sowie Einstellungen für Website-Titel, Kurzbeschreibung und Website-Sprache.
- Benutzer und Rollen: Administratoren und Redakteure; Benutzerkonten werden ausschließlich im Administrationsbereich angelegt, verwaltet und gelöscht. Der letzte Administrator und das eigene Konto sind geschützt; Administratoren verwalten Benutzer, Einstellungen und Updates, Redakteure bearbeiten Beiträge und ihr eigenes Konto („Mein Konto“ mit Passwortänderung).
- Fünf Oberflächensprachen (Deutsch, Englisch, Französisch, Spanisch, Chinesisch); die Sprachumschaltung liegt in der Administration oben rechts und speichert die Wahl im Browser-Cookie, die Website-Sprache gilt für das Frontend.
- Template-System unter `templates/<name>/` mit dem Standard-Template `default`.
- Installationsassistent mit vier Schritten; legt die Tabellen `users`, `posts`, `settings` und `migrations` an, speichert den Administrator mit `password_hash()` und schreibt `includes/config.php`. Nach der Installation ist der Assistent gesperrt.
- Update-System über die Administration: Upgrade-Pakete (Zip) mit Manifest und Prüfung, Sicherung und Wiederherstellung der Kern-Dateien, Schutz von `includes/config.php`, eigenen Templates und eigenen Dateien unter `public/`, SQL-Migrationen mit Prüfsumme und Protokoll, zlib-Fallback ohne `zip`-Erweiterung sowie erneute Installation derselben Version (Downgrades werden abgelehnt).
- Migration `migrations/20261229_0001_add_user_roles.sql` für die Spalte `users.role` bei bestehenden Installationen.

## Hinweise zum Funktionsumfang

- **Logo, Hamburgermenü, Titel-Option und Dateibrowser:** Logo und Hamburgermenü sind ab Version 1.0.2 enthalten; Titel-Option, Dateibrowser und der Zugriff für Redakteure kommen ab Version 1.1.0 hinzu. Der Dateibrowser steht Administratoren und Redakteuren zur Verfügung; das Logo wird in den Einstellungen über den Dateibrowser aus dem Ordner `public/` gewählt (nur Administratoren). Die Option „Titel anzeigen“ bestimmt, ob der Website-Titel zusätzlich zum Logo erscheint.
- **Dateitypen im Dateibrowser:** Hochladen und Entpacken erlauben dieselben Endungen (Bilder, CSS, JS, JSON, XML, Map, Webmanifest, PDF, Text, CSV, Markdown, Zip, Schriften, Audio und Video). Ausführbare Dateien und Ordner (z. B. PHP, CGI, Skripte) werden abgelehnt.
- **Kategorien** sind ab Version 1.0.1 enthalten. Jeder Beitrag gehört höchstens einer Kategorie an; Beiträge ohne Kategorie bleiben auf der Startseite und unter allen Beiträgen sichtbar. Kategorien erscheinen im Header der Website und auf eigenen Kategorieseiten unter `/kategorie/<slug>`.
- **Benutzer und Rollen** umfassen Administratoren und Redakteure. Konten werden ausschließlich im Administrationsbereich erstellt; eine öffentliche Registrierung gibt es nicht. Administratoren verwalten Benutzer, Einstellungen und Updates, Redakteure bearbeiten Beiträge und Kategorien, nutzen den Dateibrowser und verwalten ihr eigenes Konto.
- Die obere Leiste zeigt den angemeldeten Benutzer mit Rollen-Kennzeichnung sowie die Abmeldung; das eigene Konto mit Passwortänderung liegt unter „Mein Konto“. Ein Benachrichtigungsbereich kann dort später ergänzt werden.
- Die Schriften IBM Plex Sans, IBM Plex Mono und Source Serif 4 stehen unter der SIL Open Font License und werden lokal ausgeliefert; es werden keine externen Ressourcen geladen.
