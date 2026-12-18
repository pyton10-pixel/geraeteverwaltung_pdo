-- ====================================================================
-- DATENBANKSCHEMA: Geräteverwaltung (SQLite)
-- Normalisierung: 3. Normalform (3NF)
-- Begründung:
-- - 1NF: Alle Attribute sind atomar (keine Mehrfachwerte in einer Zelle).
-- - 2NF: Alle Tabellen haben einen einspaltigen Primärschlüssel; jedes
--        Nichtschlüsselattribut hängt voll funktional vom PK ab.
-- - 3NF: Gruppen- und Standortnamen wurden in eigene Tabellen ausgelagert,
--        sodass keine transitiven Abhängigkeiten bestehen und Änderungen
--        (z. B. Umbenennung eines Raums) redundanzfrei möglich sind.
-- ====================================================================

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS gruppen (
    gruppe_id INTEGER PRIMARY KEY AUTOINCREMENT,
    name      TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS standorte (
    standort_id INTEGER PRIMARY KEY AUTOINCREMENT,
    bezeichnung TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS geraete (
    geraet_id   INTEGER PRIMARY KEY AUTOINCREMENT,
    gruppe_id   INTEGER NOT NULL,
    standort_id INTEGER NOT NULL,
    bezeichnung TEXT NOT NULL,
    bestand     INTEGER NOT NULL CHECK (bestand >= 0),
    FOREIGN KEY (gruppe_id)   REFERENCES gruppen(gruppe_id)     ON DELETE RESTRICT,
    FOREIGN KEY (standort_id) REFERENCES standorte(standort_id) ON DELETE RESTRICT
);
