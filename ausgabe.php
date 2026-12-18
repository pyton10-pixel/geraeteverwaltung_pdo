<?php
// Gibt ein mehrdimensionales Array als formatierte Konsolentabelle aus
function zeigeTabelle(array $zeilen): void {
    if ($zeilen === []) {
        echo "(keine Daten)\n";
        return;
    }
    $spalten = array_keys($zeilen[0]);
    $breite = [];
    foreach ($spalten as $s) {
        $breite[$s] = mb_strlen((string)$s);
        foreach ($zeilen as $z) {
            $breite[$s] = max($breite[$s], mb_strlen((string)$z[$s]));
        }
    }
    $pad = fn($t, $b) => $t . str_repeat(' ', $b - mb_strlen($t));
    $trenn = '+' . implode('+', array_map(fn($s) => str_repeat('-', $breite[$s] + 2), $spalten)) . "+\n";
    
    echo $trenn;
    echo '| ' . implode(' | ', array_map(fn($s) => $pad((string)$s, $breite[$s]), $spalten)) . " |\n";
    echo $trenn;
    foreach ($zeilen as $z) {
        echo '| ' . implode(' | ', array_map(fn($s) => $pad((string)$z[$s], $breite[$s]), $spalten)) . " |\n";
    }
    echo $trenn;
}
