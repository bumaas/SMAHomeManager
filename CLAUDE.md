# SMAHomeManager — Projekt-Hinweise

Symcon-Modul (`IPSModuleStrict`), das die Multicast-Datagramme eines SMA Home Managers /
SMA Energy Meters auswertet (UDP-Multicast 239.12.255.254, Port 9522) und die Messkanäle
als Statusvariablen bereitstellt.

## Struktur

- `SMAHomeManagerDevice/module.php` — einziges Modul (gesamte Logik)
- `SMAHomeManagerDevice/form.json` — Konfigurationsformular; englische Labels dienen als Übersetzungsschlüssel
- `SMAHomeManagerDevice/locale.json` — deutsche Übersetzungen
- `library.json` (Repo-Wurzel) — Version, Build, Datum (Build-Konvention siehe globale CLAUDE.md)
- `tests/check_locale.php` — Übersetzungs-Vollständigkeitscheck (läuft in der CI;
  lokal aus dem Repo-Wurzelverzeichnis: `C:\php\php tests\check_locale.php`)
- `tests/harness.php` — Testrahmen auf dem Kernel-Stub (Submodul `tests/stubs`, symcon/SymconStubs);
  Tests rufen `ReceiveData()` direkt mit dem Hex-Puffer auf, wie er im Debug unter RAW_IN steht
- `tests/check-*.php` — Laufzeit-Checks, laufen in der CI; Fixtures in `tests/fixtures/` sind
  unveränderte Debug-Mitschnitte von Anwendern

## Protokoll-Verarbeitung (SMA-Net)

- `processData()` zerlegt das Datagramm: Header-Prüfung (Protokoll-ID, Seriennummer),
  danach OBIS-Datenstrom im Tag-Length-Value-Format — die byte-genauen Offsets stehen
  als Kommentare direkt in der Funktion.
- Die Zuordnung OBIS-ID → Variable liefert `getLookupMap()`: dynamisch aus `MEASUREMENTS`
  aufgebaut, Einzelphasen über Typ-Offsets. Die Map hängt von den Properties ab
  (Detail-Kanäle, Einzelphasen) — Registrierung und Empfang nutzen dieselbe Map.
- Seriennummern-Filter: ohne konfigurierte Seriennummer werden die Pakete aller Geräte
  verarbeitet (keine Fixierung auf das erste Gerät); `SERIAL_NUMBER` zeigt die zuletzt
  empfangene Seriennummer.
- Reihenfolge in `processData()`: Seriennummern-Filter, Protokoll-ID, erst dann die Drossel
  (verlängertes Aktualisierungsintervall). Ein verworfenes Paket darf das Zeitfenster nicht
  verbrauchen, sonst bekommt bei mehreren Geräten die Instanz des später sendenden Geräts nie
  Werte (Forum t/136892/81, `tests/check-seriennummer-drossel.php`).
- `GetConfigurationForParent()` konfiguriert den Multicast-Socket automatisch —
  Änderungen an Port/Multicast-IP nur dort.

## Variablennamen und Übersetzungen

- Die Anzeigenamen werden in `getModifiedName()` **dynamisch zusammengesetzt**
  (Prefix + übersetzter Basisname + „+"/„−"-Suffix; Summen-Sonderfälle wie
  „Grid Consumption"). Deshalb meldet `tests/check_locale.php` die locale-Schlüssel
  der Variablennamen als „verwaist (nur Hinweis)" — das ist korrekt so.
- Kein fester Text in den zusammengesetzten Namen: Auch das „gesamt“ der Summennamen
  läuft über `Translate('total')`. `tests/check-variablennamen.php` prüft die Namen in
  Englisch und Deutsch (Harness mit `$sprache = 'de'` liest die echte `locale.json`).
- Bei Textänderungen synchron halten: `form.json` (englischer Schlüssel) ↔
  `locale.json` (deutscher Text) ↔ ggf. `README.md`.

## Darstellungen

Keine globalen Profile; Variablen nutzen `VARIABLE_PRESENTATION_VALUE_PRESENTATION`
mit Suffix/Digits und teils Intervall-Umrechnung (kW/kWh) direkt aus `MEASUREMENTS`.

- Zählerstände (Suffix kWh) nehmen `PRESENTATION_INTERVALS_KWH`, Leistungen `_KW`; ein Zähler mit
  kW-Intervall zeigte ab 1000 kWh „30,1 kW“. Intervalle nur mit Feldern, die Symcon kennt
  (kein `ColorDisplay`, sonst Warnung je Variable und Kernelstart). Test `tests/check-darstellung-intervalle.php`
  gegen die Felder aus `IPS_GetPresentation` am nuc (`tests/fixtures/praesentation-wertanzeige_nuc.json`).
- Der Stub übernimmt geänderte Properties erst in `parent::ApplyChanges()`, das Modul ruft es nach
  `RegisterVariables()` auf. Tests sehen deshalb nur die Summenvariablen der Vorgabe-Konfiguration.
