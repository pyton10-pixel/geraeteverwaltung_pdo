<?php
require "db.php";

$pdo = verbinde();
tabellenAnlegen($pdo);   // sicherstellen, dass die Tabellen existieren

// 1) JSON-Datei einlesen und in ein PHP-Array umwandeln
$pfad  = "daten/geraeteverwaltung.json";
$daten = json_decode(file_get_contents($pfad), true);

// Prepared Statements einmal vorbereiten (schneller als im Loop immer neu)
$gruppeEinfuegen   = $pdo->prepare("INSERT INTO gruppen (name) VALUES (?)");
$standortEinfuegen = $pdo->prepare("INSERT OR IGNORE INTO standorte (bezeichnung) VALUES (?)");
$standortHolen     = $pdo->prepare("SELECT standort_id FROM standorte WHERE bezeichnung = ?");
$geraetEinfuegen   = $pdo->prepare(
    "INSERT INTO geraete (gruppe_id, standort_id, bezeichnung, bestand) VALUES (?, ?, ?, ?)"
);

try {
    $pdo->beginTransaction();

    foreach ($daten["gruppen"] as $gruppe) {
        // 2) Gruppe anlegen und ihre neue id merken
        $gruppeEinfuegen->execute([$gruppe["name"]]);
        $gruppeId = $pdo->lastInsertId();

        foreach ($gruppe["geraete"] as $geraet) {
            // 3) Standort: anlegen falls neu, dann id holen
            $standortEinfuegen->execute([$geraet["standort"]]);
            $standortHolen->execute([$geraet["standort"]]);
            $standortId = $standortHolen->fetchColumn();

            // 4) Gerät einfügen
            $geraetEinfuegen->execute([
                $gruppeId,
                $standortId,
                $geraet["bezeichnung"],
                $geraet["bestand"]
            ]);
        }
    }

    $pdo->commit();
    echo "Import fertig.\n";
} catch (PDOException $e) {
    $pdo->rollBack();   // bei Fehler alles zurückrollen
    echo "Fehler beim Import: " . $e->getMessage() . "\n";
}
