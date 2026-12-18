====================================================================
PROJEKT: Geräteverwaltung (PHP & PDO mit SQLite)
====================================================================

1. VORAUSSETZUNGEN & START
- PHP 8.0 oder neuer mit aktivierter PDO-SQLite-Erweiterung (pdo_sqlite).
- Terminal/Konsole im Projektordner öffnen.
- Programm starten:
    php verwaltung.php
  (Unter Windows/XAMPP ggf. mit vollem Pfad: C:\xampp\php\php.exe verwaltung.php)

- Beim ersten Start wird die Datenbankdatei "geraete.sqlite" inklusive
  aller Tabellen und Constraints automatisch angelegt.

2. DATENIMPORT (TESTDATEN)
- Um die über 400 Testdatensätze einmalig aus der JSON-Datei zu laden:
    php import_json.php

3. BEDIENUNG
- Hauptmenü: Steuerung über Zifferneingabe (0 bis 5) und Enter.
- Geräteliste:
  * Seitenweise Anzeige (10 Datensätze pro Seite)
  * [v] Vorblättern, [z] Zurückblättern, [s] Direkte Seitenwahl
  * [f] Suche nach Gerätebezeichnung oder Standort (LIKE-Filter)
  * [r] Aktiven Suchfilter zurücksetzen
  * [o] Sortierung nach Spalte (ID, Bezeichnung, Bestand, Gruppe, Standort)
        auf- oder absteigend (Whitelist-geprüft)
- Geräte [2-4] & Gruppen:
  * Vollständige CRUD-Funktionen (Anlegen, Anzeigen, Ändern, Löschen).
  * Leere Eingabe bricht jeden Vorgang sicher ab, ohne Daten zu verändern.
  * Löschvorgänge erfordern eine explizite Bestätigung (j/n).
  * Gruppen mit zugeordneten Geräten sind durch ON DELETE RESTRICT geschützt.

4. PROGRAMMAUFBAU (Schichtenarchitektur)
- verwaltung.php  : Hauptprogramm, Menüführung und Programmablauf (kein SQL)
- db.php          : Zentrale PDO-Datenbankverbindung & Schema-Erstellung
- repo.php        : Datenzugriffsschicht (alle SQL-Abfragen / Prepared Statements)
- ausgabe.php     : Formatierte Konsolen-Tabellenausgabe (kein SQL)
- eingabe.php     : Validierung der Benutzereingaben & Abbruchlogik
- import_json.php : Einmaliges Import-Skript für die JSON-Alt-/Testdaten
- doku/           : ER-Diagramm, SQL-Schema und Entwicklerdokumentation
