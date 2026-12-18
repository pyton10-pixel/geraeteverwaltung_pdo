<?php

// Holt EINE Seite Geräte (inkl. optionaler Suche & Whitelist-Sortierung)
function holeGeraeteSeite(
    PDO $pdo,
    int $proSeite,
    int $offset,
    string $suche = '',
    string $sortSpalte = 'id',
    string $sortRichtung = 'ASC'
): array {
    // 1. Whitelist für Sortierspalten (mind. 2 Spalten + ID als Standard)
    $spalteSql = match ($sortSpalte) {
        'bezeichnung' => 'g.bezeichnung',
        'bestand'     => 'g.bestand',
        'gruppe'      => 'gr.name',
        'standort'    => 's.bezeichnung',
        default       => 'g.geraet_id',
    };

    // 2. Whitelist für Sortierrichtung
    $richtungSql = (strtoupper($sortRichtung) === 'DESC') ? 'DESC' : 'ASC';

    $sql = "SELECT
                g.geraet_id   AS ID,
                gr.name       AS Gruppe,
                g.bezeichnung AS Bezeichnung,
                g.bestand     AS Bestand,
                s.bezeichnung AS Standort
            FROM geraete g
            JOIN gruppen gr  ON g.gruppe_id = gr.gruppe_id
            JOIN standorte s ON g.standort_id = s.standort_id
            WHERE g.bezeichnung LIKE :suche OR s.bezeichnung LIKE :suche
            ORDER BY $spalteSql $richtungSql
            LIMIT :n OFFSET :off";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':suche', '%' . $suche . '%', PDO::PARAM_STR);
    $stmt->bindValue(':n',     $proSeite,          PDO::PARAM_INT);
    $stmt->bindValue(':off',   $offset,            PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Zählt alle Geräte passend zum Suchfilter (für "von X Seiten")
function zaehleGeraete(PDO $pdo, string $suche = ''): int {
    $sql = "SELECT COUNT(*)
            FROM geraete g
            JOIN standorte s ON g.standort_id = s.standort_id
            WHERE g.bezeichnung LIKE :suche OR s.bezeichnung LIKE :suche";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':suche' => '%' . $suche . '%']);
    return (int) $stmt->fetchColumn();
}

// Hilfsfunktionen, um Gruppen und Standorte beim Anlegen/Ändern auszuwählen
function holeGruppen(PDO $pdo): array {
    return $pdo->query("SELECT gruppe_id AS ID, name AS Name FROM gruppen ORDER BY gruppe_id")->fetchAll();
}

function holeStandorte(PDO $pdo): array {
    return $pdo->query("SELECT standort_id AS ID, bezeichnung AS Standort FROM standorte ORDER BY standort_id")->fetchAll();
}

// Einzelnes Gerät per ID holen (für Ändern/Löschen-Prüfung)
function holeGeraetById(PDO $pdo, int $id): array|false {
    $stmt = $pdo->prepare("SELECT * FROM geraete WHERE geraet_id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

// CREATE: Neues Gerät anlegen
function geraetAnlegen(PDO $pdo, int $gruppeId, int $standortId, string $bezeichnung, int $bestand): int {
    $stmt = $pdo->prepare(
        "INSERT INTO geraete (gruppe_id, standort_id, bezeichnung, bestand) 
         VALUES (:gruppe, :standort, :bez, :bestand)"
    );
    $stmt->execute([
        ':gruppe'   => $gruppeId,
        ':standort' => $standortId,
        ':bez'      => $bezeichnung,
        ':bestand'  => $bestand
    ]);
    return (int) $pdo->lastInsertId();
}

// UPDATE: Bestehendes Gerät ändern
function geraetAendern(PDO $pdo, int $id, int $gruppeId, int $standortId, string $bezeichnung, int $bestand): bool {
    $stmt = $pdo->prepare(
        "UPDATE geraete 
         SET gruppe_id = :gruppe, standort_id = :standort, bezeichnung = :bez, bestand = :bestand 
         WHERE geraet_id = :id"
    );
    $stmt->execute([
        ':id'       => $id,
        ':gruppe'   => $gruppeId,
        ':standort' => $standortId,
        ':bez'      => $bezeichnung,
        ':bestand'  => $bestand
    ]);
    return $stmt->rowCount() > 0;
}

// DELETE: Gerät löschen
function geraetLoeschen(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare("DELETE FROM geraete WHERE geraet_id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}


// ===== CRUD für die zweite Tabelle: gruppen =====

// Einzelne Gruppe per ID holen
function holeGruppeById(PDO $pdo, int $id): array|false {
    $stmt = $pdo->prepare("SELECT * FROM gruppen WHERE gruppe_id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

// CREATE: Neue Gruppe anlegen
function gruppeAnlegen(PDO $pdo, string $name): int {
    $stmt = $pdo->prepare("INSERT INTO gruppen (name) VALUES (:name)");
    $stmt->execute([':name' => $name]);
    return (int) $pdo->lastInsertId();
}

// UPDATE: Bestehende Gruppe umbenennen
function gruppeAendern(PDO $pdo, int $id, string $name): bool {
    $stmt = $pdo->prepare("UPDATE gruppen SET name = :name WHERE gruppe_id = :id");
    $stmt->execute([':id' => $id, ':name' => $name]);
    return $stmt->rowCount() > 0;
}

// DELETE: Gruppe löschen (wirft PDOException bei ON DELETE RESTRICT)
function gruppeLoeschen(PDO $pdo, int $id): bool {
    $stmt = $pdo->prepare("DELETE FROM gruppen WHERE gruppe_id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->rowCount() > 0;
}
