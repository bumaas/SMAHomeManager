<?php

declare(strict_types=1);

/*
 * Gemeinsamer Testrahmen: bindet SMAHomeManagerDevice an den offiziellen Kernel-Stub
 * (symcon/SymconStubs, Submodul tests/stubs, gepinnt auf be1e942).
 * Von testsuite.php anlegen erzeugt - Netz-Naht und modulspezifische Helfer sind ein
 * TODO-Grundgerüst, kein fertiger Testrahmen. Siehe stub-und-vorlagen.md.
 *
 * Einbinden mit require_once __DIR__ . '/harness.php'; Instanzen über neueInstanz().
 */

require_once __DIR__ . '/stubs/autoload.php';

// PHP-Warnungen/-Notices sollen Tests abbrechen, nicht still durchlaufen.
set_error_handler(static function (int $nr, string $text, string $datei, int $zeile): bool {
    if (!(error_reporting() & $nr)) {
        return false;
    }
    if ($nr & (E_USER_ERROR | E_USER_WARNING | E_WARNING | E_NOTICE)) {
        throw new ErrorException($text, 0, $nr, $datei, $zeile);
    }
    return false;
});

require_once dirname(__DIR__) . '/SMAHomeManagerDevice/module.php';

final class SMAHomeManagerDeviceHarness extends SMAHomeManagerDevice
{
    public const MODULE_ID = '{AC047B7E-8502-D0F7-6391-86FBE46B3A3C}'; // SMAHomeManagerDevice/module.json

    // Netz-Naht: Das Modul sendet nichts, es empfängt nur. Tests rufen ReceiveData() direkt mit
    // dem Hex-Puffer auf, wie ihn der Multicast Socket liefert (RAW_IN im Debug).

    /** Seriennummer und Intervall setzen und übernehmen, wie ein Speichern im Formular. */
    public function konfigurieren(string $seriennummer, int $intervall): void
    {
        IPS_SetProperty($this->InstanceID, 'SerialNumber', $seriennummer);
        IPS_SetProperty($this->InstanceID, 'ExtendedUpdateInterval', $intervall);
        IPS_ApplyChanges($this->InstanceID);
    }

    /**
     * Lässt für die Drossel eine Sekunde vergehen: Der gemerkte Zeitpunkt der letzten
     * Verarbeitung (Buffer LastUpdate, Sekunden aus time()) rückt eine Sekunde zurück.
     */
    public function sekundeVergeht(): void
    {
        $letzte = $this->GetBuffer('LastUpdate');
        if ($letzte !== '') {
            $this->SetBuffer('LastUpdate', (string) ((int) $letzte - 1));
        }
    }

    /** @var list<array{0: string, 1: mixed}> jedes SetValue */
    public array $writes = [];
    /** @var list<int> jedes SetStatus */
    public array $status = [];
    /** @var array<string, int> letztes SetTimerInterval je Timer */
    public array $timer  = [];
    private int $logOffset = 0;

    protected function getTime(): int
    {
        return time();
    }

    protected function SetValue(string $Ident, mixed $Value): bool
    {
        $ok = parent::SetValue($Ident, $Value);
        $this->writes[] = [$Ident, $Value];
        return $ok;
    }

    protected function SetStatus(int $Status): bool
    {
        $this->status[] = $Status;
        return parent::SetStatus($Status);
    }

    protected function SetTimerInterval(string $Ident, int $Milliseconds): bool
    {
        $this->timer[$Ident] = $Milliseconds;
        return parent::SetTimerInterval($Ident, $Milliseconds);
    }

    /**
     * Sprache der simulierten Anlage. Der Stub übersetzt nicht ('en' gibt den Schlüssel zurück);
     * mit 'de' liest Translate() die deutschen Texte aus der echten locale.json des Moduls.
     * Vor neueInstanz() setzen, denn die Namen entstehen beim ersten ApplyChanges.
     */
    public static string $sprache = 'en';

    public function Translate(string $Text): string
    {
        if (self::$sprache !== 'de') {
            return parent::Translate($Text);
        }
        static $de = null;
        $de ??= json_decode(
            (string) file_get_contents(dirname(__DIR__) . '/SMAHomeManagerDevice/locale.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        )['translations']['de'];
        return $de[$Text] ?? $Text;
    }

    /** Alle Variablennamen der Instanz (Ident -> Name). */
    public function namen(): array
    {
        $namen = [];
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $vid) {
            $obj = IPS_GetObject($vid);
            if ($obj['ObjectType'] === 2 /* Variable */) {
                $namen[$obj['ObjectIdent']] = $obj['ObjectName'];
            }
        }
        return $namen;
    }

    /** InstanceID ist im Stub protected - für Tests von außen lesbar machen. */
    public function instanzId(): int
    {
        return $this->InstanceID;
    }

    /** Alle Variablenwerte der Instanz (Ident -> Wert), typgetreu aus dem Kernel-Stub. */
    public function werte(): array
    {
        $werte = [];
        foreach (IPS_GetChildrenIDs($this->InstanceID) as $vid) {
            $obj = IPS_GetObject($vid);
            if ($obj['ObjectType'] === 2 /* Variable */) {
                $werte[$obj['ObjectIdent']] = GetValue($vid);
            }
        }
        return $werte;
    }

    public function logsZuruecksetzen(): void
    {
        $this->logOffset = count(IPS\LogServer::getLogMessages((string) $this->InstanceID));
    }

    /** @return list<array{Message: string, Type: int}> */
    public function logsSeitMarke(): array
    {
        return array_values(array_slice(IPS\LogServer::getLogMessages((string) $this->InstanceID), $this->logOffset));
    }
}

/** Legt eine Instanz im Kernel-Stub an (Create + ApplyChanges laufen in createInstance). */
function neueInstanz(): SMAHomeManagerDeviceHarness
{
    $id = IPS\ObjectManager::registerObject(1 /* Instance */);
    IPS\InstanceManager::createInstance($id, [
        'ModuleID'   => SMAHomeManagerDeviceHarness::MODULE_ID,
        'ModuleName' => 'SMAHomeManagerDevice',
        'ModuleType' => 3,
        'Class'      => SMAHomeManagerDeviceHarness::class,
    ]);
    return IPS\InstanceManager::getInstanceInterface($id);
}

$pruefungen = 0;
$fehler     = [];
function pruefe(bool $ok, string $text): void
{
    global $pruefungen, $fehler;
    $pruefungen++;
    if (!$ok) {
        $fehler[] = $text;
    }
    echo ($ok ? '  ok   ' : '  FEHL ') . $text . "\n";
}

/** Schlusszeile und Exit-Code - Format ist Pflicht (K2), rotgruen.php parst genau das. */
function ergebnis(): never
{
    global $pruefungen, $fehler;
    echo "\n$pruefungen Prüfungen, " . count($fehler) . " Fehler\n";
    exit($fehler === [] ? 0 : 1);
}

IPS\Kernel::reset(); // einmal je Testlauf; weitere Instanzen entstehen im selben Kernel
