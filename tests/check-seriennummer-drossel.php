<?php

declare(strict_types=1);

/*
 * Regressionstest: Zwei SMA-Geräte senden ins selbe Multicast-Netz, jede Instanz filtert per
 * Seriennummer und drosselt mit dem verlängerten Aktualisierungsintervall.
 *
 * Fehlerbild (Forum t/136892/81, 16.12.2026): Die Drossel lief vor dem Seriennummern-Filter.
 * Das erste Paket nach Ablauf des Intervalls verbrauchte das Zeitfenster, auch wenn es vom
 * fremden Gerät stammte und danach verworfen wurde. Kommt das fremde Gerät in jeder Sekunde
 * zuerst, erhält die Instanz nie einen eigenen Wert.
 *
 * Fixture: unveränderter Debug-Mitschnitt der Home-Manager-Instanz (Intervall 0) eines Anwenders.
 * Er enthält jede Sekunde ein Paket des Home Managers 2.0 (Seriennummer 3011957519) und danach
 * eines des Energy Meters (1900201151), über 11 Sekunden.
 */

require_once __DIR__ . '/harness.php';

const SERIAL_HM = '3011957519';
const SERIAL_EM = '1900201151';

/**
 * Liest die RAW_IN-Zeilen des Debug-Mitschnitts, gruppiert nach Sekunde.
 *
 * @return list<list<string>> je Sekunde die Hex-Puffer in Empfangsreihenfolge
 */
function paketeJeSekunde(string $datei): array
{
    $sekunden = [];
    foreach (file($datei, FILE_IGNORE_NEW_LINES) as $zeile) {
        if (!preg_match('/^TXT: (\S+ \S+) \|\s+RAW_IN \| ([0-9A-F]+)$/', $zeile, $m)) {
            continue;
        }
        $sekunden[$m[1]][] = $m[2];
    }
    return array_values($sekunden);
}

/**
 * Spielt den Mitschnitt Sekunde für Sekunde in die Instanz. Die Drossel rechnet mit time();
 * statt zu schlafen, wird der gemerkte Zeitpunkt der letzten Verarbeitung je Sekunde um eine
 * Sekunde zurückgesetzt. Das wirkt wie eine vergangene Sekunde.
 */
function abspielen(SMAHomeManagerDeviceHarness $instanz, array $sekunden): void
{
    foreach ($sekunden as $i => $pakete) {
        if ($i > 0) {
            $instanz->sekundeVergeht();
        }
        foreach ($pakete as $hex) {
            $instanz->ReceiveData(json_encode([
                'DataID' => '{7A1272A4-CBDB-46EF-BFC6-DCF4A53D2FC7}',
                'Buffer' => $hex
            ], JSON_THROW_ON_ERROR));
        }
    }
}

/** @return list<string> die geschriebenen Seriennummern in Reihenfolge */
function geschriebeneSeriennummern(SMAHomeManagerDeviceHarness $instanz): array
{
    $liste = [];
    foreach ($instanz->writes as [$ident, $wert]) {
        if ($ident === 'SERIAL_NUMBER') {
            $liste[] = $wert;
        }
    }
    return $liste;
}

$sekunden = paketeJeSekunde(__DIR__ . '/fixtures/debug-hm-instanz-intervall0-2026-12-16.txt');

echo "Fixture\n";
pruefe(count($sekunden) === 11, '11 Sekunden im Mitschnitt (' . count($sekunden) . ')');
$reihenfolgeOk = true;
foreach ($sekunden as $pakete) {
    $reihenfolgeOk = $reihenfolgeOk && count($pakete) === 2
        && str_contains($pakete[0], 'B386D30F') && str_contains($pakete[1], '7142C4BF');
}
pruefe($reihenfolgeOk, 'jede Sekunde zuerst Home Manager, dann Energy Meter');

foreach ([5, 3] as $intervall) {
    echo "\nEnergy-Meter-Instanz, Seriennummer " . SERIAL_EM . ", Intervall $intervall s\n";
    $em = neueInstanz();
    $em->konfigurieren(SERIAL_EM, $intervall);
    abspielen($em, $sekunden);
    $serien = geschriebeneSeriennummern($em);
    $erwartet = intdiv(count($sekunden) - 1, $intervall) + 1;
    pruefe(count($serien) === $erwartet, "$erwartet Pakete verarbeitet (" . count($serien) . ')');
    pruefe(array_unique($serien) === [SERIAL_EM] || $serien === [], 'nur Pakete des Energy Meters verarbeitet');
    pruefe(($em->werte()['SERIAL_NUMBER'] ?? '') === SERIAL_EM, 'Variable Seriennummer zeigt das Energy Meter');
    pruefe(($em->werte()['SW_VERSION'] ?? '') !== '', 'Software-Version gesetzt');

    echo "\nHome-Manager-Instanz, Seriennummer " . SERIAL_HM . ", Intervall $intervall s (Gegenprobe)\n";
    $hm = neueInstanz();
    $hm->konfigurieren(SERIAL_HM, $intervall);
    abspielen($hm, $sekunden);
    $serien = geschriebeneSeriennummern($hm);
    pruefe(count($serien) === $erwartet, "$erwartet Pakete verarbeitet (" . count($serien) . ')');
    pruefe(array_unique($serien) === [SERIAL_HM], 'nur Pakete des Home Managers verarbeitet');
}

echo "\nEnergy-Meter-Instanz ohne Drossel (Intervall 0)\n";
$em = neueInstanz();
$em->konfigurieren(SERIAL_EM, 0);
abspielen($em, $sekunden);
$serien = geschriebeneSeriennummern($em);
pruefe(count($serien) === 11 && array_unique($serien) === [SERIAL_EM], 'jedes der 11 eigenen Pakete verarbeitet');

ergebnis();
