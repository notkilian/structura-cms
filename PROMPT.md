# Projekt: Structura CMS

## 1. Projektziel

Entwickle ein eigenständiges Content Management System (CMS) namens **Structura**.

Das CMS soll sich konzeptionell an Joomla und WordPress orientieren, aber zunächst bewusst klein und übersichtlich bleiben.

Die erste Version soll ausschließlich folgende Funktionen enthalten:

1. Öffentliches Website-Frontend.
2. Administrationsbereich unter `/administrator`.
3. Administrator-Login.
4. Beitragsverwaltung.
5. Erstellen, Bearbeiten, Veröffentlichen und Löschen von Beiträgen.
6. Anzeige veröffentlichter Beiträge im öffentlichen Frontend.

Das Ziel ist ein tatsächlich funktionierendes CMS und kein statischer UI-Prototyp.

**Wichtig: Entwickle zunächst einen stabilen CMS-Kern. Keine unnötigen Funktionen, keine Plugins, keine komplexen Erweiterungen und keinen visuellen Page Builder.**

---

## 2. Technischer Stack

Structura muss vollständig auf klassischer PHP-Technologie basieren.

Verwende:

- PHP 8.3 oder neuer.
- MySQL oder MariaDB als Datenbank.
- PDO für sämtliche Datenbankzugriffe.
- HTML5.
- CSS3.
- Vanilla JavaScript.
- Apache als bevorzugten Webserver.
- `.htaccess` für URL-Rewriting.

### Explizit nicht verwenden:

- React.
- Next.js.
- Node.js.
- TypeScript.
- Vue.
- Angular.
- Laravel.
- Symfony.
- Andere große Frameworks.

Das Projekt soll ohne Build-Prozess und ohne JavaScript-Paketmanager funktionieren.

PHP generiert die HTML-Seiten serverseitig. Formulare werden über reguläre HTTP-Anfragen verarbeitet.

---

## 3. Design und Benutzeroberfläche

Das Backend soll wie eine etablierte, professionelle Verwaltungssoftware wirken.

Orientiere dich konzeptionell an Joomla und TYPO3, aber entwickle eine eigene visuelle Identität für Structura.

### Designprinzipien

- Professionell und funktional.
- Klare Informationshierarchie.
- Gute Lesbarkeit.
- Kompakte Navigation.
- Sinnvolle Informationsdichte.
- Keine überdimensionierten Elemente.
- Keine unnötigen Animationen.
- Keine übertriebenen Rundungen.
- Keine generischen KI-Dashboard-Layouts.
- Keine dekorativen Farbverläufe als dominantes Gestaltungselement.

### Farbpalette

Verwende eine etwas farbenreichere, aber dennoch professionelle Farbgestaltung.

Primärfarben:
- Dunkles Marineblau für die Seitenleiste.
- Kräftiges Blau als primäre Aktionsfarbe.
- Helles Blau für aktive Navigationselemente.

Zusätzliche Funktionsfarben:
- Grün für veröffentlichte Beiträge und erfolgreiche Aktionen.
- Orange für Entwürfe und Hinweise.
- Violett für sekundäre Systembereiche.
- Türkis für ausgewählte Informationsbereiche.

Die Farben sollen eine Funktion erfüllen und nicht wahllos verteilt werden.

### Backend-Layout

Das Backend soll eine feste linke Navigationsleiste und einen zentralen Arbeitsbereich besitzen.

Die Navigationsleiste enthält:

**Workspace**
- Dashboard
- Beiträge
- Kategorien

**Verwaltung**
- Benutzer
- Einstellungen

Oben befindet sich eine kompakte Leiste mit:
- Aktuellem Bereich.
- Link zur öffentlichen Website.
- Angemeldetem Benutzer.
- Späterer Möglichkeit für Benachrichtigungen.

Das Layout muss auf Desktop, Tablet und Smartphone funktionieren.

### Technische Umsetzung des Designs

