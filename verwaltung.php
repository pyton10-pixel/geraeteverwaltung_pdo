<?php
require_once 'db.php';
require_once 'repo.php';
require_once 'ausgabe.php';
require_once 'eingabe.php';

$pdo = verbinde();
tabellenAnlegen($pdo);

// --- 1. Liste mit Pagination, Suche & Sortierung anzeigen ---
function menuListe(PDO $pdo): void {
    $seite        = 1;
    $proSeite     = 10;
    $suche        = '';
    $sortSpalte   = 'id';
    $sortRichtung = 'ASC';

    while (true) {
        $gesamt       = zaehleGeraete($pdo, $suche);
        $anzahlSeiten = max(1, (int) ceil($gesamt / $proSeite));

        if ($seite < 1) $seite = 1;
        if ($seite > $anzahlSeiten) $seite = $anzahlSeiten;

        $offset  = ($seite - 1) * $proSeite;
        $geraete = holeGeraeteSeite($pdo, $proSeite, $offset, $suche, $sortSpalte, $sortRichtung);

        echo "\n";
        $filterInfo = ($suche !== '') ? " | Filter: '$suche'" : "";
        echo "Sortierung: $sortSpalte ($sortRichtung)$filterInfo\n";
        zeigeTabelle($geraete);
        echo "Seite $seite von $anzahlSeiten ($gesamt Treffer)\n";
        echo "[v] vor  [z] zurück  [s] Seite  [f] Suche  [r] Filter löschen  [o] Sortieren  [0] Hauptmenü\n";
        echo "Befehl: ";

        $befehl = strtolower(trim((string) fgets(STDIN)));

        if ($befehl === 'v') {
            if ($seite < $anzahlSeiten) $seite++;
            else echo "-> Bereits auf der letzten Seite.\n";
        } elseif ($befehl === 'z') {
            if ($seite > 1) $seite--;
            else echo "-> Bereits auf der ersten Seite.\n";
        } elseif ($befehl === 's') {
            $ziel = frageZahl("Seitenzahl (1 - $anzahlSeiten)", 1);
            if ($ziel !== null && $ziel <= $anzahlSeiten) {
                $seite = $ziel;
            } elseif ($ziel !== null) {
                echo "-> Diese Seite existiert nicht.\n";
            }
        } elseif ($befehl === 'f') {
            $begriff = frageText("Suchbegriff (Bezeichnung oder Standort)");
            if ($begriff !== null) {
                $suche = $begriff;
                $seite = 1; // Bei neuer Suche auf Seite 1 starten
            }
        } elseif ($befehl === 'r') {
            $suche = '';
            $seite = 1;
            echo "-> Suchfilter zurückgesetzt.\n";
        } elseif ($befehl === 'o') {
            echo "Sortierspalte: [1] ID  [2] Bezeichnung  [3] Bestand  [4] Gruppe  [5] Standort\n";
            echo "Auswahl: ";
            $spaltenWahl = trim((string) fgets(STDIN));
            $neueSpalte = match ($spaltenWahl) {
                '1' => 'id',
                '2' => 'bezeichnung',
                '3' => 'bestand',
                '4' => 'gruppe',
                '5' => 'standort',
                default => null,
            };

            if ($neueSpalte === null) {
                echo "-> Ungültige Spaltenauswahl.\n";
                continue;
            }

            echo "Richtung: [1] Aufsteigend (ASC)  [2] Absteigend (DESC)\n";
            echo "Auswahl: ";
            $richtungsWahl = trim((string) fgets(STDIN));
            if ($richtungsWahl === '1') {
                $sortSpalte   = $neueSpalte;
                $sortRichtung = 'ASC';
                $seite        = 1;
            } elseif ($richtungsWahl === '2') {
                $sortSpalte   = $neueSpalte;
                $sortRichtung = 'DESC';
                $seite        = 1;
            } else {
                echo "-> Ungültige Richtung.\n";
            }
        } elseif ($befehl === '0') {
            break;
        } else {
            echo "-> Unbekannter Befehl.\n";
        }
    }
}

