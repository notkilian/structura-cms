# Projekt: Eigenes CMS – Minimal MVP

## Ziel

Entwickle ein eigenes, möglichst simples Content Management System (CMS), das sich grundsätzlich an Joomla orientiert.

Es soll zunächst ausschließlich zwei Bereiche geben:

1. Das öffentliche Frontend unter `/`
2. Den Administrationsbereich unter `/administrator`

Das CMS soll es ermöglichen, sich als Administrator anzumelden, Beiträge zu erstellen, zu bearbeiten, zu veröffentlichen und im öffentlichen Frontend anzuzeigen.

**Wichtig: Noch kein aufwendiges Design, kein CSS und keine zusätzlichen Funktionen. Der Fokus liegt ausschließlich auf der funktionierenden technischen Grundlage.**

## 1. Technische Grundlage

Verwende eine einfache, nachvollziehbare Architektur.

Bevorzugt:
- React mit TypeScript für das Frontend.
- Node.js mit TypeScript für das Backend.
- PostgreSQL oder SQLite als Datenbank.
- Eine einfache REST-API.

Vermeide unnötige Abhängigkeiten und überdimensionierte Architekturen.

## 2. Öffentliches Frontend (`/`)

Das öffentliche Frontend soll alle veröffentlichten Beiträge anzeigen.

Funktionen:
- Startseite mit einer Liste veröffentlichter Beiträge.
- Anzeige des Beitragstitels.
- Anzeige des Veröffentlichungsdatums.
- Anzeige eines kurzen Textausschnitts.
- Klick auf einen Beitrag öffnet dessen vollständigen Inhalt.
- Jeder Beitrag besitzt eine eigene URL, beispielsweise `/beitrag/mein-erster-beitrag`.

Nicht veröffentlichte Beiträge dürfen öffentlich nicht zugänglich sein.

## 3. Administratorbereich (`/administrator`)

Der Administrationsbereich ist die zentrale Verwaltungsoberfläche.

### Login

- Login mit Benutzername und Passwort.
- Zugriff auf den Administratorbereich nur nach erfolgreicher Authentifizierung.
- Logout-Funktion.
- Sichere Passwortspeicherung.

Für die erste Version reicht ein einzelner Administrator.

### Dashboard

Nach dem Login erscheint ein simples Dashboard mit:
- Anzahl aller Beiträge.
- Anzahl veröffentlichter Beiträge.
- Anzahl unveröffentlichter Beiträge.
- Liste der zuletzt bearbeiteten Beiträge.

### Beitragsverwaltung

Eine Übersicht aller Beiträge mit:
- Titel.
- Status (veröffentlicht / unveröffentlicht).
- Erstellungsdatum.
- Änderungsdatum.
- Aktionen zum Bearbeiten und Löschen.

Beiträge sollen sich erstellen, bearbeiten, veröffentlichen, unveröffentlichen und löschen lassen.

### Beitrag erstellen und bearbeiten

Jeder Beitrag besitzt zunächst nur folgende Felder:

- Titel (Pflichtfeld).
- Inhalt.
- Veröffentlichungsstatus.
- Erstellungsdatum.
- Änderungsdatum.
- URL-Slug.

Der Editor soll zunächst ein einfaches Textfeld beziehungsweise eine Textarea sein. Kein visueller Page Builder und keine komplexen Formatierungswerkzeuge.

## 4. Datenbank

Erstelle eine möglichst einfache Datenbankstruktur.

Benötigte Tabellen:

**Users**
- id
- username
- password_hash
- created_at

**Posts**
- id
- title
- slug
- content
- published
- created_at
- updated_at

Die Daten müssen dauerhaft in der Datenbank gespeichert werden.

## 5. Technische Anforderungen

- `/` ist das öffentliche Frontend.
- `/administrator` ist der geschützte Administrationsbereich.
- Beide Bereiche verwenden dieselbe Datenbank.
- Beiträge werden über eine API verwaltet.
- Nur authentifizierte Administratoren dürfen Beiträge verändern.
- Nicht veröffentlichte Beiträge dürfen nicht über die öffentliche API abgerufen werden.
- Serverseitige Validierung aller Eingaben.
- Sichere Authentifizierung und Session-Verwaltung.
- Keine fest eingebauten Beispieldaten als Ersatz für echte Datenbankfunktionen.

## 6. Design

Vorerst ausdrücklich kein CSS.

Verwende einfache HTML-Elemente und eine klare, funktionale Struktur.

Keine Designsysteme, keine Animationen, keine Icons und keine visuellen Spielereien.

Das Ziel ist zunächst ein technisch funktionierendes CMS.

## 7. Entwicklungsreihenfolge

1. Projektstruktur und Datenbank einrichten.
2. Administrator-Login implementieren.
3. Geschützten Bereich `/administrator` erstellen.
4. Beitragsverwaltung implementieren.
5. Beiträge in der Datenbank speichern.
6. Öffentliches Frontend erstellen.
7. Veröffentlichte Beiträge öffentlich darstellen.
8. Gesamtes System testen.

## 8. Fertigstellungskriterien

Das MVP ist erst fertig, wenn folgender Ablauf vollständig funktioniert:

1. Administrator öffnet `/administrator`.
2. Administrator meldet sich an.
3. Administrator erstellt einen Beitrag.
4. Administrator speichert ihn zunächst unveröffentlicht.
5. Beitrag erscheint im Backend, aber nicht im öffentlichen Frontend.
6. Administrator veröffentlicht den Beitrag.
7. Beitrag erscheint auf der öffentlichen Startseite.
8. Besucher können den vollständigen Beitrag öffnen.
9. Administrator kann den Beitrag bearbeiten oder löschen.
10. Nach einem Neustart sind sämtliche Daten weiterhin vorhanden.

**Arbeite pragmatisch und halte den Code möglichst einfach. Implementiere ausschließlich die beschriebenen Funktionen. Die Architektur soll später erweiterbar sein, aber jetzt nicht unnötig komplex werden.**
