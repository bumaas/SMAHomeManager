# SMA Home Manager

[![Checks](https://github.com/bumaas/SMAHomeManager/actions/workflows/check.yml/badge.svg)](https://github.com/bumaas/SMAHomeManager/actions/workflows/check.yml)

🇬🇧 [English version](README.en.md)

Ein Symcon-Modul, das die Messwerte eines SMA Energy Meters oder Sunny Home Managers 2.0 einliest: Bezug
und Einspeisung am Netzanschluss als Leistung und als Zählerstand, auf Wunsch je Phase und mit Blind- und
Scheinleistung. Die Werte kommen jede Sekunde direkt aus dem Heimnetz, ohne Cloud und ohne Sunny Portal.
Das Modul liest nur, am Gerät ändert es nichts.

## Wann brauche ich das?

**Sie haben eine Photovoltaik-Anlage und wollen in Symcon sehen, ob gerade Strom bezogen oder eingespeist wird.**
Das Modul liefert beides jede Sekunde als Leistung. Damit lassen sich Verbraucher bei Überschuss einschalten
oder die Energieflüsse in der Visualisierung zeigen.

**Sie wollen Bezug und Einspeisung über Tage, Monate und Jahre auswerten.**
Die Zählerstände kommen direkt aus dem Zähler des SMA-Geräts. Im Archiv als Zähler geloggt, ergeben sie
Tages-, Monats- und Jahreswerte ohne eigene Rechnung.

**Sie vermuten Schieflast oder Spannungsprobleme an einer Phase.**
Auf Wunsch zeigt das Modul L1, L2 und L3 einzeln, mit Leistung, Stromstärke und Spannung.

## Installation und erster Lauf

1. Das Modul installieren: über den Module Store („SMA Home Manager“) oder in der Modulverwaltung mit
   `https://github.com/bumaas/SMAHomeManager`.
2. Eine Instanz hinzufügen, im Schnellfilter „SMA“ eingeben und **SMA Home Manager Device** wählen.
   Symcon fragt dabei nach dem Multicast Socket, über den die Daten kommen. Für das erste Gerät einen neuen
   anlegen lassen, Port und Multicast-Adresse trägt das Modul selbst ein.
3. Nach ein bis zwei Sekunden stehen die ersten Werte unter der Instanz. Die Variable **Seriennummer** zeigt,
   von welchem Gerät sie stammen.

Bleiben alle Werte auf 0, kommen die Daten nicht bei Symcon an. Was dann zu tun ist, steht unter
[Wenn keine Werte ankommen](#wenn-keine-werte-ankommen).

## Einstellungen

| Einstellung | Was sie bewirkt |
|---|---|
| Seriennummer | Leer lassen, solange nur ein SMA-Gerät im Netz sendet. Dann verarbeitet die Instanz die Daten jedes Geräts. Senden zwei Geräte, etwa ein Home Manager und ein zusätzliches Energy Meter, springen die Werte sonst zwischen beiden hin und her. Tragen Sie dann die Seriennummer ein und legen Sie für das zweite Gerät eine eigene Instanz an. |
| Anzeige detaillierterer Messkanäle (Scheinleistung, Blindleistung) | Legt zusätzlich Blind- und Scheinleistung mit ihren Zählerständen und den Leistungsfaktor an. |
| Anzeige einzelner Phasen | Legt die Werte zusätzlich je Phase L1, L2 und L3 an, dazu Stromstärke und Spannung je Phase. |
| Verlängertes Aktualisierungsintervall (unter Expertenoptionen) | Das Gerät sendet jede Sekunde. Mit einem Wert über 0 übernimmt die Instanz höchstens alle so viele Sekunden einen Datensatz und verwirft die dazwischen. Das entlastet Archiv und Ereignisse. 0 übernimmt jeden Datensatz. |
| Erweiterte Debug Informationen (unter Expertenoptionen) | Schreibt jedes empfangene Paket ungefiltert ins Debug-Fenster der Instanz. Nur zur Fehlersuche einschalten. |

Die Seriennummer steht auf dem Typenschild des Geräts. Einfacher geht es über die Variable **Seriennummer**
einer Instanz mit leerem Feld: Sie zeigt die Nummer des Geräts, dessen Daten zuletzt kamen.

## Die Werte

Immer vorhanden:

| Variable | Einheit | Bedeutung |
|---|---|---|
| Netzbezug (Wirkleistung(+) gesamt) | W, ab 1000 W in kW | Leistung, die gerade aus dem Netz bezogen wird |
| Netzeinspeisung (Wirkleistung(-) gesamt) | W, ab 1000 W in kW | Leistung, die gerade ins Netz eingespeist wird |
| Netzbezug Zähler (Zähler Wirkleistung(+) gesamt) | kWh | aus dem Netz bezogene Energie, Zählerstand des Geräts |
| Netzeinspeisung Zähler (Zähler Wirkleistung(-) gesamt) | kWh | ins Netz eingespeiste Energie, Zählerstand des Geräts |
| Netzfrequenz | Hz | aktuelle Frequenz des Stromnetzes |
| Software Version | | Firmware des SMA-Geräts |
| Seriennummer | | Gerät, von dem die letzten Daten kamen |

Bezug und Einspeisung sind zwei getrennte Variablen mit positiven Werten. Den Saldo bilden Sie als Bezug
minus Einspeisung.

Mit **Anzeige detaillierterer Messkanäle** kommen dazu: Blindleistung + und - (var), Zähler Blindleistung
+ und - (kvarh), Scheinleistung + und - (VA), Zähler Scheinleistung + und - (kVAh) und der Leistungsfaktor
(0 bis 1). Für den Alltag mit einer PV-Anlage braucht man sie nicht.

Mit **Anzeige einzelner Phasen** gibt es die Wirkleistung und die Zählerstände zusätzlich je Phase, dazu
Stromstärke (A) und Spannung (V). Die Namen beginnen mit der Phase, etwa „L1 Wirkleistung +“ oder
„L2 Spannung“. Sind beide Schalter an, gibt es auch die Detailwerte je Phase.

Die Variablen dürfen Sie umbenennen, das Modul überschreibt den Namen nicht. Deshalb können Instanzen aus
älteren Versionen auch anders heißen als hier beschrieben. Für Skripte zählt der Ident (siehe unten).

## Werte weiterverwenden

Loggen Sie die Zählerstände im Archiv mit dem Aggregationstyp „Zähler“, dann zeigt Symcon Tages-, Wochen-,
Monats- und Jahreswerte. Leistungen loggen Sie mit „Standard“. Weil jede Sekunde ein neuer Wert kommt, lohnt
sich dafür das verlängerte Aktualisierungsintervall.

In Skripten erreichen Sie die Variablen über ihre festen Idents, ohne Objekt-IDs einzutragen. So holen Sie
den aktuellen Saldo:

```php
$instanz = 12345; // ID der SMA-Home-Manager-Instanz
$bezug   = GetValue(IPS_GetObjectIDByIdent('SUM_Real_Power_pos', $instanz));
$einsp   = GetValue(IPS_GetObjectIDByIdent('SUM_Real_Power_neg', $instanz));
$saldo   = $bezug - $einsp; // positiv: Bezug, negativ: Überschuss
```

| Ident | Variable |
|---|---|
| `SUM_Real_Power_pos`, `SUM_Real_Power_neg` | Netzbezug, Netzeinspeisung (W) |
| `SUM_Counter_Real_Power_pos`, `SUM_Counter_Real_Power_neg` | Zählerstände Bezug, Einspeisung (kWh) |
| `SUM_Network_Frequency` | Netzfrequenz |
| `L1_Real_Power_pos` … `L3_Real_Power_neg` | Wirkleistung je Phase |
| `L1_Power` … `L3_Power` | Stromstärke je Phase |
| `L1_Voltage` … `L3_Voltage` | Spannung je Phase |
| `SW_VERSION`, `SERIAL_NUMBER` | Software Version, Seriennummer |

Eigene Skriptfunktionen hat das Modul nicht.

## Wenn keine Werte ankommen

Das SMA-Gerät verschickt seine Daten per Multicast ins Heimnetz. Kommt davon nichts an, prüfen Sie zuerst
das Netz.

- Symcon und das SMA-Gerät müssen im selben Netz liegen. Getrennte VLANs, Gastnetze und manche
  WLAN-Repeater lassen Multicast nicht durch. Switche mit IGMP-Snooping können es ebenfalls verschlucken.
- Läuft Symcon in Docker, kommt Multicast nur mit `--network host` an.
- Hat der Symcon-Rechner mehrere Netzwerkkarten, im Multicast Socket unter **Empf.-Host** die Adresse der
  Karte wählen, die im Netz des SMA-Geräts liegt.

![Multicast Socket](imgs/MulticastSocket.png)

Ob Pakete ankommen, zeigt **Erweiterte Debug Informationen**. Erscheinen im Debug-Fenster der Instanz keine
Einträge „RAW_IN“, erreicht nichts den Rechner. Erscheinen sie, aber die Werte bleiben stehen, passt die
eingetragene Seriennummer nicht: Feld leeren, die Variable **Seriennummer** ablesen und die Nummer wieder
eintragen.

## Grenzen

- Das Modul liest nur, was das Energy Meter am Netzanschluss misst. PV-Ertrag, Batterie und
  Wechselrichterdaten liefert es nicht, und es steuert weder den Home Manager noch angeschlossene Geräte.
- Eine Instanz bildet ein Gerät ab. Für ein zweites Gerät legen Sie eine zweite Instanz an und verbinden sie
  mit demselben Multicast Socket.
- Mit verlängertem Aktualisierungsintervall ist jeder Leistungswert eine Momentaufnahme. Was zwischen zwei
  übernommenen Werten passiert, etwa eine kurze Spitze, fehlt. Die Zählerstände bleiben genau.
- Schalten Sie Detailkanäle oder Einzelphasen wieder ab, bleiben die schon angelegten Variablen stehen und
  werden nicht mehr aktualisiert. Löschen Sie sie dann von Hand.
- Die Namen der Variablen entstehen beim Anlegen in der Sprache der Anlage. Ein späterer Sprachwechsel oder
  ein Modul-Update benennt vorhandene Variablen nicht um.

## Begriffe

| Begriff | Bedeutung |
|---|---|
| Wirkleistung | Die Leistung, die tatsächlich Arbeit verrichtet und abgerechnet wird. Für Bezug und Einspeisung ist sie der maßgebliche Wert. |
| Blindleistung | Leistung, die zwischen Netz und Geräten hin- und herpendelt, etwa bei Motoren. Sie wird im Haushalt nicht abgerechnet. |
| Scheinleistung | Wirk- und Blindleistung zusammen, also das, was die Leitung tatsächlich trägt. |
| Leistungsfaktor | Anteil der Wirkleistung an der Scheinleistung, zwischen 0 und 1. Nahe 1 heißt: kaum Blindleistung. |
| Phase L1, L2, L3 | Die drei Außenleiter eines Drehstromanschlusses. |
| Multicast | Eine Netzwerknachricht an alle Interessierten im Netz. So verschickt das SMA-Gerät seine Messwerte. |

---

## Anhang für Neugierige

### Voraussetzungen

Symcon 8.2 oder neuer und ein SMA Energy Meter oder Sunny Home Manager 2.0 im selben Netz.

### Protokoll

Das Gerät sendet jede Sekunde ein UDP-Paket an die Multicast-Adresse 239.12.255.254, Port 9522.
Das Modul wertet nur Pakete mit der SMA-Net-Protokollkennung 0x6069 aus und liest daraus die Messwerte im
Tag-Length-Value-Format. Welche Kanäle es gibt, beschreibt SMA im
[Zählerprotokoll des Energy Meters](https://cdn.sma.de/fileadmin/content/www.developer.sma.de/docs/EMETER-Protokoll-TI-en-10.pdf).
Port und Multicast-Adresse des Sockets setzt das Modul selbst, sie lassen sich am Socket nicht ändern.

### Reihenfolge der Filter

Erst wird die Seriennummer geprüft, dann die Protokollkennung, erst danach das
verlängerte Aktualisierungsintervall. Pakete eines fremden Geräts verbrauchen das Intervall also nicht.

### Debug

Mit **Erweiterte Debug Informationen** steht jedes empfangene Paket als Hex-Zeichenkette unter
„RAW_IN“ im Debug-Fenster, vor jedem Filter. Bei Rückfragen im Forum hilft ein Mitschnitt von etwa
zehn Sekunden.

### Tests

Die Prüfungen unter `tests/` laufen bei jedem Commit in der CI. Sie spielen echte Debug-Mitschnitte
von Anwendern in die Instanz ein.