- Eigenes CSS.
- Keine CSS-Frameworks.
- Keine externen UI-Komponentenbibliotheken.
- Einheitliche CSS-Variablen für Farben, Abstände und Typografie.
- Wiederverwendbare Komponenten für Buttons, Formulare, Tabellen und Statusanzeigen.
- Backend-CSS und Frontend-CSS voneinander trennen.

---

## 4. Projektstruktur

Verwende eine übersichtliche, modulare PHP-Verzeichnisstruktur.

```text
structura/
│
├── administrator/
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   │
│   ├── posts/
│   │   ├── index.php
│   │   ├── create.php
│   │   ├── edit.php
│   │   └── delete.php
│   │
│   ├── categories/
│   ├── users/
│   ├── settings/
│   │
│   └── assets/
│       ├── css/
│       │   └── admin.css
│       └── js/
│           └── admin.js
│
├── includes/
│   ├── config.php
│   ├── database.php
│   ├── auth.php
│   ├── functions.php
│   ├── admin_header.php
│   ├── admin_sidebar.php
│   └── admin_footer.php
│
├── templates/
│   └── default/
│       ├── index.php
│       ├── post.php
│       └── style.css
│
├── public/
│   └── assets/
│       ├── css/
│       ├── js/
│       └── images/
│
├── index.php
├── .htaccess
├── install.php
└── README.md
```

Die Verzeichnisstruktur darf sinnvoll angepasst werden, sofern die Trennung der einzelnen Systembereiche erhalten bleibt.

---

## 5. Öffentliches Frontend

Das öffentliche Frontend ist unter `/` erreichbar.

Es soll alle veröffentlichten Beiträge anzeigen.

### Startseite

Die Startseite enthält:
- Website-Titel.
- Eine Liste veröffentlichter Beiträge.
- Titel der Beiträge.
- Veröffentlichungsdatum.
- Kurzen Textausschnitt.
- Link zum vollständigen Beitrag.

### Einzelne Beiträge

Jeder Beitrag erhält eine eigene URL.

Beispiel:

`/beitrag/mein-erster-beitrag`

Die Beitragsseite zeigt:
- Titel.
- Veröffentlichungsdatum.
- Vollständigen Inhalt.

### Weitere Anforderungen

- Nur veröffentlichte Beiträge dürfen öffentlich erscheinen.
- Entwürfe dürfen auch bei direktem Aufruf nicht öffentlich zugänglich sein.
- HTML-Ausgaben müssen sicher behandelt werden.
- Die Darstellung soll bewusst schlicht bleiben.

Das Frontend soll ein eigenes Template-System verwenden, damit später unterschiedliche Designs ergänzt werden können.

Für die erste Version reicht das Template `default`.

---

## 6. Administrationsbereich

Der Administratorbereich ist unter `/administrator` erreichbar.

Er ist ausschließlich für angemeldete Administratoren zugänglich.

### 6.1 Login

Implementiere eine einfache Login-Seite.

Funktionen:
- Anmeldung mit Benutzername und Passwort.
- Sichere Authentifizierung über PHP-Sessions.
- Passwortprüfung mit `password_verify()`.
- Logout.
- Schutz vor unberechtigten Zugriffen.
- Verständliche Fehlermeldungen.

Für die erste Version reicht ein einzelner Administrator.

### 6.2 Dashboard

Nach erfolgreichem Login erscheint ein Dashboard.

Es enthält folgende Kennzahlen:

- Beiträge gesamt.
- Veröffentlichte Beiträge.
- Unveröffentlichte Beiträge.

Zusätzlich:
- Zuletzt bearbeitete Beiträge.
- Schnellzugriff zum Erstellen eines Beitrags.
- Schnellzugriff zur Beitragsverwaltung.
- Website-Status.

Die Kennzahlen müssen tatsächlich aus der Datenbank geladen werden.

Keine fest eingebauten Beispieldaten.

