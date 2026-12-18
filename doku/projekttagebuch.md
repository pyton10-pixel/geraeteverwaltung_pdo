# Projekttagebuch – Geräteverwaltung (PHP & PDO)

**Projekt:** Umstellung der Geräteverwaltung von JSON auf eine Datenbank (SQLite) mit PDO
**Arbeitsauftrag:** `projektauftrag_pdo.md` (Lernfeldkomplex 5/8)


---

## 1. Ziel
Die bisherige Geräteverwaltung hielt alle Daten in einer JSON-Datei und lud sie komplett in Arrays. Das Ziel war eine Konsolenanwendung, die die Daten in einer Datenbank hält und über PDO mit Prepared Statements zugreift, inklusive Menü, Pagination, Suche und Sortierung.

## 2. Vorgehen (chronologisch)

### Schritt 1 – Datenmodell
- Zuerst das Datenmodell überlegt (nicht sofort Code).
- Aus den vorhandenen JSON-Daten abgeleitet: Geräte wiederholen oft denselben Standort und gehören zu einer Gruppe.
- Entscheidung: **3 Tabellen** `gruppen`, `standorte`, `geraete` mit zwei 1:n-Beziehungen. Die aufwändigere EAV-Variante (Zusatzfelder in eigenen Tabellen) aus dem alten UI-Projekt wurde bewusst als optionale Erweiterung zurückgestellt, damit das Modell erklärbar bleibt.

### Schritt 2 – Datenbankschicht (`db.php`)
- Zentrale Funktion `verbinde()` mit `ERRMODE_EXCEPTION`, `FETCH_ASSOC` und `PRAGMA foreign_keys = ON`.
- `tabellenAnlegen()` mit `CREATE TABLE IF NOT EXISTS` für alle 3 Tabellen.
- Constraints: `NOT NULL`, `UNIQUE` (Gruppen-/Standortname), `CHECK (bestand >= 0)`, `FOREIGN KEY ... ON DELETE RESTRICT`.
- Gelernt: Unterschiede MySQL → SQLite (`AUTO_INCREMENT` → `AUTOINCREMENT`, `VARCHAR` → `TEXT`).

### Schritt 3 – Import der Altdaten (`import_json.php`)
- JSON eingelesen (`json_decode`), in einer Transaktion in die Tabellen geschrieben.
- Neuer Kniff: `INSERT OR IGNORE` für die Standorte, damit Dubletten nicht doppelt angelegt werden.
- Ergebnis: 10 Gruppen, 6 Standorte, **402 Geräte** (erfüllt die Forderung nach ≥ 100 Testdatensätzen).

### Schritt 4 – Ausgabe & Pagination (`ausgabe.php`, `repo.php`, `verwaltung.php`)
- `zeigeTabelle()` für eine saubere Tabellenausgabe mit ausgerichteten Spalten.
- `holeGeraeteSeite()` mit `LIMIT`/`OFFSET`; wichtig: LIMIT/OFFSET als `PDO::PARAM_INT` binden.
- Seitenanzeige „Seite X von Y (N Treffer)“, Navigation mit vor/zurück/Seite wählen.

### Schritt 5 – CRUD (`repo.php`, `verwaltung.php`, `eingabe.php`)
- Anlegen/Ändern/Löschen für `geraete` und `gruppen` (zwei Tabellen).
- Eingabehilfen `frageZahl`, `frageText` (leere Eingabe = Abbruch) und `bestaetigen` (j/n).
- Löschen nur mit Bestätigung; beim Löschen einer Gruppe mit Geräten greift `ON DELETE RESTRICT` und es erscheint eine verständliche Meldung statt eines Absturzes.

### Schritt 6 – Suche & Sortierung
- Suche mit `LIKE` in Bezeichnung und Standort.
- Sortierung nach mehreren Spalten, auf-/absteigend. Die Spaltennamen kommen aus einer **Whitelist** (`match`), nie ungeprüft aus der Eingabe, weil Spaltennamen sich nicht als Parameter binden lassen.
- `zaehleGeraete()` zählt mit demselben Suchfilter, damit die Seitenzahl stimmt.

### Schritt 7 – Dokumentation
- `README.txt` (Start, Bedienung, Aufbau), `doku/er_diagramm.md` (ERM), `doku/schema.sql` (Schema mit 3NF-Begründung).

## 3. Wichtige Entscheidungen
- **3 Tabellen statt EAV:** einfacher und erklärbar; EAV als mögliche Erweiterung.
- **SQLite:** keine Server-Installation nötig, Datei wird beim ersten Start automatisch angelegt.
- **Schichtentrennung:** `repo.php` enthält nur SQL und gibt Arrays zurück; Menü-/Ausgabefunktionen enthalten kein SQL. Das erleichtert später den Umstieg auf eine Weboberfläche.

## 4. Probleme und Lösungen
- **Fehlendes `<?php`** in `repo.php`: Datei wurde als Text ausgegeben, Funktionen nicht definiert. `php -l` meldete trotzdem „keine Fehler“ → gelernt: Syntaxcheck ≠ lauffähig, immer auch ausführen.
- **Falsche ID beim Testen:** `AUTOINCREMENT` vergibt gelöschte IDs nie neu (sqlite_sequence). Darum vor Ändern/Löschen immer die aktuelle Liste ansehen.
- **Zwei Dateien `geraete.sqlite`:** eine alte Demo-DB vom Lehrer-Skript auf dem Desktop sorgte für Verwirrung in DBeaver („no such column: geraet_id“). Gelöst, indem die richtige DB im Projektordner verwendet und die alte entfernt wurde.

## 5. Tests
- Syntaxprüfung mit `php -l` je Datei.
- Funktionstests im Terminal (CRUD-Durchlauf, Pagination, Suche „MacBook“ → 10 Treffer, Sortierung, RESTRICT-Ablehnung beim Gruppenlöschen).
- Prüfung auf SQL-Ebene mit DBeaver und `PRAGMA` (Fremdschlüssel, CHECK, GROUP BY).

## 6. KI-Nutzung (Was, Wie, Welche)
- **Welche:** Google Gemini und Claude Code (Anthropic) als Assistent in VS Code.
- **Was:** Hilfe beim Datenmodell, Gerüst/Struktur der Dateien, Erklärung von SQLite-Besonderheiten (`PARAM_INT` bei LIMIT, `INSERT OR IGNORE`, Whitelist-Sortierung), Code-Review, Unterstützung bei Tests im Terminal und Vorlagen für die Dokumentation.
- **Wie:** Schrittweise. Der Code wurde überwiegend selbst geschrieben und ergänzt; die KI hat Gerüste mit Lücken (TODOs) vorgegeben, Fehler erklärt, Verbesserungen vorgeschlagen und beim Testen geholfen. Ziel war, jeden Teil selbst erklären zu können, statt eine fertige Lösung blind zu übernehmen.

## 7. Offen / Ausblick
- Hochladen auf GitHub.
- Mögliche Erweiterungen (Wahlteil): Statistik mit `GROUP BY`, CSV-Export, umschaltbare Datenbank SQLite ↔ MySQL, EAV-Zusatzfelder.
