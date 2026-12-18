<?php
// Verbindung zur SQLite-Datenbank herstellen
function verbinde() {
    $optionen = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    $pdo = new PDO("sqlite:geraete.sqlite", null, null, $optionen);
    $pdo->exec("PRAGMA foreign_keys = ON");   // Fremdschlüssel in SQLite aktivieren
    return $pdo;
}

// Tabellen anlegen, falls noch nicht vorhanden
function tabellenAnlegen(PDO $pdo) {
    // Tabelle 1: Gerätegruppen (z. B. Notebook, Beamer)
    $pdo->exec("CREATE TABLE IF NOT EXISTS gruppen (
        gruppe_id INTEGER PRIMARY KEY AUTOINCREMENT,
        name      TEXT NOT NULL UNIQUE
    )");

    // Tabelle 2: Standorte (z. B. Raum 1.01, Lager)
    $pdo->exec("CREATE TABLE IF NOT EXISTS standorte (
        standort_id INTEGER PRIMARY KEY AUTOINCREMENT,
        bezeichnung TEXT NOT NULL UNIQUE
    )");

    // Tabelle 3: Geräte (verknüpft Gruppen und Standorte)
    $pdo->exec("CREATE TABLE IF NOT EXISTS geraete (
        geraet_id   INTEGER PRIMARY KEY AUTOINCREMENT,
        gruppe_id   INTEGER NOT NULL,
        standort_id INTEGER NOT NULL,
        bezeichnung TEXT NOT NULL,
        bestand     INTEGER NOT NULL CHECK (bestand >= 0),
        FOREIGN KEY (gruppe_id)   REFERENCES gruppen(gruppe_id)     ON DELETE RESTRICT,
        FOREIGN KEY (standort_id) REFERENCES standorte(standort_id) ON DELETE RESTRICT
    )");
}