### 6.3 Beitragsverwaltung

Unter `/administrator/posts/` befindet sich die Beitragsübersicht.

Die Tabelle enthält:

- Titel.
- Veröffentlichungsstatus.
- Erstellungsdatum.
- Änderungsdatum.
- Bearbeiten-Aktion.
- Löschen-Aktion.

Funktionen:
- Beiträge erstellen.
- Beiträge bearbeiten.
- Beiträge löschen.
- Beiträge veröffentlichen.
- Beiträge unveröffentlichen.
- Beiträge nach Titel durchsuchen.
- Nach Veröffentlichungsstatus filtern.

Die Oberfläche soll übersichtlich und kompakt sein.

### 6.4 Beitragserstellung

Unter `/administrator/posts/create.php` befindet sich die Erstellung eines neuen Beitrags.

Ein Beitrag besitzt zunächst folgende Felder:

| Feld | Beschreibung |
|---|---|
| Titel | Titel des Beitrags, Pflichtfeld |
| Inhalt | Vollständiger Beitragstext |
| Slug | Individuelle URL-Kennung |
| Status | Entwurf oder veröffentlicht |
| Erstellt am | Automatisch gesetzt |
| Geändert am | Automatisch aktualisiert |

Der Editor soll zunächst eine einfache, ausreichend große Textarea sein.

Kein visueller Editor, kein Page Builder und keine komplexen Formatierungswerkzeuge.

Beim Speichern wird der Beitrag dauerhaft in der Datenbank gespeichert.

### 6.5 Beitrag bearbeiten

Bereits vorhandene Beiträge können geöffnet und bearbeitet werden.

Alle gespeicherten Werte werden automatisch in das Formular geladen.

Änderungen werden dauerhaft gespeichert.

### 6.6 Beitrag löschen

Beim Löschen muss eine Sicherheitsabfrage erscheinen.

Nach Bestätigung wird der Beitrag aus der Datenbank entfernt.

---

## 7. Datenbank

Verwende MySQL oder MariaDB.

Der Datenbankzugriff erfolgt ausschließlich über PDO und Prepared Statements.

Erstelle zunächst folgende Tabellen:

### Tabelle: users

- id
- username
- password_hash
- created_at

### Tabelle: posts

- id
- title
- slug
- content
- published
- created_at
- updated_at

Die Datenbankstruktur soll später um Kategorien, Benutzerrollen und weitere Inhaltstypen erweitert werden können.

Verwende sinnvolle Datentypen, Primärschlüssel, eindeutige Indizes und Fremdschlüssel, wo erforderlich.

---

## 8. Installation

Implementiere einen einfachen Installationsassistenten unter `/install.php`.

Dieser soll:

1. Datenbankverbindung konfigurieren.
2. Verbindung zur Datenbank testen.
3. Benötigte Tabellen erstellen.
4. Ersten Administrator anlegen.
5. Grundeinstellungen speichern.
6. Installation abschließen.

Nach erfolgreicher Installation muss der Installer gesperrt oder entfernt werden, damit er nicht erneut ausgeführt werden kann.

Die Zugangsdaten sollen außerhalb öffentlich zugänglicher Verzeichnisse beziehungsweise in einer geschützten Konfigurationsdatei gespeichert werden.

---

## 9. Sicherheit

Sicherheit ist von Anfang an zu berücksichtigen.

Implementiere:

- `password_hash()` und `password_verify()`.
- PDO Prepared Statements.
- CSRF-Tokens für alle schreibenden Formulare.
- Sichere PHP-Session-Konfiguration.
- Session-Regeneration nach erfolgreichem Login.
- Serverseitige Eingabevalidierung.
- Ausgabe-Escaping mit `htmlspecialchars()`.
- Schutz vor SQL-Injection.
- Schutz vor XSS.
- Zugriffskontrolle für sämtliche Administratorseiten.
- Sichere Behandlung von Slugs.
- Schutz vor unberechtigten Änderungen und Löschungen.

