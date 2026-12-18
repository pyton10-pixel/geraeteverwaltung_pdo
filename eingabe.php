<?php
// Fragt eine ganze Zahl >= $min ab. Leere Eingabe = Abbruch (gibt null zurück).
function frageZahl(string $text, int $min): ?int {
    while (true) {
        echo $text . " (leer = abbrechen): ";
        $eingabe = trim((string) fgets(STDIN));

        if ($eingabe === '') {
            return null;                               // Abbruch
        }
        if (ctype_digit($eingabe) && (int)$eingabe >= $min) {
            return (int) $eingabe;                     // gültige Zahl
        }
        echo "-> Bitte eine ganze Zahl >= $min eingeben.\n";
    }
}

// Fragt einen Text ab. Leere Eingabe = Abbruch (gibt null zurück).
function frageText(string $text): ?string {
    echo $text . " (leer = abbrechen): ";
    $eingabe = trim((string) fgets(STDIN));

    if ($eingabe === '') {
        return null;                                   // Abbruch
    }
    return $eingabe;
}

// Fragt nach einer Bestätigung (j/n). Gibt true nur bei 'j' zurück.
function bestaetigen(string $text): bool {
    echo $text . " (j/n): ";
    return strtolower(trim((string) fgets(STDIN))) === 'j';
}
