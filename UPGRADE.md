# Updates und Nutzerdateien

Structura trennt Kern und Nutzerdaten wie Joomla. Ein Update ersetzt nur Kern-Dateien. Konfiguration, eigene Templates und alle Inhalte bleiben erhalten.

## Kern-Dateien (werden bei Updates überschrieben)

Kern sind alle versionierten Projektdateien:

- `index.php`, `install.php`
- `administrator/` (komplett)
- `includes/` (ohne `config.php`), darunter `i18n.php` und `lang/` mit den fünf Sprachpaketen
- `templates/default/` und `templates/.htaccess`
- `public/assets/`
- `README.md`, `UPGRADE.md`

Kern-Dateien werden nicht angepasst. Eigene Anpassungen gehören in ein eigenes Template oder in die Konfiguration. Das gilt auch für die `.htaccess` im Projektstamm: Sie ist Kern und wird bei einem Update ersetzt.

## Nutzerdateien (werden nie überschrieben)

| Bereich | Ort | Hinweis |
|---|---|---|
| Konfiguration | `includes/config.php` | Wird vom Installer erzeugt. Enthält Datenbankzugang, `base_path`, aktives Template und Zeitzone. Steht in `.gitignore` und ist nie in einem Release-Paket. |
| Eigenes Template | `templates/<eigener-name>/` | Eigenes Design, zum Beispiel `templates/site/`. In `includes/config.php` unter `app.template` eintragen. Der Name `default` ist dem Kern vorbehalten. |
| Inhalte und Einstellungen | Datenbank | Beiträge, Administratorkonto, Website-Titel, Kurzbeschreibung und Website-Sprache (`settings.site_language`). |
| Persönliche Sprachwahl | Browser-Cookie `structura_lang` | Wird über die Umschaltung oben rechts gesetzt und gilt für alle Seiten dieses Browsers. Die Sprachpakete selbst sind Kern-Dateien unter `includes/lang/`. |

`templates/default/` ist Kern und wird bei einem Update ersetzt. Wer das Standarddesign anpassen will, kopiert es nach `templates/eigenname/` und stellt `app.template` auf `eigenname` um. Eigene Templates stehen in `.gitignore` und gelangen nicht versehentlich ins Kern-Repository oder in ein Release-Paket.

## Update durchführen

1. Sicherung anlegen: Dateien und Datenbank exportieren.
2. Kern-Release der neuen Version entpacken.
3. Die Kern-Dateien über die bestehende Installation kopieren und vorhandene Kern-Dateien überschreiben. `includes/config.php` und `templates/<eigenname>/` sind nicht im Paket und bleiben unangetastet.
4. Den Administrationsbereich öffnen und Version, Beiträge und Einstellungen prüfen. Der Installer bleibt gesperrt, solange `includes/config.php` existiert.
5. Bei Bedarf den Browser-Cache leeren.

Falls eine künftige Version Datenbankänderungen braucht, liegen die passenden Skripte im Release und werden in den Release-Hinweisen genannt. Inhalte werden dabei nicht gelöscht.

## Release-Paket bauen

Ein Kern-Release entsteht direkt aus dem Repository, damit keine Nutzerdatei enthalten ist:

```bash
git archive --format=zip --prefix=structura/ -o structura-core-1.0.0.zip HEAD
```

Kontrolle, dass keine Konfiguration im Paket liegt:

```bash
unzip -l structura-core-1.0.0.zip | grep "includes/config.php"
```

Der `grep` darf nichts finden. Unter `templates/` enthält das Paket nur `default/` und `.htaccess`. Eigene Templates und `includes/config.php` werden nicht versioniert und sind deshalb nie Teil des Archivs.