Vertraue niemals ausschließlich auf clientseitige Validierung.

---

## 10. Entwicklungsreihenfolge

Entwickle Structura in folgenden Schritten:

### Phase 1 – Fundament
- Projektstruktur erstellen.
- Datenbankverbindung implementieren.
- Installationsassistent erstellen.
- Gemeinsame PHP-Funktionen implementieren.

### Phase 2 – Administrator
- Login.
- Session-Verwaltung.
- Geschützter Administratorbereich.
- Backend-Layout.
- Navigation.
- Dashboard.

### Phase 3 – Beiträge
- Beitragsübersicht.
- Beitrag erstellen.
- Beitrag bearbeiten.
- Beitrag löschen.
- Veröffentlichungsstatus.
- Suche und Filter.

### Phase 4 – Öffentliches Frontend
- Startseite.
- Beitragsübersicht.
- Einzelne Beitragsseiten.
- URL-Rewriting.
- Template `default`.

### Phase 5 – Tests
- Login und Logout testen.
- Berechtigungen überprüfen.
- Beiträge erstellen und bearbeiten.
- Veröffentlichungsstatus testen.
- Direkte Aufrufe unveröffentlichter Beiträge verhindern.
- Datenbankpersistenz überprüfen.
- Sicherheitsfunktionen überprüfen.

---

## 11. Qualitätsanforderungen

Das CMS muss tatsächlich funktionieren.

Beachte folgende Regeln:

- Keine funktionslosen Buttons.
- Keine simulierten Daten.
- Keine rein optischen Funktionen.
- Keine Platzhalterseiten anstelle echter Implementierungen.
- Keine unnötigen Abhängigkeiten.
- Kein Framework-Zwang.
- Keine unnötigen AJAX-Anfragen.
- Keine übermäßig komplizierte Architektur.
- Keine doppelten Implementierungen gemeinsamer Funktionen.

Schreibe sauberen, nachvollziehbaren und modularen PHP-Code.

Vermeide unnötig große Dateien. Lagere wiederverwendbare Funktionen und Layoutbestandteile sinnvoll aus.

Teste jeden Funktionsbereich nach seiner Implementierung.

---

## 12. Langfristige Architektur

Structura soll langfristig zu einem vollwertigen CMS ausgebaut werden können.

Die aktuelle Version bleibt jedoch bewusst minimal.

Berücksichtige bei der Architektur lediglich, dass später folgende Funktionen ergänzt werden können:

- Kategorien und Tags.
- Mehrere Benutzer und Rollen.
- Medienverwaltung.
- Menüverwaltung.
- Verschiedene Templates.
- Plugin-System.
- Custom Content Types.
- Individuelle Felder.
- SEO-Einstellungen.
- Mehrsprachigkeit.
- Versionsverlauf.

Diese Funktionen dürfen in der ersten Version noch nicht implementiert werden.

Vermeide es, zukünftige Funktionen bereits jetzt unnötig vorzubereiten oder zu simulieren.

---

## 13. Abschließendes Ziel

Erstelle ein funktionierendes, eigenständiges CMS namens **Structura**.

Es soll sich in seiner Grundidee an Joomla orientieren:

- Ein öffentliches Frontend.
- Ein separater Administratorbereich.
- Eine gemeinsame Datenbank.
- Eine zentrale Beitragsverwaltung.

Das Backend soll sich wie professionelle, etablierte Software anfühlen und eine eigene visuelle Identität besitzen.

Das System muss auf einem gewöhnlichen PHP-Webhosting mit MySQL oder MariaDB betrieben werden können.

**Priorität hat ein sauber funktionierender CMS-Kern. Nicht die Anzahl der Funktionen.**

Entwickle das System vollständig und teste die implementierten Funktionen. Liefere am Ende eine nachvollziehbare Installationsanleitung und eine Übersicht der tatsächlich implementierten Funktionen.
