<?php

declare(strict_types=1);

/*
 * Intervalle der Darstellungen (Wertanzeige).
 *
 * Fehlerbild 1 (nuc, Symcon 10.0, 12.12.2026): Je Kernelstart 16 Warnungen „Entry in parameter
 * INTERVALS includes unknown sub-parameters“ (module.php, RegisterVariableFloat). Die Intervalle
 * setzten ColorDisplay, das Symcon nicht kennt.
 *
 * Fehlerbild 2 (nuc, 16.12.2026): Der Einspeisezähler L1 (#59503) hat den Wert 30165,9 kWh und
 * zeigt „30,1 kW“, der Bezugszähler daneben richtig „33529,3 kWh“. Der Einspeisezähler benutzte
 * die Intervalle der Leistung (ab 1000 geteilt durch 1000, Einheit kW).
 *
 * Fixture: tests/fixtures/praesentation-wertanzeige_nuc.json ist die unveränderte Ausgabe von
 * IPS_GetPresentation(VARIABLE_PRESENTATION_VALUE_PRESENTATION) am nuc (Symcon 10.0, Revision
 * 76e93ceb, 16.12.2026). Die erlaubten Felder eines Intervalls stehen dort unter
 * groups[…]['presentationParameters']['INTERVALS']['parameters'].
 */

require_once __DIR__ . '/harness.php';

/** Felder, die Symcon für einen Eintrag in INTERVALS kennt, aus der Fixture. */
function erlaubteIntervallFelder(): array
{
    $definition = json_decode(
        (string) file_get_contents(__DIR__ . '/fixtures/praesentation-wertanzeige_nuc.json'),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
    foreach ($definition['groups'] as $gruppe) {
        if (isset($gruppe['presentationParameters']['INTERVALS']['parameters'])) {
            return array_keys($gruppe['presentationParameters']['INTERVALS']['parameters']);
        }
    }
    throw new RuntimeException('INTERVALS nicht in der Fixture gefunden');
}

$erlaubt = erlaubteIntervallFelder();

// Geprüft werden die Summenvariablen. Phasen und Detailkanäle benutzen dieselben Konstanten aus
// MEASUREMENTS, lassen sich im Stub aber nicht anlegen: Er übernimmt geänderte Properties erst in
// parent::ApplyChanges(), und das Modul ruft es nach RegisterVariables() auf.
$instanz = neueInstanz();

$mitIntervallen = 0;
$energie        = 0;
foreach (IPS_GetChildrenIDs($instanz->instanzId()) as $vid) {
    $objekt = IPS_GetObject($vid);
    if ($objekt['ObjectType'] !== 2 /* Variable */) {
        continue;
    }
    $ident       = $objekt['ObjectIdent'];
    $darstellung = IPS_GetVariablePresentation($vid);
    if (!isset($darstellung['INTERVALS'])) {
        continue;
    }
    $mitIntervallen++;
    $intervalle = json_decode($darstellung['INTERVALS'], true, 512, JSON_THROW_ON_ERROR);

    $fremd = [];
    foreach ($intervalle as $eintrag) {
        $fremd = array_merge($fremd, array_diff(array_keys($eintrag), $erlaubt));
    }
    $fremd = array_unique($fremd);
    pruefe($fremd === [], "$ident: Intervalle nur mit Feldern, die Symcon kennt" . ($fremd === [] ? '' : ' (unbekannt: ' . implode(', ', $fremd) . ')'));

    // Ein Zählerstand in kWh bleibt in jedem Intervall eine Energie (Wh, kWh, MWh), nie eine Leistung.
    if (trim($darstellung['SUFFIX'] ?? '') === 'kWh') {
        $energie++;
        $einheiten = array_map(static fn (array $e): string => trim((string) ($e['SuffixValue'] ?? '')), $intervalle);
        $falsch    = array_filter($einheiten, static fn (string $s): bool => !str_ends_with($s, 'Wh'));
        pruefe($falsch === [], "$ident: Zählerstand in kWh zeigt in jedem Intervall eine Energie (" . implode(', ', $einheiten) . ')');
    }
}

// Die Prüfungen oben greifen nur, wenn es die Variablen gibt: 4 Messwerte mit Intervallen
// (Leistung und Zähler, je Bezug und Einspeisung), davon 2 Zählerstände.
pruefe($mitIntervallen === 4, "4 Variablen mit Intervallen angelegt ($mitIntervallen)");
pruefe($energie === 2, "2 Zählerstände in kWh mit Intervallen angelegt ($energie)");

ergebnis();