// --- 2. Neues Gerät anlegen (CREATE) ---
function menuGeraetAnlegen(PDO $pdo): void {
    echo "\n=== Neues Gerät anlegen ===\n";

    echo "\nVerfügbare Gruppen:\n";
    zeigeTabelle(holeGruppen($pdo));
    $gruppeId = frageZahl("Gruppen-ID wählen", 1);
    if ($gruppeId === null) { echo "-> Abgebrochen.\n"; return; }

    echo "\nVerfügbare Standorte:\n";
    zeigeTabelle(holeStandorte($pdo));
    $standortId = frageZahl("Standort-ID wählen", 1);
    if ($standortId === null) { echo "-> Abgebrochen.\n"; return; }

    $bezeichnung = frageText("Gerätebezeichnung");
    if ($bezeichnung === null) { echo "-> Abgebrochen.\n"; return; }

    $bestand = frageZahl("Bestand (Anzahl)", 0);
    if ($bestand === null) { echo "-> Abgebrochen.\n"; return; }

    try {
        $neueId = geraetAnlegen($pdo, $gruppeId, $standortId, $bezeichnung, $bestand);
        echo "-> Erfolg: Gerät wurde mit ID $neueId angelegt!\n";
    } catch (PDOException $e) {
        echo "-> Datenbankfehler beim Anlegen (z. B. ungültige Gruppen-/Standort-ID): " . $e->getMessage() . "\n";
    }
}

// --- 3. Bestehendes Gerät ändern (UPDATE) ---
function menuGeraetAendern(PDO $pdo): void {
    echo "\n=== Gerät ändern ===\n";
    $id = frageZahl("ID des zu ändernden Geräts", 1);
    if ($id === null) { echo "-> Abgebrochen.\n"; return; }

    $alt = holeGeraetById($pdo, $id);
    if (!$alt) {
        echo "-> Fehler: Kein Gerät mit der ID $id gefunden.\n";
        return;
    }

    echo "Aktuelle Daten: {$alt['bezeichnung']} | Bestand: {$alt['bestand']} | Gruppe-ID: {$alt['gruppe_id']} | Standort-ID: {$alt['standort_id']}\n";

    echo "\nVerfügbare Gruppen:\n";
    zeigeTabelle(holeGruppen($pdo));
    $gruppeId = frageZahl("Neue Gruppen-ID", 1);
    if ($gruppeId === null) { echo "-> Abgebrochen.\n"; return; }

    echo "\nVerfügbare Standorte:\n";
    zeigeTabelle(holeStandorte($pdo));
    $standortId = frageZahl("Neuer Standort-ID", 1);
    if ($standortId === null) { echo "-> Abgebrochen.\n"; return; }

    $bezeichnung = frageText("Neue Bezeichnung");
    if ($bezeichnung === null) { echo "-> Abgebrochen.\n"; return; }

    $bestand = frageZahl("Neuer Bestand", 0);
    if ($bestand === null) { echo "-> Abgebrochen.\n"; return; }

    try {
        if (geraetAendern($pdo, $id, $gruppeId, $standortId, $bezeichnung, $bestand)) {
            echo "-> Erfolg: Gerät (ID $id) wurde aktualisiert.\n";
        } else {
            echo "-> Hinweis: Keine Änderungen gespeichert.\n";
        }
    } catch (PDOException $e) {
        echo "-> Datenbankfehler beim Ändern: " . $e->getMessage() . "\n";
    }
}

// --- 4. Gerät löschen (DELETE) ---
function menuGeraetLoeschen(PDO $pdo): void {
    echo "\n=== Gerät löschen ===\n";
    $id = frageZahl("ID des zu löschenden Geräts", 1);
    if ($id === null) { echo "-> Abgebrochen.\n"; return; }

    $geraet = holeGeraetById($pdo, $id);
    if (!$geraet) {
        echo "-> Fehler: Kein Gerät mit der ID $id gefunden.\n";
        return;
    }

    echo "Ausgewählt: [{$geraet['geraet_id']}] {$geraet['bezeichnung']} (Bestand: {$geraet['bestand']})\n";
    if (!bestaetigen("Diesen Datensatz wirklich unwiderruflich löschen?")) {
        echo "-> Löschvorgang abgebrochen.\n";
        return;
    }

    try {
        if (geraetLoeschen($pdo, $id)) {
            echo "-> Erfolg: Gerät (ID $id) wurde gelöscht.\n";
        }
    } catch (PDOException $e) {
        echo "-> Fehler beim Löschen: " . $e->getMessage() . "\n";
    }
}

