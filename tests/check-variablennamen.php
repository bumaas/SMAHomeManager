<?php

declare(strict_types=1);

/*
 * Variablennamen in beiden Sprachen.
 *
 * Fehlerbild (Vorab-Review 16.12.2026): getModifiedName() hängte an die vier Summennamen ein festes
 * deutsches „gesamt“. Auf einer englischen Anlage hieß die Variable dann
 * „Grid Consumption (Real Power(+) gesamt)“.
 *
 * Die deutschen Namen bleiben, wie sie die README nennt (Abschnitt Statusvariablen).
 */

require_once __DIR__ . '/harness.php';

const SUMMEN = [
    'SUM_Real_Power_pos'         => ['Grid Consumption (Real Power(+) total)', 'Netzbezug (Wirkleistung(+) gesamt)'],
    'SUM_Real_Power_neg'         => ['Grid Feed-In (Real Power(-) total)', 'Netzeinspeisung (Wirkleistung(-) gesamt)'],
    'SUM_Counter_Real_Power_pos' => ['Grid Consumption Counter (Counter Real Power(+) total)', 'Netzbezug Zähler (Zähler Wirkleistung(+) gesamt)'],
    'SUM_Counter_Real_Power_neg' => ['Grid Feed-In Counter (Counter Real Power(-) total)', 'Netzeinspeisung Zähler (Zähler Wirkleistung(-) gesamt)'],
];

/** Instanz mit allen Kanälen (Detailkanäle und Einzelphasen) in der gewählten Sprache. */
function instanzMitAllenKanaelen(string $sprache): SMAHomeManagerDeviceHarness
{
    SMAHomeManagerDeviceHarness::$sprache = $sprache;
    $instanz = neueInstanz();
    IPS_SetProperty($instanz->instanzId(), 'ShowDetailedChannels', true);
    IPS_SetProperty($instanz->instanzId(), 'ShowSinglePhases', true);
    IPS_ApplyChanges($instanz->instanzId());
    return $instanz;
}

foreach (['en' => 0, 'de' => 1] as $sprache => $spalte) {
    echo "Sprache $sprache\n";
    $namen = instanzMitAllenKanaelen($sprache)->namen();
    foreach (SUMMEN as $ident => $erwartet) {
        pruefe(($namen[$ident] ?? '') === $erwartet[$spalte], "$ident heißt „{$erwartet[$spalte]}“ (" . ($namen[$ident] ?? '—') . ')');
    }
    if ($sprache === 'en') {
        $deutsch = array_filter($namen, static fn (string $n): bool => (bool) preg_match('/gesamt|Zähler|Wirkleistung/u', $n));
        pruefe($deutsch === [], 'kein englischer Name enthält deutsche Wörter (' . implode(', ', $deutsch) . ')');
    }
    echo "\n";
}

ergebnis();