// --- 5. Gruppen verwalten (CRUD für zweite Tabelle) ---
function menuGruppen(PDO $pdo): void {
    while (true) {
        echo "\n--- GRUPPEN VERWALTEN ---\n";
        zeigeTabelle(holeGruppen($pdo));
        echo "[1] Neue Gruppe anlegen  [2] Gruppe umbenennen  [3] Gruppe löschen  [0] Hauptmenü\n";
        echo "Auswahl: ";

        $wahl = trim((string) fgets(STDIN));

        if ($wahl === '1') {
            $name = frageText("Name der neuen Gruppe");
            if ($name === null) { echo "-> Abgebrochen.\n"; continue; }

            try {
                $neueId = gruppeAnlegen($pdo, $name);
                echo "-> Erfolg: Gruppe '$name' (ID $neueId) angelegt.\n";
            } catch (PDOException $e) {
                // Greift z. B. beim UNIQUE-Constraint (doppelter Name)
                echo "-> Fehler: Gruppe konnte nicht angelegt werden (Name existiert vermutlich schon).\n";
            }

        } elseif ($wahl === '2') {
            $id = frageZahl("Gruppen-ID zum Umbenennen", 1);
            if ($id === null) { echo "-> Abgebrochen.\n"; continue; }

            if (!holeGruppeById($pdo, $id)) {
                echo "-> Fehler: Gruppe mit ID $id nicht gefunden.\n";
                continue;
            }

            $neuerName = frageText("Neuer Gruppenname");
            if ($neuerName === null) { echo "-> Abgebrochen.\n"; continue; }

            try {
                if (gruppeAendern($pdo, $id, $neuerName)) {
                    echo "-> Erfolg: Gruppe (ID $id) wurde in '$neuerName' umbenannt.\n";
                }
            } catch (PDOException $e) {
                echo "-> Fehler: Name konnte nicht geändert werden (existiert vermutlich schon).\n";
            }

        } elseif ($wahl === '3') {
            $id = frageZahl("Gruppen-ID zum Löschen", 1);
            if ($id === null) { echo "-> Abgebrochen.\n"; continue; }

            $gruppe = holeGruppeById($pdo, $id);
            if (!$gruppe) {
                echo "-> Fehler: Gruppe mit ID $id nicht gefunden.\n";
                continue;
            }

            if (!bestaetigen("Gruppe '{$gruppe['name']}' wirklich löschen?")) {
                echo "-> Löschvorgang abgebrochen.\n";
                continue;
            }

            try {
                if (gruppeLoeschen($pdo, $id)) {
                    echo "-> Erfolg: Gruppe '{$gruppe['name']}' wurde gelöscht.\n";
                }
            } catch (PDOException $e) {
                // Hier greift ON DELETE RESTRICT!
                echo "-> Löschen nicht möglich: Dieser Gruppe sind noch Geräte zugeordnet! (ON DELETE RESTRICT)\n";
            }

        } elseif ($wahl === '0') {
            break;
        } else {
            echo "-> Ungültige Auswahl.\n";
        }
    }
}

// --- Hauptschleife ---
while (true) {
    echo "\n====================================\n";
    echo "   GERÄTEVERWALTUNG - HAUPTMENÜ\n";
    echo "====================================\n";
    echo "[1] Geräteliste anzeigen (Blättern)\n";
    echo "[2] Neues Gerät anlegen\n";
    echo "[3] Gerät ändern\n";
    echo "[4] Gerät löschen\n";
    echo "[5] Gruppen verwalten\n";
    echo "[0] Programm beenden\n";
    echo "Auswahl: ";

    $auswahl = trim((string) fgets(STDIN));

    switch ($auswahl) {
        case '1': menuListe($pdo); break;
        case '2': menuGeraetAnlegen($pdo); break;
        case '3': menuGeraetAendern($pdo); break;
        case '4': menuGeraetLoeschen($pdo); break;
        case '5': menuGruppen($pdo); break;
        case '0': echo "Auf Wiedersehen!\n"; exit(0);
        default:  echo "-> Ungültige Auswahl.\n";
    }
}
