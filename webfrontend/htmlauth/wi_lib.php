<?php
/**
 * Wolf ISM8 - gemeinsame Hilfsfunktionen fuer Oberflaeche und Testseite
 *
 * Die Konfigurationsdatei config/wolf_ism8i.conf bleibt unveraendert im
 * Format "schluessel wert" (durch Leerzeichen getrennt, eine Zeile je
 * Eintrag), damit bin/wolf_ism8i.pl, daemon/daemon und postupgrade.sh ohne
 * Anpassung weiterlesen koennen.
 *
 * WICHTIG zum Dateiformat: wolf_ism8i.pl ueberspringt in loadConfig() seit
 * 2.5.2 nur noch Zeilen, die MIT einem "#" beginnen. Dieser Dateikopf und
 * wi_config_read() haben bis 3.0.7 noch die alte Regel beschrieben bzw.
 * angewandt - zwei Leser derselben Datei mit verschiedenen Regeln.
 * Ein Kommentar hinter einem Wert bleibt trotzdem unzulaessig: die Zeile
 * haette dann drei Felder, und der Dienst verwirft sie.
 * Ausserdem wird jede Zeile vor dem Auswerten kleingeschrieben; Werte muessen
 * daher kleinschreibungsfest sein.
 *
 * Eigenes Praefix "wi_", weil LBWeb::lbheader() SDK-Globale setzt und sonst
 * Namen kollidieren.
 *
 * Kompatibel mit PHP 7.4 und PHP 8.x (LoxBerry 3.x/4.x).
 */

/* Gemeinsame Sprachausgabe (Abschrift von Werkzeuge/gemeinsam/sprachausgabe.php, Nr. 36 b,
 * seit 3.1.8; seit 3.1.13 Stamm 1.2.1 mit weiteren Ausgabezielen, wi_mit_zielen(), Welle Mehrfach-Ziele).
 * Liegt neben dieser Datei; sie schuetzt sich selbst gegen doppeltes Laden. */
require_once __DIR__ . '/sprachausgabe.php';
require_once __DIR__ . '/meldung.php';     // Statusmeldungen an SignalBot (seit 3.1.27)
/* 3.1.22: die Abschrift des gemeinsamen Sicherungsmoduls (Stammfassung Werkzeuge/gemeinsam/sicherung.php, byte-gleich,
 * Werkzeuge/sicherung_einbauen.py) liegt neben dieser Datei. "Einstellungen sichern" und "Einstellungen zurueckspielen"
 * laufen darueber, in allen Linien gleich (Auftrag des Hausherrn 12.11.2026); diese Linie uebergibt nur ihre
 * Beschreibung (wi_sicherung_beschreibung()). Antwortet als Einstieg mit 403. */
require_once __DIR__ . '/sicherung.php';
require_once __DIR__ . '/schaubild.php';
require_once __DIR__ . '/haus_bereiche.php';     // gemeinsame Bereiche unter haus/ (seit 3.1.27, Regeln/07)
require_once __DIR__ . '/gesund.php';

if (!function_exists('wi_e')) {
    /**
     * Maskieren fuer die Ausgabe.
     *
     * ENT_SUBSTITUTE ist Pflicht: OHNE ihn gibt htmlspecialchars() bei
     * ungueltigem UTF-8 eine LEERE Zeichenkette zurueck, still und ohne
     * Meldung. Gemessen am 04.09.2026 unter PHP 7.4.33: von 228 Suchschluesseln
     * der Datenpunkttabelle waren 133 leer - alle, deren Geraete- oder
     * Datenpunktname einen Umlaut traegt. Ursache war ein strtolower() davor;
     * das arbeitet byteweise und ist bis PHP 8.1 vom Locale abhaengig. Der
     * Aufrufer ist berichtigt (index.php), aber die Funktion selbst darf aus
     * kaputtem Text kein Nichts machen: ein Ersatzzeichen ist sichtbar, eine
     * leere Zeichenkette nicht.
     */
    function wi_e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

/**
 * Kleinschreibung, die UTF-8 heil laesst.
 *
 * strtolower() arbeitet byteweise und ist bis PHP 8.1 vom Locale abhaengig.
 * Gemessen am 04.09.2026 unter PHP 7.4.33 mit LC_CTYPE=German_Germany.1252:
 * aus "Heizgerät" wurde eine ungueltige UTF-8-Folge, und htmlspecialchars()
 * machte daraus eine leere Zeichenkette - 133 von 228 Suchschluesseln der
 * Datenpunkttabelle waren leer, die betroffenen Datenpunkte ueber das
 * Suchfeld nicht mehr auffindbar. Unter 8.4 (LC_CTYPE=C) trat es nicht auf.
 * mbstring ist auf einem LoxBerry nicht garantiert geladen, deshalb die
 * Wache; ohne sie bleibt der Text unveraendert - das ist schlechter zu
 * durchsuchen, aber nie kaputt.
 */
function wi_klein($s)
{
    $s = (string) $s;
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($s, 'UTF-8');
    }
    // Nur ASCII kleinschreiben; Bytes ab 0x80 bleiben unberuehrt.
    return preg_replace_callback('/[A-Z]+/', function ($m) {
        return strtolower($m[0]);
    }, $s);
}

/** Basisverzeichnisse ermitteln - funktioniert installiert wie im Archiv. */
/* ==================================================================
 * Sprache
 *
 * Bis 2.5.0 gab es keine: die Oberflaeche schrieb ihre Texte unmittelbar
 * auf Deutsch ins HTML, und templates/lang/ war ein LEERER Ordner - das
 * Geruest fuer Sprachdateien stand da, gefuellt hat es niemand.
 *
 * Seit 2.5.1 geht jeder sichtbare Text durch wi_t(). Englisch ist die
 * Rueckfallebene: fehlt ein Schluessel in der gewaehlten Sprache, wird der
 * englische genommen; fehlt auch der, kommt der Schluesselname selbst
 * heraus - Absicht, denn eine leere Seite verschweigt den Fehler, ein
 * sichtbares "EINST.L_PORT" nicht.
 * ================================================================== */


/* Den LoxBerry-Wurzelordner ohne festen Systempfad bestimmen.
 *
 * Vom eigenen Ablageort aufwaerts, bis ein Verzeichnis gefunden ist, das
 * config/plugins, data/plugins UND config/system/general.json enthaelt
 * (Regeln/06: eine Suche ohne general.json trifft auf einem Arbeitsrechner
 * das Laufwerk selbst). Bis 3.1.4 genuegten config/plugins und webfrontend -
 * in einem fremden Baum ohne general.json wurde der zur Wurzel (Fall P4,
 * Pruefung-WOLF-ISM-NG-3.1.4). Nichts gefunden: Leerstring, den der
 * Aufrufer abfangen muss; einen Rueckfall danach gibt es nicht.
 *
 * Der Name traegt kein Plugin-Kuerzel und ist deshalb abgesichert: zwei
 * Bibliotheken landen nie im selben Prozess, aber die Pruefung kostet nichts.
 */
if (!function_exists('lb_wurzel_ermitteln')) {
    function lb_wurzel_ermitteln()
    {
        $d = __DIR__;
        for ($i = 0; $i < 8; $i++) {
            if (is_dir($d . '/config/plugins') && is_dir($d . '/data/plugins')
                && is_file($d . '/config/system/general.json')) {
                return $d;
            }
            $eltern = dirname($d);
            if ($eltern === $d) { break; }
            $d = $eltern;
        }
        return '';
    }
}

function wi_sprache()
{
    $sprache = 'de';
    if (class_exists('LBSystem', false) && method_exists('LBSystem', 'lblanguage')) {
        $sprache = LBSystem::lblanguage();
    } elseif (getenv('LBLANG')) {
        $sprache = getenv('LBLANG');
    }
    $sprache = strtolower(substr((string) $sprache, 0, 2));
    return in_array($sprache, array('de', 'en'), true) ? $sprache : 'en';
}

/** Text zu einem Schluessel 'ABSCHNITT.SCHLUESSEL'. */
function wi_t($schluessel)
{
    static $texte = null;
    if ($texte === null) {
        $p = wi_paths();
        /* Ohne Wurzel NICHT '' . '/templates/...' - das waere ein Pfad ab
         * der Laufwerkswurzel (Muster 2 der Nachlese, Fall P5). */
        $pfad = $p['home'] !== '' ? $p['home'] . '/templates/plugins/' . $p['plugin'] . '/lang' : '';
        if ($pfad === '' || !is_dir($pfad)) {
            $pfad = dirname(dirname(dirname(__FILE__))) . '/templates/lang';
        }
        $texte = @parse_ini_file($pfad . '/language_' . wi_sprache() . '.ini', true, INI_SCANNER_RAW);
        if (!is_array($texte)) {
            $texte = array();
        }
        $rueck = @parse_ini_file($pfad . '/language_en.ini', true, INI_SCANNER_RAW);
        if (is_array($rueck)) {
            $texte = array_replace_recursive($rueck, $texte);
        }
        foreach ($texte as $ab => $paare) {
            if (!is_array($paare)) {
                continue;
            }
            foreach ($paare as $s => $w) {
                $texte[$ab][$s] = trim((string) $w, '"');
            }
        }
    }
    $teile = array_pad(explode('.', $schluessel, 2), 2, '');
    return isset($texte[$teile[0]][$teile[1]]) ? $texte[$teile[0]][$teile[1]] : $schluessel;
}

function wi_paths()
{
    static $p = null;
    if ($p !== null) {
        return $p;
    }
    /* Ein gesetztes LBHOMEDIR gilt mit config/plugins und data/plugins
     * darunter; sonst wird gesucht (mit general.json) - danach nichts mehr. */
    $home = rtrim((string) getenv('LBHOMEDIR'), '/');
    if ($home === '' || !is_dir($home . '/config/plugins') || !is_dir($home . '/data/plugins')) {
        $home = lb_wurzel_ermitteln();
    }
    /* LBPPLUGINDIR ist die Auskunft von LoxBerry selbst und hat Vorrang.
     *
     * Die frueheren Rueckfaelle trafen beide daneben: Installiert liegt diese
     * Datei unter webfrontend/htmlauth/plugins/<ordner>/, also ergab
     * basename(dirname(dirname(__DIR__))) den Wert "htmlauth" und
     * basename(dirname(__DIR__)) den Wert "plugins" - nie einen Plugin-Ordner.
     * Uebrig blieb immer der feste Name; eine Zweitinstallation (wolf_ng_01)
     * haette damit die Konfiguration der ersten benutzt.
     *
     * Jetzt wird der Ordner aus dem eigenen Ablageort genommen; der feste
     * Name greift nur, wo der ermittelte nachweislich keiner sein kann. */
    $dir = getenv('LBPPLUGINDIR');
    if (!$dir) {
        $dir = basename(__DIR__);
    }
    $dir = basename(rtrim((string) $dir, '/'));
    if ($dir === '' || $dir === '.' || $dir === '/' || $dir === 'htmlauth' || $dir === 'plugins') {
        $dir = 'wolf_ng';
    }
    /* Archivmodus (Muster 3 der Nachlese, Bauart tb_paths() Spotpreis-Tibber
     * 0.9.19): die Anlage gilt nur, wenn diese Datei dort installiert liegt
     * (<Wurzel>/webfrontend/htmlauth/plugins/<ordner>, physisch verglichen)
     * oder der Aufrufer Wurzel UND Ordner ausdruecklich nennt (LBHOMEDIR und
     * LBPPLUGINDIR). Bis 3.1.4 nahm ein ausgepacktes Archiv unter einer
     * echten Wurzel - am Geraet steht LBHOMEDIR in /etc/environment - deren
     * Konfiguration, Dienst und Broker (Fall P1). */
    $archiv = '';
    if ($home !== '') {
        $soll = @realpath($home . '/webfrontend/htmlauth/plugins/' . basename(__DIR__));
        $ist = @realpath(__DIR__);
        $installiert = ($soll !== false && $ist !== false && $soll === $ist);
        $lbp = basename(rtrim((string) getenv('LBPPLUGINDIR'), '/'));
        $ausdruecklich = ($lbp !== '' && $lbp === $dir
                          && $home === rtrim((string) getenv('LBHOMEDIR'), '/'));
        if (!$installiert && !$ausdruecklich) {
            $archiv = $home;
            $home = '';
        }
    }
    if ($home !== '') {
        $p = array(
            'home'   => $home,
            'plugin' => $dir,
            'config' => $home . '/config/plugins/' . $dir . '/wolf_ism8i.conf',
            'bindir' => $home . '/bin/plugins/' . $dir,
            'logdir' => $home . '/log/plugins/' . $dir,
            'archiv' => '',
        );
    } else {
        $base = dirname(dirname(__DIR__));
        $p = array(
            'home'   => '',
            'plugin' => $dir,
            'config' => $base . '/config/wolf_ism8i.conf',
            'bindir' => $base . '/bin',
            'logdir' => sys_get_temp_dir(),
            // Die gefundene Wurzel, wenn diese Datei nicht darin liegt.
            'archiv' => $archiv,
        );
    }
    return $p;
}

/**
 * Die Marke "eine Aktualisierung dieses Plugins laeuft".
 *
 * preupgrade.sh legt sie als Erstes an, postupgrade.sh entfernt sie NACH dem
 * Dienststart. Sie liegt NEBEN dem Datenordner
 * (data/plugins/<ordner>.upgrade_laeuft) - im Ordner selbst loeschte
 * purge_installation sie mit.
 *
 * Leere Rueckgabe heisst: der LoxBerry-Ordner ist von hier aus nicht
 * bekannt, dann gibt es auch keine Marke zu lesen.
 */
function wi_upgrade_marke()
{
    $p = wi_paths();
    if ($p['home'] === '') {
        return '';
    }
    return $p['home'] . '/data/plugins/' . $p['plugin'] . '.upgrade_laeuft';
}

/**
 * Gilt sie gerade?
 *
 * Nur wenn sie lesbar ist, eine Unixzeit enthaelt und hoechstens eine Stunde
 * alt ist. Aelter oder unlesbar hat eine abgebrochene Installation sie liegen
 * lassen - dann darf sie die Seite nicht fuer immer sperren. Ein paar Minuten
 * "Zukunft" sind eine nachgestellte Uhr, keine Luege.
 */
function wi_upgrade_laeuft()
{
    $f = wi_upgrade_marke();
    if ($f === '' || !@is_file($f)) {
        return false;
    }
    $roh = trim((string) @file_get_contents($f));
    if (!preg_match('/^[0-9]{1,12}$/', $roh)) {
        return false;
    }
    $alter = time() - (int) $roh;
    return $alter > -300 && $alter < 3600;
}

/**
 * Merkmal gegen fremde Absender.
 *
 * Bis 3.0.7 trug keines der zwoelf Formulare eines. Ein POST von einer
 * fremden Seite mit save=1 und sonst nichts erreichte den Speicher-Handler,
 * setzte enable auf 0, schaltete MQTT und Direktausgabe ab und rief
 * anschliessend wolf_server stop. htmlauth/ schuetzt gegen den
 * unangemeldeten Aufruf, nicht gegen diesen Fall - die Anmeldung des
 * Bedieners geht automatisch mit.
 *
 * Das Merkmal steht in einer eigenen Datei neben der Konfiguration, nicht
 * IN ihr: das Format "schluessel wert" liest auch der Dienst, und der
 * schreibt jede Zeile klein.
 */
function wi_formkey()
{
    static $k = null;
    if ($k !== null) {
        return $k;
    }
    $datei = dirname(wi_paths()['config']) . '/wi_formkey';
    if (is_file($datei)) {
        $k = trim((string) @file_get_contents($datei));
        if (preg_match('/^[0-9a-f]{32}$/', $k)) {
            return $k;
        }
    }
    // Rechte VOR dem Inhalt, sonst steht das Merkmal kurzzeitig offen da.
    $k = bin2hex(function_exists('random_bytes')
        ? random_bytes(16)
        : pack('H*', md5(uniqid('wi', true) . getmypid())));
    // is_dir() vor mkdir(): sonst warnt es, sobald der Ordner schon da
    // ist - und das @ haelt einen eigenen Fehler-Aufnehmer nicht auf.
    $ordner = dirname($datei);
    if (!is_dir($ordner)) {
        @mkdir($ordner, 0775, true);
    }
    /* Rechte VOR dem Inhalt - jetzt auch im Code, nicht nur im Kommentar
     * darueber. Bis 3.0.10 schrieb file_put_contents() zuerst und chmod()
     * danach; zwischen den beiden Aufrufen lag das Merkmal mit der Vorgabe
     * der umask da. Die Nebendatei traegt die PID im Namen, damit Cron,
     * Dienst und Oberflaeche einander nicht dazwischenschreiben. */
    $tmp = $datei . '.tmp.' . getmypid();
    $fh = @fopen($tmp, 'c');
    if ($fh) {
        @chmod($tmp, 0600);
        if (@ftruncate($fh, 0) && @fwrite($fh, $k) === strlen($k)) {
            @fclose($fh);
            @rename($tmp, $datei);
        } else {
            @fclose($fh);
            @unlink($tmp);
        }
    }
    return $k;
}

/** Verstecktes Feld, das in JEDES Formular gehoert. */
function wi_fmt()
{
    return '<input data-role="none" type="hidden" name="fmt" value="'
         . wi_e(wi_formkey()) . '">';
}

/** Voreinstellungen. MQTT ein, TCP/UDP-Direktausgabe aus (Hausstandard).
 *
 * Diese Liste MUSS mit %hash in bin/wolf_ism8i.pl uebereinstimmen. Bis
 * 3.0.7 wichen zwei Werte ab: output stand hier auf 'none' und dort auf
 * 'fhem', mqtt hier auf '1' und dort auf '0'. Fehlte einer der Schluessel
 * in der Datei, zeigte die Oberflaeche einen Betriebszustand an, den es
 * nicht gab. Beide Listen sind seit 3.0.8 gleich. */
function wi_defaults()
{
    return array(
        'enable'         => '0',
        'ism8i_port'     => '12004',
        'input_port'     => '12005',
        'fw_version'     => '1.8',
        'multicast_ip'   => '239.7.7.77',
        'multicast_port' => '35353',
        'dp_log'         => '0',
        'output'         => 'none',
        'mqtt'           => '1',
        'pull_on_write'  => '0',
        'online_timeout' => '-1',
        /* Bis 3.0.8 fehlten die folgenden drei hier - und wi_config_write()
         * schreibt NUR, was in dieser Liste steht. Wirkung, am 25.08.2026
         * an einem nachgebauten LoxBerry gemessen: ein Speichervorgang
         * loeschte sie aus der Konfiguration, der Dienst fiel auf seine
         * eigenen Vorgaben zurueck, und mit dem Praefix wanderten SAEMTLICHE
         * MQTT-Themen. Die Oberflaeche bot die Felder an, das Speichern
         * verwarf sie - lautlos.
         *
         * Die Werte sind die des Dienstes (bin/wolf_ism8i.pl, %hash), damit
         * beide Seiten dasselbe meinen. */
        'praefix'        => 'wolf_ng',
        'herzschlag'     => '60',
        'abgleich_takt'  => '0',
        /* Welche Stoercodetabelle gilt. Leer heisst KEINE - siehe
         * wi_stoercode_tabellen(). Eine falsche Tabelle waere schlimmer
         * als gar keine, deshalb wird nicht geraten. */
        'stoercodes'     => '',

        /* --- SG-Ready und Paragraph 14a EnWG (V24, neu in 3.1.0) --------
         *
         * ALLE ab Werk aus. Zwei Schalter, nicht einer: sg_ein schaltet die
         * Rechnung ein, sg_senden das Schreiben an die Heizung. Wer eine
         * Heizung von aussen stellt, soll das zweimal entschieden haben. */
        'sg_ein'           => '0',
        'sg_senden'        => '0',
        'sg_quelle'        => 'aus',
        'sg_awattar_ordner' => 'spotpreis',
        'sg_stunden'       => '4',
        'sg_block'         => '2',
        'sg_horizont'      => '24',
        'sg_kreis'         => 'direkt',
        'sg_ww_normal'     => '48',
        'sg_ww_laden'      => '55',
        'sg_korrektur'     => '2',
        /* C1 (Durchgang 02.10.2026, Entscheidung 31): Hoechstdauer einer
         * zusammenhaengenden Anhebung in Stunden. 6 h, weil der Werksplan
         * (4 Stunden in Bloecken zu 2) bis zu 4 h am Stueck legt und nicht
         * gekappt werden soll, und weil eine Anhebung, die laenger als einen
         * Viertel Tag laeuft, kein Preisfenster mehr ist. */
        'sg_laden_max'     => '6',
        'sg_14a'           => '0',
        'sg_14a_modus'     => 'spar',
        'sg_14a_alter'     => '900',

        /* --- Gruppe 5 / MQTT (3.1.12, Entwurf wo E2/E6, Hausherr 21.10.2026) --------------------
         *
         * Befehlsbruecke: annehmen (befehle_mqtt_ein) und an die Heizung schreiben
         * (befehle_mqtt_steuern, zweiter Haken) - beide ab Werk aus. mqtt_zustand_schreiben ist
         * der alte Weg (publish auf das Thema des Istwerts); ihn liest auch der Dienst. Bei einer
         * Neuinstallation aus, ein Update von 3.1.11 traegt 1 ein (postupgrade.sh), eine Sicherung
         * ohne den Schluessel ebenso (wi_sicherung_beschreibung(), 'vorbehandeln'). */
        'befehle_mqtt_ein'       => '0',
        'befehle_mqtt_steuern'   => '0',
        'mqtt_zustand_schreiben' => '0',
    );
}

/** Konfiguration lesen. Format: "schluessel wert" je Zeile, # = Kommentarzeile. */
function wi_config_read()
{
    $out = wi_defaults();
    $file = wi_paths()['config'];
    if (!is_file($file)) {
        return $out;
    }
    foreach (preg_split('/\R/', (string) @file_get_contents($file)) as $line) {
        $t = trim($line);
        // Nur Zeilen ueberspringen, die MIT einem Doppelkreuz beginnen -
        // genau wie loadConfig() in wolf_ism8i.pl seit 2.5.2. Vorher fiel
        // hier jede Zeile weg, in der irgendwo eines stand: der Dienst
        // benutzte sie, die Oberflaeche sah sie nicht und schrieb beim
        // naechsten Speichern den Vorgabewert darueber.
        if ($t !== '' && $t[0] === '#') {
            continue;
        }
        if ($t === '') {
            continue;
        }
        $f = preg_split('/\s+/', $t);
        // Eine Zeile mit nur einem Schluessel ist ein LEERER Wert, keine
        // kaputte Zeile - dieselbe Regel wie in wi_sicherung_aus_text(). Der
        // Werkszustand von 'stoercodes' sieht genau so aus.
        if (count($f) === 1) {
            $f[] = '';
        }
        if (count($f) !== 2) {
            continue;
        }
        $out[strtolower($f[0])] = $f[1];
    }
    return $out;
}

/** Wert lesen, mit Vorgabe. */
function wi_cfg($cfg, $key, $default = '')
{
    return isset($cfg[$key]) && $cfg[$key] !== '' ? $cfg[$key] : $default;
}

/**
 * Konfiguration schreiben. Erzeugt genau das Format, das wolf_ism8i.pl selbst
 * anlegt: Kommentarblock, dann je Zeile "schluessel wert".
 */
function wi_config_write($cfg)
{
    if (wi_config_heilbar()) {
        return false;
    }
    $file = wi_paths()['config'];
    $ordner = dirname($file);
    if (!is_dir($ordner)) {
        @mkdir($ordner, 0775, true);
    }

    $kopf = array(
        '######################################################################',
        '# Konfiguration des Wolf-ISM8-Servers.',
        '# Geschrieben von der Plugin-Oberflaeche. Je Zeile ein Eintrag,',
        '# Schluessel und Wert durch ein Leerzeichen getrennt.',
        '# Zeilen, die MIT einem Doppelkreuz beginnen, uebergeht der Server.',
        '# Seit 2.5.2 gilt das nur noch fuer den Zeilenanfang; vorher fiel',
        '# jede Zeile weg, in der irgendwo ein Doppelkreuz stand.',
        '######################################################################',
        '',
    );
    $txt = implode("\n", $kopf) . "\n";
    foreach (wi_defaults() as $k => $vorgabe) {
        $v = isset($cfg[$k]) && $cfg[$k] !== '' ? $cfg[$k] : $vorgabe;
        $txt .= $k . ' ' . $v . "\n";
    }
    /* Erst daneben schreiben, dann umbenennen.
     *
     * Ein einfaches file_put_contents kuerzt die Datei und fuellt sie neu.
     * In dieses Fenster kann der Serverprozess wolf_ism8i.pl fallen: er
     * liest dieselbe Datei beim Start und nach jeder Aenderung. Er bekaeme
     * eine halbe oder leere Konfiguration und faellt dann auf lauter
     * Vorgabewerte zurueck - andere Ports, andere Firmware-Fassung.
     * rename() ist im selben Dateisystem unteilbar. */
    $tmp = $file . '.tmp.' . getmypid();
    /* C11 (Durchgang 02.10.2026): auch ein GEKUERZTES Schreiben ist ein
     * Fehlschlag, und die Nebendatei wird dann entfernt. Bis 3.1.5 blieb
     * nach jedem gescheiterten Speichern wolf_ism8i.conf.tmp.<pid> im
     * Konfigordner liegen (Bericht code, Befund 12). */
    @touch($tmp);
    @chmod($tmp, 0600);   // 3.1.23 (Frage 50): Rechte vor dem Inhalt
    $geschrieben = @file_put_contents($tmp, $txt, LOCK_EX);
    if ($geschrieben !== strlen($txt)) {
        @unlink($tmp);
        return false;
    }
    /* 3.1.23 (Frage 50, Entscheidung des Hausherrn 18.11.2026): 0600 wie die Konfigurationen der uebrigen Plugins (am
     * Geraet gemessen: Apache laeuft als loxberry, 38 von 39 Plugin-Konfigurationen loxberry:loxberry 0600). Alle
     * Leser und Schreiber laufen als loxberry (bin/wolf_server steigt als root selbst ab, die Takte rufen PHP ueber
     * su loxberry); daemon/daemon liest als root. Die Datei traegt weder Zugangsdaten noch ein Token (wi_defaults()).
     * Dieselben Rechte tragen die Zweitschrift (wi_zweitschrift_ziehen(), preupgrade.sh) und jede Wiederherstellung
     * (postinstall.sh, postupgrade.sh); eine fehlende Datei legt loadConfig() in wolf_ism8i.pl mit 0600 an. Bis 3.1.22
     * durfte jeder Benutzer die Datei lesen. */
    @chmod($tmp, 0600);
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    /* 3.1.22 (Entscheidung des Hausherrn 18.11.2026, "Ja, beim Speichern"): jedes Speichern zieht die Zweitschrift
     * neben dem Konfigordner mit, mit denselben Rechten. Misslingt sie, bleibt das Speichern gelungen und das
     * Protokoll sagt es; das Zurueckspielen einer Sicherung meldet es zusaetzlich (Modul, 'zweitschrift'). */
    wi_zweitschrift_ziehen($file);
    return true;
}

/**
 * Fehlende Einstellungen EINMAL mit ihrer Vorgabe in wolf_ism8i.conf schreiben
 * (seit 3.1.20; Regeln/05, Bauform Docker NG 1.3.7; Entscheidung des
 * Hausherrn vom 11.11.2026).
 *
 * Bis 3.1.19 ergaenzte wi_config_read() fehlende Schluessel nur im Speicher;
 * in die Datei kamen sie erst beim naechsten Speichern im Formular. Eine vom
 * Dienst angelegte Datei (loadConfig() in bin/wolf_ism8i.pl) traegt 15 der
 * Schluessel aus wi_defaults(); die uebrigen fehlten dort bis dahin.
 * Aufgerufen von bin/wi_vervollstaendigen.php aus cron/cron.05min, nach der
 * Frage nach der Marke einer Aktualisierung und vor dem ersten Lesen der
 * Konfiguration.
 *
 *  - nur mit LoxBerry-Wurzel, nicht waehrend einer Aktualisierung (Marke);
 *  - nur an einer Datei mit dem Merkwort dieser Linie, einer Zeile
 *    "enable 0|1" (dieselbe Regel wie wi_hat_inhalt() in preupgrade.sh,
 *    postinstall.sh und postupgrade.sh); eine fehlende, leere oder fremde
 *    Datei wird nicht angefasst;
 *  - geschrieben werden die ZEILEN DER DATEI, unveraendert (Kommentare,
 *    Gross- und Kleinschreibung, leere Werte, fremde Schluessel), und dahinter
 *    je fehlendem Schluessel aus wi_defaults() eine Zeile "schluessel vorgabe" -
 *    kein Neubau ueber wi_config_write(), der fremde Zeilen verwerfen und leere
 *    Werte durch die Vorgabe ersetzen wuerde. Das sind genau die Schluessel, die
 *    das Speichern im Formular schreibt;
 *  - eine Lese-Regel fuer Bestandsdateien hat wi_config_read() nicht: ein
 *    fehlender Schluessel gilt dort als Vorgabe, also wird die Vorgabe
 *    eingetragen, und wi_config_read() liefert danach dasselbe wie vorher.
 *    Den Uebergang fuer mqtt_zustand_schreiben (1 bei einem Update von
 *    3.1.11) schreibt weiterhin postupgrade.sh, vor diesem Aufruf;
 *  - als vorhanden gilt ein Schluessel, sobald eine Zeile, die nicht mit einem
 *    Doppelkreuz beginnt, mit ihm anfaengt (ohne Ruecksicht auf Gross- und
 *    Kleinschreibung, wie wi_config_read() und loadConfig() lesen);
 *  - Zeilenende der Datei bleibt, Weg wie wi_config_write(): Nebendatei mit
 *    der Prozessnummer, Laengenvergleich, 0600 (bis 3.1.22 fuer alle lesbar), rename(); seit 3.1.22 zieht
 *    es die Zweitschrift mit (wi_zweitschrift_ziehen()), wie jedes Speichern;
 *  - geschrieben wird nur, wenn etwas fehlt; dann eine Protokollzeile im
 *    Protokoll des Dienstes mit den Namen, nie mit Werten.
 *
 * Rueckgabe: array('stand' => ohne_wurzel|upgrade|ohne_datei|ohne_merkwort|
 *                  vollstaendig|ergaenzt|fehler, 'schluessel' => array(...))
 */
function wi_config_vervollstaendigen()
{
    $p = wi_paths();
    if ($p['home'] === '') {
        return array('stand' => 'ohne_wurzel', 'schluessel' => array());
    }
    if (wi_upgrade_laeuft()) {
        return array('stand' => 'upgrade', 'schluessel' => array());
    }
    $file = $p['config'];
    clearstatcache(true, $file);
    if (!is_file($file) || !is_readable($file)) {
        return array('stand' => 'ohne_datei', 'schluessel' => array());
    }
    $txt = @file_get_contents($file);
    if (!wi_conf_hat_inhalt($txt) || wi_config_heilbar()) {
        return array('stand' => 'ohne_merkwort', 'schluessel' => array());
    }
    $da = array();
    foreach (preg_split('/\R/', $txt) as $zeile) {
        $t = trim($zeile);
        if ($t === '' || $t[0] === '#') {
            continue;
        }
        $f = preg_split('/\s+/', $t);
        $da[strtolower($f[0])] = true;
    }
    $fehlend = array();
    foreach (wi_defaults() as $k => $vorgabe) {
        if (!isset($da[$k])) {
            $fehlend[$k] = (string) $vorgabe;
        }
    }
    if (!$fehlend) {
        return array('stand' => 'vollstaendig', 'schluessel' => array());
    }
    $eol = (strpos($txt, "\r\n") !== false) ? "\r\n" : "\n";
    $neu = $txt;
    if ($neu !== '' && substr($neu, -1) !== "\n") {
        $neu .= $eol;
    }
    foreach ($fehlend as $k => $v) {
        $neu .= rtrim($k . ' ' . $v) . $eol;
    }
    $tmp = $file . '.tmp.' . getmypid();
    @touch($tmp);
    @chmod($tmp, 0600);   // 3.1.23 (Frage 50): Rechte vor dem Inhalt
    $geschrieben = @file_put_contents($tmp, $neu, LOCK_EX);
    if ($geschrieben !== strlen($neu)) {
        @unlink($tmp);
        return array('stand' => 'fehler', 'schluessel' => array_keys($fehlend));
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return array('stand' => 'fehler', 'schluessel' => array_keys($fehlend));
    }
    wi_zweitschrift_ziehen($file);     // 3.1.22: die Zweitschrift folgt jedem Schreiben der Konfiguration
    $log = wi_log_file('server');
    if ($log === '' && $p['logdir'] !== '' && (is_dir($p['logdir']) || @mkdir($p['logdir'], 0775, true))) {
        $log = $p['logdir'] . '/server.log';
    }
    if ($log !== '') {
        @file_put_contents($log, date('Y-m-d H:i:s') . ' <INFO> Konfiguration vervollstaendigt: '
            . count($fehlend) . ' fehlende Einstellung(en) mit der Vorgabe eingetragen ('
            . implode(', ', array_keys($fehlend)) . ').' . "\n", FILE_APPEND);
    }
    return array('stand' => 'ergaenzt', 'schluessel' => array_keys($fehlend));
}

/**
 * Die Spalte Out/In als lesbaren Text.
 *
 * In der CSV steht "Out/-", "-/In" oder "Out/In". Das ist die Schreibweise
 * des Herstellers und bleibt deshalb in der Tabelle stehen - daneben aber
 * ein Wort, das man ohne Handbuch versteht. Die Beanstandung, die
 * Schreibbarkeit sei nur farblich dargestellt, trifft nicht zu: sie stand
 * schon immer als Text da. Verstaendlich war der Text nur nicht.
 */
function wi_io_text($io)
{
    $io = (string) $io;
    $out = strpos($io, 'Out') !== false;
    $in  = strpos($io, 'In') !== false;
    if ($out && $in) { return wi_t('DP.IO_BEIDES'); }
    if ($in)         { return wi_t('DP.IO_SCHREIBEN'); }
    if ($out)        { return wi_t('DP.IO_LESEN'); }
    return wi_t('DP.IO_UNBEKANNT');
}

/**
 * Datenpunkte einer Firmware laden.
 * Spalten: ID; Geraet; Datenpunkt; KNX-Datenpunkttyp; Out/In; Einheit
 * Rueckgabe: Liste von Feldern, Zeilen mit abweichender Spaltenzahl entfallen.
 */
function wi_datenpunkte($fw)
{
    $datei = wi_paths()['bindir'] . '/wolf_datenpunkte_' . str_replace('.', '', (string) $fw) . '.csv';
    if (!is_file($datei)) {
        // im Archiv (nicht installiert) liegen die CSV neben dem Plugin
        $datei = dirname(dirname(__DIR__)) . '/bin/wolf_datenpunkte_' . str_replace('.', '', (string) $fw) . '.csv';
    }
    $out = array();
    if (!is_file($datei)) {
        return $out;
    }
    foreach (preg_split('/\R/', (string) @file_get_contents($datei)) as $line) {
        $line = rtrim($line);
        if ($line === '' || $line[0] === '#') {
            continue;
        }
        $f = explode(';', $line);
        if (count($f) !== 6) {
            continue;   // Schutz vor Luecken in der Tabelle
        }
        $id = (int) $f[0];
        if ($id <= 0) {
            continue;
        }
        $out[] = array(
            'id'     => $id,
            'geraet' => trim($f[1]),
            'name'   => trim($f[2]),
            'dpt'    => trim($f[3]),
            'io'     => trim($f[4]),
            'einheit' => trim($f[5]),
        );
    }
    return $out;
}

/** Geraeteliste einer Firmware, Reihenfolge wie in der CSV. */
function wi_geraete($dps)
{
    $out = array();
    foreach ($dps as $d) {
        if (!in_array($d['geraet'], $out, true)) {
            $out[] = $d['geraet'];
        }
    }
    return $out;
}

/**
 * Name in ein MQTT-taugliches Thema umformen.
 * Gleiche Ersetzung wie getMQTTFriendly() in wolf_ism8i.pl, damit die
 * erzeugten Loxone-Vorlagen zu den tatsaechlich gesendeten Themen passen.
 */
function wi_mqtt_friendly($s)
{
    $s = (string) $s;
    $s = preg_replace('/\(.*/u', '', $s);   // alles ab einer Klammer faellt weg
    $s = preg_replace('/\+.*/u', '', $s);   // alles ab einem Plus faellt weg
    $s = preg_replace('/\s+$/u', '', $s);
    $s = str_replace('/', '_', $s);
    $s = str_replace(':', '', $s);
    $s = str_replace(' ', '/', $s);
    return $s;
}

/**
 * Das EINGESTELLTE Themen-Praefix, einmal gelesen.
 *
 * Bis 3.0.10 stand in wi_topic() das Wort 'wolf_ng' fest verdrahtet, waehrend
 * der Kommentar ueber wi_topic_pre() das Gegenteil zusicherte. Gemessen am
 * 04.09.2026 mit praefix=heizung: von 223 Titeln der MQTT-Eingangsvorlage
 * trugen 220 das falsche Praefix, und alle 71 Befehle der Ausgangsvorlage
 * schrieben auf ein Thema, das der Dienst gar nicht abonniert
 * (bin/wolf_ism8i.pl:209). Der Anwender sah das Lebenszeichen ticken - die
 * drei Themen daneben waren richtig - und suchte den Fehler in seiner Anlage.
 */
function wi_praefix()
{
    static $p = null;
    if ($p === null) {
        $p = wi_cfg(wi_config_read(), 'praefix', 'wolf_ng');
    }
    return $p;
}

/** Vollstaendiges MQTT-Thema eines Datenpunkts, mit dem eingestellten Praefix. */
function wi_topic($d)
{
    return wi_topic_pre(wi_praefix(), $d);
}

/**
 * Traegt dieser KNX-Datenpunkttyp einen ZUSTAND (retained) oder einen
 * MESSWERT mit Zeitbezug (nicht retained)?
 *
 * Dieselbe Liste wie @ZUSTAND_TYPEN in bin/wolf_ism8i.pl. Sie steht
 * zwangslaeufig zweimal da - ueber die Sprachgrenze hinweg gibt es keine
 * gemeinsame Funktion -, und genau deshalb zaehlt der Reiter Test sie
 * gegeneinander (wi_zustandstypen_pruefen()).
 */
function wi_zustandstypen()
{
    return array(
        'DPT_Switch', 'DPT_Bool', 'DPT_Enable', 'DPT_OpenClose',
        'DPT_HVACMode', 'DPT_DHWMode', 'DPT_HVACContrMode',
        'DPT_Value_1_Ucount', 'DPT_Value_2_Ucount',
    );
}

/**
 * M7 (Durchgang 02.10.2026): ein SCHREIBBARER Datenpunkt (Spalte Out/In)
 * traegt einen Sollwert oder eine Vorgabe und ist damit ein Zustand
 * (Regeln/07: "zuletzt gueltiger Sollwert"). Dieselbe Regel steht als
 * $ZUSTAND_SCHREIBBAR in bin/wolf_ism8i.pl; der Reiter Test vergleicht beide.
 */
function wi_zustand_schreibbar()
{
    return true;
}

/** Geht dieses Thema retained hinaus? $io ist die Spalte Out/In. */
function wi_ist_zustand($dpt, $io = '')
{
    if (in_array((string) $dpt, wi_zustandstypen(), true)) {
        return true;
    }
    return wi_zustand_schreibbar() && preg_match('#/In$#', (string) $io) === 1;
}


/* ==================================================================
 * Das Zustandsabbild des Dienstes (V1)
 *
 * bin/wolf_ism8i.pl schreibt bei jeder Aenderung nach
 * data/plugins/<ordner>/zustand.json - temp und rename, also unteilbar.
 * Bis 3.0.8 hatte die Oberflaeche keinen einzigen Messwert anzuzeigen und
 * musste das Protokoll durchsuchen.
 * ================================================================== */

function wi_zustand_datei()
{
    $p = wi_paths();
    if ($p['home']) {
        return $p['home'] . '/data/plugins/' . $p['plugin'] . '/zustand.json';
    }
    return dirname(dirname(__DIR__)) . '/data/zustand.json';
}

/** Rueckgabe: Feld, oder null wenn es (noch) keines gibt. */
function wi_zustand()
{
    static $z = false;
    if ($z !== false) {
        return $z;
    }
    $z = null;
    $f = wi_zustand_datei();
    if (is_file(meld_merker_ersatz($f))) {
        $f = meld_merker_ersatz($f);
    }
    if (!is_file($f)) {
        return $z;
    }
    $roh = @file_get_contents($f);
    if ($roh === false || trim($roh) === '') {
        return $z;
    }
    $j = json_decode($roh, true);
    // Eine beschaedigte Datei ist ein Fehler, kein leerer Wert - aber sie darf
    // die Oberflaeche nicht mitreissen. Gemeldet wird sie im Reiter Test.
    $z = is_array($j) ? $j : null;
    return $z;
}

/** Alter des Abbilds in Sekunden, oder -1 wenn es keines gibt. */
function wi_zustand_alter()
{
    $z = wi_zustand();
    if (!is_array($z) || !isset($z['zeit'])) {
        return -1;
    }
    return max(0, time() - (int) $z['zeit']);
}

/**
 * Datenpunkte, fuer die schon einmal ein Telegramm kam (V2).
 * Rueckgabe: Feld id => true.
 */
function wi_gesehen()
{
    $z = wi_zustand();
    $aus = array();
    if (is_array($z) && isset($z['werte']) && is_array($z['werte'])) {
        foreach ($z['werte'] as $id => $unused) {
            $aus[(int) $id] = true;
        }
    }
    return $aus;
}

/**
 * Aus unbekannten Datenpunktkennungen die Firmware erschliessen (V4).
 *
 * Rueckgabe: null, wenn nichts Unbekanntes kam; sonst ein Feld mit
 * anzahl, min, max und - wenn es passt - der vermuteten Firmware.
 *
 * GRENZE, und sie gehoert in die Anzeige: so laesst sich nur der Fall
 * "Tabelle zu alt" erkennen. Ist die eingestellte Tabelle zu NEU, kommen die
 * zusaetzlichen Kennungen schlicht nie an, und Ausbleiben ist kein Befund.
 */
function wi_fw_verdacht()
{
    $z = wi_zustand();
    if (!is_array($z) || !isset($z['zaehler']['unbekannt'])) {
        return null;
    }
    $n = (int) $z['zaehler']['unbekannt'];
    if ($n < 1) {
        return null;
    }
    $min = isset($z['unbekannt_min']) ? (int) $z['unbekannt_min'] : -1;
    $max = isset($z['unbekannt_max']) ? (int) $z['unbekannt_max'] : -1;
    $vermutet = '';
    /* Welche mitgelieferte Tabelle kennt ALLE unbekannten Kennungen?
     *
     * AUFSTEIGEND, und das ist der ganze Befund: die fuenf Tabellen sind
     * echte Obermengen ineinander (gemessen 04.09.2026 - 1.4 in 1.5 in 1.7
     * in 1.8 in 1.9, null fehlende Kennungen). Absteigend traf 1.9 deshalb
     * IMMER zuerst, und der Reiter riet jedem Anwender zu 1.9, gleichgueltig
     * welche Firmware sein Geraet fuhr. Die kleinste Tabelle, die reicht,
     * ist die richtige Auskunft.
     */
    foreach (array('1.4', '1.5', '1.7', '1.8', '1.9') as $fw) {
        $dps = wi_datenpunkte($fw);
        if (!$dps) {
            continue;
        }
        $ids = array();
        foreach ($dps as $dp) {
            $ids[$dp['id']] = true;
        }
        if ($min > 0 && $max > 0 && isset($ids[$min]) && isset($ids[$max])) {
            $vermutet = $fw;
            break;
        }
    }
    return array('anzahl' => $n, 'min' => $min, 'max' => $max, 'fw' => $vermutet);
}

/* ==================================================================
 * Betriebsarten im Klartext (V9)
 *
 * Die Tabellen stehen im Perl in getCsvResult() - dort werden sie fuer die
 * Ausgabe gebraucht. Ueber MQTT geht aber die nackte ZAHL hinaus, und die
 * Klartexte tauchten in der Oberflaeche nirgends auf. Hier stehen sie ein
 * zweites Mal, und das ist die schlechtere Loesung - ueber die Sprachgrenze
 * hinweg gibt es keine gemeinsame Funktion. Der Reiter Test zaehlt sie
 * deshalb gegen das Perl nach.
 * ================================================================== */
function wi_betriebsarten($fw)
{
    $neu = ($fw === '1.8' || $fw === '1.9');
    return array(
        'DPT_HVACMode' => array(
            'Heizkreis|Mischerkreis' => array(
                0 => 'Automatikbetrieb', 1 => 'Heizbetrieb', 2 => 'Standby',
                3 => 'Sparbetrieb', 4 => $neu ? 'Permanent Kühlen' : '-'),
            'CWL' => array(
                0 => 'Automatikbetrieb', 1 => 'Nennlüftung', 2 => '-',
                3 => 'Reduzierung Lüftung', 4 => $neu ? 'Feuchteschutz' : '-'),
        ),
        'DPT_DHWMode' => array(
            'Warmwasser' => array(
                0 => 'Automatikbetrieb', 1 => '-', 2 => 'Dauerbetrieb',
                3 => '-', 4 => 'Standby'),
        ),
        'DPT_HVACContrMode' => array(
            'CGB-2|MGK-2|TOB|COB-2|TGB' => array(
                0 => 'Schornsteinfeger', 1 => 'Heiz- Warmwasserbetrieb',
                6 => 'Standby', 7 => 'GLT', 11 => 'Frostschutz', 15 => 'Kalibration'),
            'BWL-1-S|CHA|Wärmepumpe' => array(
                0 => 'Antilegionellenfunktion', 1 => 'Heiz- Warmwasserbetrieb',
                2 => 'Vorwärmung', 3 => 'Aktive Kühlung', 6 => 'Standby',
                7 => 'GLT', 11 => 'Frostschutz'),
        ),
    );
}

/** Welche Betriebsart-Tabelle gilt fuer diesen Datenpunkt? */
function wi_art_tabelle($d, $fw)
{
    $alle = wi_betriebsarten($fw);
    if (!isset($alle[$d['dpt']])) {
        return null;
    }
    foreach ($alle[$d['dpt']] as $muster => $werte) {
        foreach (explode('|', $muster) as $wort) {
            if (strpos($d['geraet'], $wort) !== false) {
                return $werte;
            }
        }
    }
    return null;
}

/* ==================================================================
 * Stoercodes (V23)
 *
 * Die Zuordnung steht in der Wolf-Dokumentation, NICHT im Plugin. Sie wird
 * deshalb aus einer Tabellendatei gelesen, die ab Werk nur die Kopfzeile
 * enthaelt - erfunden wird hier nichts. Wer die Schnittstellenbeschreibung
 * seines Geraets hat, traegt sie ein; die Datei ueberlebt ein Update, weil
 * sie unter config/ liegt.
 * ================================================================== */
/**
 * Die mitgelieferten Stoercodetabellen.
 *
 * Rueckgabe: schluessel => array(Anzeigename, Pfad, Zahl der Zeilen)
 *
 * Der Schluessel ist der Namensbestandteil hinter "wolf_stoercodes_", der
 * Anzeigename steht in der zweiten Kopfzeile der Datei ("# Geraete: ...").
 * Beides wird GELESEN und nicht im Code gefuehrt - sonst laufen Dateibestand
 * und Auswahlfeld auseinander, sobald eine Tabelle dazukommt.
 */
function wi_stoercode_tabellen()
{
    static $t = null;
    if ($t !== null) {
        return $t;
    }
    $t = array();
    $orte = array(
        wi_paths()['bindir'],
        dirname(dirname(__DIR__)) . '/bin',
    );
    foreach ($orte as $ort) {
        if (!is_dir($ort)) {
            continue;
        }
        $treffer = @glob($ort . '/wolf_stoercodes_*.csv');
        if (!is_array($treffer)) {
            continue;
        }
        foreach ($treffer as $f) {
            $s = basename($f, '.csv');
            $s = substr($s, strlen('wolf_stoercodes_'));
            if ($s === '' || isset($t[$s])) {
                continue;
            }
            $name = $s;
            $n = 0;
            foreach (preg_split('/\R/', (string) @file_get_contents($f)) as $z) {
                $z = trim($z);
                if ($z === '') {
                    continue;
                }
                if ($z[0] === '#') {
                    if (strpos($z, '# Geraete:') === 0) {
                        $name = trim(substr($z, strlen('# Geraete:')));
                    }
                    continue;
                }
                $p = explode(';', $z, 2);
                if (count($p) === 2 && preg_match('/^[0-9]+\z/', trim($p[0])) === 1) {
                    $n++;
                }
            }
            if ($n > 0) {
                $t[$s] = array($name, $f, $n);
            }
        }
        if ($t) {
            break;
        }
    }
    ksort($t);
    return $t;
}

function wi_stoercodes()
{
    static $t = null;
    if ($t !== null) {
        return $t;
    }
    $t = array();

    /* Reihenfolge, und jeder Schritt hat einen Grund:
     *
     *   1. Die eigene Datei des Anwenders unter config/. Sie schlaegt alles -
     *      wer seine Tabelle selbst pflegt, will nicht von einem Update
     *      ueberstimmt werden. Sie ueberlebt ein Update auch.
     *   2. Die GEWAEHLTE mitgelieferte Tabelle. Ist nichts gewaehlt, wird
     *      nichts geraten: der Datenpunkt 372 bedeutet je nach Waermeerzeuger
     *      Verschiedenes (gemessen: von 72 Nummern sind 12 mehrdeutig, und
     *      Code 116 heisst am Kessel etwas anderes als an der Waermepumpe).
     *      Eine falsche Tabelle ist schlimmer als gar keine.
     *   3. bin/wolf_stoercodes.csv - die leere Beispieldatei. Sie liefert
     *      nichts und dient nur als Formbeschreibung.
     */
    $wahl = wi_cfg(wi_config_read(), 'stoercodes', '');
    $kandidaten = array(dirname(wi_paths()['config']) . '/wolf_stoercodes.csv');
    if ($wahl !== '') {
        $tabellen = wi_stoercode_tabellen();
        if (isset($tabellen[$wahl])) {
            $kandidaten[] = $tabellen[$wahl][1];
        }
    }
    $kandidaten[] = wi_paths()['bindir'] . '/wolf_stoercodes.csv';
    $kandidaten[] = dirname(dirname(__DIR__)) . '/bin/wolf_stoercodes.csv';
    foreach ($kandidaten as $f) {
        if (!is_file($f)) {
            continue;
        }
        foreach (preg_split('/\R/', (string) @file_get_contents($f)) as $z) {
            $z = trim($z);
            if ($z === '' || $z[0] === '#') {
                continue;
            }
            $s = explode(';', $z, 2);
            if (count($s) === 2 && preg_match('/^[0-9]+\z/', trim($s[0])) === 1) {
                $t[(int) trim($s[0])] = trim($s[1]);
            }
        }
        if ($t) {
            break;
        }
    }
    return $t;
}

/**
 * Woher die geltende Stoercodetabelle stammt - fuer die Anzeige.
 * Rueckgabe: array(Herkunft, Anzeigename, Zahl der Zeilen)
 * Herkunft ist 'eigen', 'mitgeliefert' oder 'keine'.
 */
function wi_stoercode_herkunft()
{
    $eigen = dirname(wi_paths()['config']) . '/wolf_stoercodes.csv';
    $n = count(wi_stoercodes());
    if (is_file($eigen) && $n > 0) {
        /* Nur dann ist die eigene Datei auch WIRKSAM: eine vorhandene, aber
         * leere Datei laesst wi_stoercodes() weitersuchen. */
        $roh = (string) @file_get_contents($eigen);
        foreach (preg_split('/\R/', $roh) as $z) {
            $z = trim($z);
            if ($z !== '' && $z[0] !== '#' && strpos($z, ';') !== false) {
                return array('eigen', $eigen, $n);
            }
        }
    }
    $wahl = wi_cfg(wi_config_read(), 'stoercodes', '');
    $tabellen = wi_stoercode_tabellen();
    if ($wahl !== '' && isset($tabellen[$wahl])) {
        return array('mitgeliefert', $tabellen[$wahl][0], $n);
    }
    return array('keine', '', $n);
}

/** Klartext zu einem Stoercode, oder '' wenn die Tabelle ihn nicht kennt. */
function wi_stoercode($nr)
{
    $t = wi_stoercodes();
    return isset($t[(int) $nr]) ? $t[(int) $nr] : '';
}

/* ==================================================================
 * Alle Themen, die das Plugin je veroeffentlicht (V13)
 *
 * Gebraucht zum Aufraeumen retained gebliebener Werte - nach einem
 * Firmwarewechsel, nach einer Praefix-Aenderung und vor dem Deinstallieren.
 * ================================================================== */
function wi_alle_themen($cfg)
{
    $pre = wi_cfg($cfg, 'praefix', 'wolf_ng');
    $aus = array($pre . '/online', $pre . '/zeitstempel', $pre . '/zaehler');
    $zeit = array('DPT_TimeOfDay', 'DPT_Date');
    // ALLE Firmwarefassungen, nicht nur die eingestellte: nach einem Wechsel
    // stehen die Themen der alten noch im Broker.
    foreach (array('1.4', '1.5', '1.7', '1.8', '1.9') as $fw) {
        foreach (wi_datenpunkte($fw) as $d) {
            if (strpos($d['io'], 'Out') === false || in_array($d['dpt'], $zeit, true)) {
                continue;
            }
            $t = wi_topic_pre($pre, $d);
            $aus[$t] = $t;
        }
    }
    return array_values(array_unique($aus));
}

/** Thema mit ausdruecklichem Praefix - wi_topic() nimmt das eingestellte. */
function wi_topic_pre($pre, $d)
{
    return $pre . '/' . wi_mqtt_friendly($d['geraet']) . '/' . wi_mqtt_friendly($d['name']);
}

/* ==================================================================
 * Schreibprobe (V14)
 *
 * Trockenlauf und Ernstfall laufen durch DIESELBE Funktion; der Unterschied
 * ist ein Parameter, keine zweite Umsetzung. Und der Trockenlauf spricht
 * nicht die Sprache des Ernstfalls: er sagt, was geschehen WUERDE.
 * ================================================================== */
function wi_schreibprobe($cfg, $id, $wert, $ernst)
{
    $id = trim((string) $id);
    $wert = trim((string) $wert);
    if (!preg_match('/^[0-9]+\z/', $id)) {
        return array(false, sprintf(wi_t('PRUEF.SP_ID_UNGUELTIG'), $id));
    }
    $dps = wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8'));
    $dp = null;
    foreach ($dps as $x) {
        if ($x['id'] === (int) $id) {
            $dp = $x;
            break;
        }
    }
    if ($dp === null) {
        return array(false, sprintf(wi_t('PRUEF.SP_UNBEKANNT'), (int) $id,
                                    wi_cfg($cfg, 'fw_version', '1.8')));
    }
    if (strpos($dp['io'], 'In') === false) {
        return array(false, sprintf(wi_t('PRUEF.SP_NICHT_SCHREIBBAR'),
                                    (int) $id, $dp['name']));
    }
    if ($wert === '') {
        return array(false, wi_t('PRUEF.SP_KEIN_WERT'));
    }

    $zeile = $id . ';' . $wert;
    if (!$ernst) {
        // Der Trockenlauf sendet NICHTS. Er sagt, was hinausginge - und zwar
        // mit einem Satz, den man nicht mit dem Ernstfall verwechseln kann.
        return array(true, sprintf(wi_t('PRUEF.SP_TROCKEN'),
                                   $dp['geraet'], $dp['name'],
                                   $dp['dpt'], $zeile,
                                   wi_localip(),
                                   wi_cfg($cfg, 'input_port', '12005')));
    }

    $antwort = wi_befehl_senden($cfg, $zeile);
    return array($antwort !== '' && substr($antwort, 0, 2) === 'OK',
                 sprintf(wi_t('PRUEF.SP_ERNST'), $zeile,
                         ($antwort !== '' ? $antwort : wi_t('PRUEF.SP_KEINE_ANTWORT'))));
}

/**
 * Eine Befehlszeile an den eigenen Befehls-Port schicken und die Antwort
 * lesen. Seit 3.0.8 antwortet der Dienst mit OK oder ERR (V20).
 */
function wi_befehl_senden($cfg, $zeile)
{
    $port = (int) wi_cfg($cfg, 'input_port', '12005');
    if ($port < 1 || $port > 65535) {
        return '';
    }
    // Wo ein Fehlschlag ein vorgesehener Ausgang ist, wird der
    // Fehlerbehandler getauscht - ein @ haelt einen eigenen Aufnehmer nicht auf.
    set_error_handler(function () { return true; });
    $fp = fsockopen('127.0.0.1', $port, $nr, $txt, 3);
    restore_error_handler();
    if (!$fp) {
        return '';
    }
    stream_set_timeout($fp, 3);
    fwrite($fp, $zeile . "\n");
    $antwort = '';
    $ende = microtime(true) + 3;
    while (!feof($fp) && microtime(true) < $ende) {
        $s = fgets($fp, 512);
        if ($s === false) {
            break;
        }
        $antwort .= $s;
    }
    fclose($fp);
    return trim($antwort);
}

/* ==================================================================
 * Sichern und Zurueckspielen (V17; seit 3.1.22 ueber das gemeinsame
 * Sicherungsmodul sicherung.php, Stammfassung 1.2.9)
 * ================================================================== */

/** Die Kopfzeile, die "Einstellungen sichern" von 3.0.9 bis 3.1.21 als erste Zeile der Textsicherung schrieb
 *  (gemessen 18.11.2026 an wi_konfig_text() aller 24 Fassungen 3.0.9 bis 3.1.21 im Arbeitsordner und unter N:).
 *  Davor stand hoechstens eine Zeile "# _warnung: ..." (X-3, seit 3.1.6). */
if (!defined('WI_TEXTKOPF')) { define('WI_TEXTKOPF', '# Wolf ISM8 - Sicherung der Einstellungen'); }
/** Die Kommentarzeile, die jede wolf_ism8i.conf im Kopf traegt - die mitgelieferte und jede, die wi_config_write()
 *  schreibt (gemessen 18.11.2026 an allen Fassungen 3.0.8 bis 3.1.22 im Arbeitsordner und unter N:, je Archiv bzw.
 *  Ordner die Datei config/wolf_ism8i.conf und der Kopf in wi_config_write(): ueberall die zweite Zeile). */
if (!defined('WI_CONFKOPF')) { define('WI_CONFKOPF', '# Konfiguration des Wolf-ISM8-Servers.'); }

/**
 * 3.1.22: Die Beschreibung dieser Linie fuer das gemeinsame Sicherungsmodul (sicherung.php, Stammfassung 1.2.9).
 * Bis 3.1.21 standen hier eine eigene Textsicherung (wi_konfig_text(), "schluessel wert" je Zeile) und eine eigene
 * Lesefunktion (wi_konfig_einlesen()): ein unbekannter Schluessel wies die ganze Datei ab, die Grenze war 64 kB,
 * einen Haken gab es nicht. Eine neue Sicherung ist JSON; eine alte Textsicherung wandelt wi_sicherung_aus_text()
 * vorweg in diese Form (Entscheidung des Hausherrn 18.11.2026, "Linie wandelt vorweg um").
 *
 * Kennzeichen: der Name des Repositorys. Die Textsicherungen trugen keines; die umgewandelte Datei traegt statt
 * dessen den Kopf _aus_textsicherung, und der Uebersetzer erkennt sie daran (wi_sicherung_alt_erkennen()) - die
 * Meldung sagt "aeltere Sicherung erkannt", denn genau das ist sie.
 *
 * Inhalt: alle Einstellungen aus wi_defaults() (wolf_ism8i.conf) und als Teile die Sprachausgabe aus
 * wolf_ansage.json (ansage_stoerung, ansage_ausfall, tts ohne Sprechtoken, ansage_regeln) - wie bis 3.1.21. Diese
 * Linie hat weder Aktionstoken noch Zugangsdaten. Nie in der Datei: die Sprechtoken und der Vermerk
 * ansage_token_herkunft; beim Zurueckspielen bleiben die geltenden (wi_sicherung_speichern()).
 *
 * Was fehlen darf, wie bis 3.1.21 (wi_sicherung_stufen()): die elf Einstellungen der ersten Sicherung (Stufe 0)
 * muss jede Datei tragen ('pflicht'); jede spaeter dazugekommene behaelt fehlend den geltenden Wert und wird genannt
 * (Regel 6 der Welle 1) - es sei denn, die Datei stammt nach ihren Schluesseln aus einer Fassung, die sie schon
 * schrieb: dann ist sie unvollstaendig und wird abgewiesen (wi_sicherung_quer()). Uebergang wie bis 3.1.21: fehlt
 * mqtt_zustand_schreiben (Sicherung bis 3.1.11), gilt 1 - wie bei der Aktualisierung (postupgrade.sh).
 * Jeder Wert geht durch wi_wert_taugt(), dieselbe Pruefung wie im Formular, die Querpruefungen der SG-Werte wie bisher.
 */
function wi_sicherung_beschreibung()
{
    $p = wi_paths();
    $stufen = wi_sicherung_stufen();
    $schluessel = array();
    foreach (array_keys(wi_defaults()) as $k) {
        $schluessel[$k] = (isset($stufen[$k]) && $stufen[$k] === 0) ? array() : array('fehlt' => 'behalten');
        $schluessel[$k]['wandeln'] = function ($w) { return (string) $w; };
    }
    /* Die Teile der Sprachausgabe: tts und ansage_regeln als Bloecke (Regel 2 und 3 des Moduls auch dort). Die
     * Sprechtoken stehen nicht im Knoten - traegt eine Datei eines, weist wi_sicherung_quer() sie ab. */
    $tts = array_keys(ansage_vorgaben());
    $tts_knoten = array();
    if (wi_mit_zielen()) {
        $tts[] = 'ziele';
        $tts_knoten['ziele'] = sicherung_liste(array('art', 'wo', 'laut', 'sprache', 'ein'));
    }
    $schluessel['tts'] = sicherung_block($tts, $tts_knoten);
    $schluessel['ansage_regeln'] = sicherung_block(array_keys(ansage_regeln_vorgaben()));
    /* 3.1.27: der Teil meldung auch als Block - ein unbekannter Unterschluessel wird dann verworfen und genannt (wie bei
     * tts), statt die ganze Sicherung abzuweisen (Pruefstand-Vorablauf 24.11.2026, Zeile block). */
    $schluessel['meldung'] = meld_sicherung_knoten(wi_meld_anlaesse(), wi_meld_k());
    $schluessel['schaubild'] = schaubild_sicherung_knoten(array('t' => 'wi_t'));
    return array(
        'kennzeichen' => 'LoxBerry-Plugin-WOLF-ISM-NG',
        'hinweis' => wi_t('EINST.SICH_KOPF_HINWEIS'),
        /* Die Fassung im Kopf kommt aus der Plugin-Datenbank bzw. plugin.cfg (sicherung_fassung_lesen()). */
        'home' => (string) $p['home'],
        'ordner' => (string) $p['plugin'],
        'plugin_cfg' => dirname(dirname(__DIR__)) . '/plugin.cfg',
        'vorgaben' => wi_defaults(),
        'schluessel' => $schluessel,
        'teile' => array(
            'ansage_stoerung' => function ($w) { return wi_sicherung_teil_haken('ansage_stoerung', $w); },
            'ansage_ausfall' => function ($w) { return wi_sicherung_teil_haken('ansage_ausfall', $w); },
            'meldung' => 'wi_sicherung_teil_meldung',     // 3.1.27
            'schaubild' => 'wi_sicherung_teil_schaubild',
            'tts' => 'wi_sicherung_teil_tts',
            'ansage_regeln' => 'wi_sicherung_teil_regeln',
        ),
        'teile_jetzt' => array(
            'tts' => function () { $a = wi_ansage_lesen(); return ansage_sicherung_bereinigen($a['tts']); },
            'ansage_regeln' => function () { return wi_ansage_regeln(wi_ansage_lesen()); },
        ),
        'pruefen' => function ($k, $w) {
            $ok = (is_string($w) || is_int($w)) && wi_wert_taugt((string) $k, (string) $w);
            return $ok ? '' : sprintf(wi_t('MELDUNG.SICH_WERT'), wi_e((string) $k));
        },
        'quer' => 'wi_sicherung_quer',
        'uebersetzer' => 'wi_sicherung_alt_erkennen',
        /* Uebergang wie bis 3.1.21: eine Sicherung bis 3.1.11 kennt mqtt_zustand_schreiben nicht; der alte
         * Schreibweg wirkte dort ohne Haken und gilt weiter (1), wie bei der Aktualisierung. */
        'vorbehandeln' => function ($bereit, $jetzt, $daten) {
            if (is_array($daten) && !array_key_exists('mqtt_zustand_schreiben', $daten)) {
                $bereit['mqtt_zustand_schreiben'] = '1';
            }
            return $bereit;
        },
        'jetzt' => 'wi_config_read',
        't' => 'wi_t',
        'e' => 'wi_e',
    );
}

/** 3.1.27: Teil meldung (Meldungen an SignalBot): ein gueltiger Block, sonst abgewiesen mit den Beanstandungen des Moduls. */
function wi_sicherung_teil_meldung($w)
{
    $f = meld_block_pruefen($w, wi_meld_anlaesse());
    if (!$f) { return array($w, array()); }
    $aus = array();
    foreach ($f as $x) { $aus[] = 'meldung: ' . wi_e(meld_beanstandung_text($x, wi_meld_k())); }
    return array(null, $aus);
}

/** Teil schaubild (Takt, Regler duerfen schalten): ein gueltiger Block, sonst abgewiesen. */
function wi_sicherung_teil_schaubild($w)
{
    $k = schaubild_sicherung_knoten(array('t' => 'wi_t'));
    $aus = array_map('wi_e', call_user_func($k['pruefen'], $w));
    return array($aus ? null : $w, $aus);
}

/** Teil ansage_stoerung / ansage_ausfall: ein Haken 0 oder 1, wie bis 3.1.21. */
function wi_sicherung_teil_haken($k, $w)
{
    if ((is_string($w) || is_int($w)) && preg_match('/^[01]\z/', (string) $w) === 1) {
        return array((string) $w, array());
    }
    return array(null, array(sprintf(wi_t('MELDUNG.SICH_WERT'), wi_e($k))));
}

/**
 * Teil tts: Ausgabeart, Adresse und Vorlage wie im Formular (ansage_wert_pruefen()). Fehlt die Liste der weiteren
 * Ziele (Sicherung bis 3.1.12), bleiben die geltenden und werden genannt (ansage_sicherung_spaet()); die geltenden
 * Sprechtoken bleiben. Wie bis 3.1.21.
 */
function wi_sicherung_teil_tts($w)
{
    if (!is_array($w)) {
        return array(null, array(wi_e(wi_t('SPRACHAUSGABE.SICH_TTS_JSON'))));
    }
    $g = '';
    $tp = ansage_wert_pruefen(ansage_sicherung_bereinigen($w), $g, wi_ansage_modi());
    if ($tp === null) {
        return array(null, array(wi_e(sprintf(wi_t('SPRACHAUSGABE.SICH_TTS'), ansage_kennung_text($g, wi_ansage_k())))));
    }
    $jt = wi_ansage_lesen();
    $spaet = array();
    if (function_exists('ansage_sicherung_spaet')) {
        list($tp, $spaet) = ansage_sicherung_spaet($tp, $jt['tts']);
    }
    list($tp) = ansage_vervollstaendigen($tp, 'aus');
    $tp = ansage_sicherung_tokens_behalten($tp, $jt['tts']);
    $h = $spaet ? array(wi_e(sprintf(wi_t('SPRACHAUSGABE.SICH_SPAET'), implode(', ', $spaet)))) : array();
    return array($tp, array(), $h);
}

/** Teil ansage_regeln: Nachtruhe, Sperre, Tafel und HomePod wie im Formular (ansage_regeln_wert()), wie bis 3.1.21. */
function wi_sicherung_teil_regeln($w)
{
    $g = '';
    $r = ansage_regeln_wert($w, $g);
    if ($r === null) {
        return array(null, array(sprintf(wi_t('MELDUNG.SICH_WERT'), 'ansage_regeln')));
    }
    return array($r, array());
}

/**
 * Was ueber einzelne Werte hinausgeht, wie bis 3.1.21. Rueckgabe fuer das Modul: Liste von array(Name, Text); $daten
 * ist die Datei vor den Regeln 2 und 3.
 *  - Traegt die Datei ein Sprechtoken, stammt sie nicht aus "Einstellungen sichern" (der Knopf schreibt nie eines):
 *    abgewiesen, das geltende Token bleibt.
 *  - Was die Umwandlung einer Textsicherung nicht lesen konnte (Kopf _text_mangel), weist seit Modul 1.2.11 das Modul
 *    selbst ab, mit seinen Saetzen (Regel 21); bis dahin stand diese Pruefung hier (MELDUNG.SICH_ZEILE ...).
 *  - Fehlt eine Einstellung, die die Fassung der Sicherung schon schrieb (Stufe nach wi_sicherung_stufen(), die
 *    hoechste unter ihren Schluesseln; Stufe 0 prueft das Modul selbst als 'pflicht'): unvollstaendig, abgewiesen.
 *  - Die Querpruefungen der SG-Werte (wi_sg_querpruefung()), nur wenn sonst nichts beanstandet ist.
 */
function wi_sicherung_quer($neu, $r = null, $daten = null)
{
    $aus = array();
    if (!is_array($daten)) {
        return $aus;
    }
    if (isset($daten['tts']) && is_array($daten['tts']) && ($tm = ansage_sicherung_mangel($daten['tts']))) {
        $aus[] = array('tts', wi_e(sprintf(wi_t('SPRACHAUSGABE.SICH_TTS_TOKEN'), implode(', ', $tm))));
    }
    $stufen = wi_sicherung_stufen();
    $stufe = 0;
    foreach (array_keys($daten) as $k) {
        if (isset($stufen[$k]) && $stufen[$k] > $stufe) {
            $stufe = $stufen[$k];
        }
    }
    $fehlt = array();
    foreach ($stufen as $k => $s) {
        if ($s > 0 && $s <= $stufe && !array_key_exists($k, $daten)) {
            $fehlt[] = $k;
        }
    }
    if ($fehlt) {
        $aus[] = array(implode(',', $fehlt), sprintf(wi_t('MELDUNG.SICH_FEHLT'), count($fehlt), wi_e(implode(', ', $fehlt))));
    }
    $schon = is_array($r) && !empty($r['beanstandet']);
    if (!$aus && !$schon && is_array($neu)) {
        foreach (wi_sg_querpruefung($neu) as $q) {
            $aus[] = array($q[0], $q[1]);
        }
    }
    return $aus;
}

/**
 * Der Uebersetzer: eine Datei ohne Kennzeichen wird nur angenommen, wenn sie die Umwandlung einer Textsicherung oder
 * einer wolf_ism8i.conf dieser Linie ist (Kopf _aus_textsicherung mit der Kopfzeile WI_TEXTKOPF bzw. WI_CONFKOPF,
 * wi_sicherung_aus_text()). Jede andere Datei ohne Kennzeichen weist das Modul ab (K_OHNE_KENNZEICHEN).
 */
function wi_sicherung_alt_erkennen($d)
{
    return (is_array($d) && isset($d['_aus_textsicherung'])
            && ($d['_aus_textsicherung'] === WI_TEXTKOPF || $d['_aus_textsicherung'] === WI_CONFKOPF)) ? $d : null;
}

/**
 * 3.1.22 ("Linie wandelt vorweg um", Entscheidung des Hausherrn 18.11.2026): eine Textsicherung der Fassungen 3.0.9
 * bis 3.1.21 vorweg in die JSON-Form dieser Fassung bringen; das Modul weist Nicht-JSON sonst sofort ab (K_KEIN_JSON).
 * Rueckgabe: der Text, den sicherung_zurueckspielen() bekommt.
 *
 * Erkannt wird sie nur an ihrer Kopfzeile WI_TEXTKOPF (davor hoechstens Zeilen "# _warnung").
 *
 * Ebenso eine hochgeladene wolf_ism8i.conf (oder ihre Zweitschrift <ordner>.backup.wolf_ism8i.conf): bis 3.1.21 nahm
 * das Zurueckspielen sie an, denn wi_konfig_einlesen() las jeden Text mit Zeilen "schluessel wert"; 3.1.22 wies sie
 * zunaechst ab (Entscheidung des Hausherrn 18.11.2026, Frage 38 der Nacht: "Ich folge deinen Empfehlungen" - wieder
 * annehmen, vorweg umwandeln wie die Textsicherungen). Erkannt wird sie an der Kommentarzeile WI_CONFKOPF im
 * Kommentarkopf vor der ersten Einstellung. Gelesen wird sie genau wie eine Textsicherung; der Kopf
 * _aus_textsicherung traegt dann WI_CONFKOPF. Die Sprachausgabe steht nicht in der wolf_ism8i.conf
 * (wolf_ansage.json), sie bleibt deshalb, wie sie gilt.
 *
 * Jeder andere Text geht unveraendert ans Modul und wird dort als "keine lesbare Sicherung" abgewiesen.
 * $art sagt dem Aufrufer, was umgewandelt wurde: 'text', 'conf' oder '' (nichts).
 * Gelesen wird wie bis 3.1.21 (wi_konfig_einlesen()): Zeilen mit # am Anfang sind Kommentar, je Zeile
 * "schluessel wert", ein Schluessel allein ist ein leerer Wert, Schluessel klein; "tts" und "ansage_regeln" tragen
 * ein JSON-Objekt. Nichts wird verschluckt und nichts zurechtgebogen:
 *  - ein Schluessel, den diese Fassung nicht kennt, kommt als solcher in die Datei; das Modul verwirft ihn und nennt
 *    ihn (bis 3.1.21: die ganze Datei abgewiesen);
 *  - eine Zeile mit mehr als zwei Feldern (ZEILE), ein doppelter Schluessel (DOPPELT), ein Schluessel mit _ am Anfang
 *    (KOPF) und ein tts oder ansage_regeln, das kein JSON-Objekt ist (WERT), kommen NICHT mit ihrem Wert hinein,
 *    sondern mit ihrem Namen und der festen Kennung des Moduls in den Kopf _text_mangel
 *    (sicherung_text_mangel_eintragen(), Modul 1.2.11); das Modul weist die Datei dann ab (wie bis 3.1.21), mit
 *    Namen, nie mit Wert (Regel 21; bis dahin die Kennungen zeile, doppelt, json und wi_sicherung_quer());
 *  - laesst sich das Ergebnis nicht als JSON schreiben (ungueltiges UTF-8), geht der Text unveraendert ans Modul.
 */
function wi_sicherung_aus_text($roh, &$art = null)
{
    $art = '';
    $roh = (string) $roh;
    $t = (substr($roh, 0, 3) === "\xEF\xBB\xBF") ? substr($roh, 3) : $roh;
    $l = ltrim($t);
    if ($l === '' || $l[0] === '{') {
        return $roh;
    }
    $zeilen = preg_split('/\R/', $t);
    foreach ($zeilen as $z) {
        $z = trim($z);
        if ($z === '' || strpos($z, '# _warnung') === 0) {
            continue;
        }
        $art = ($z === WI_TEXTKOPF) ? 'text' : '';
        break;
    }
    if ($art === '') {
        /* Frage 38: eine wolf_ism8i.conf - WI_CONFKOPF im Kommentarkopf, vor der ersten Zeile, die kein Kommentar ist. */
        foreach ($zeilen as $z) {
            $z = trim($z);
            if ($z === '') {
                continue;
            }
            if ($z[0] !== '#') {
                break;
            }
            if ($z === WI_CONFKOPF) {
                $art = 'conf';
                break;
            }
        }
    }
    if ($art === '') {
        return $roh;
    }
    $d = array('_aus_textsicherung' => $art === 'conf' ? WI_CONFKOPF : WI_TEXTKOPF);
    $werte = array();
    $mangel = array();
    foreach ($zeilen as $z) {
        $z = trim($z);
        if ($z === '' || $z[0] === '#') {
            continue;
        }
        $f = preg_split('/\s+/', $z, 2);
        $k = strtolower($f[0]);
        $w = isset($f[1]) ? $f[1] : '';
        if (array_key_exists($k, $werte) || isset($mangel[$k])) {
            $mangel[$k] = 'DOPPELT';
            unset($werte[$k]);
            continue;
        }
        if ($k[0] === '_') {
            $mangel[$k] = 'KOPF';
            continue;
        }
        if ($k === 'tts' || $k === 'ansage_regeln') {
            $j = json_decode($w, true);
            if (!is_array($j)) {
                $mangel[$k] = 'WERT';
                continue;
            }
            $werte[$k] = $j;
            continue;
        }
        if (preg_match('/\s/', $w)) {
            $mangel[$k] = 'ZEILE';
            continue;
        }
        $werte[$k] = $w;
    }
    /* Modul 1.2.11: eingetragen mit den festen Kennungen des Moduls. Bis dahin hiess die Laufvariable hier $art und
     * ueberschrieb die Rueckgabe $art ('text'/'conf') mit der letzten Kennung - ohne Wirkung, denn eine solche Datei
     * wird abgewiesen und der Hinweis nur bei Erfolg gegeben. */
    foreach ($mangel as $k => $kennung) {
        sicherung_text_mangel_eintragen($d, (string) $k, $kennung);
    }
    $js = json_encode($d + $werte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($js)) {
        $art = '';      // nicht umgewandelt: der Text geht unveraendert ans Modul
        return $roh;
    }
    return $js;
}

/** Die Sicherung als Feld (Kopf und Inhalt baut das Modul): die Einstellungen aus $cfg und die Sprachausgabe als
 *  Teile, ohne Sprechtoken und ohne Vermerk. */
function wi_sicherung_daten($cfg)
{
    $a = wi_ansage_lesen();
    $teile = array(
        'ansage_stoerung' => (string) $a['stoerung'],
        'ansage_ausfall' => (string) $a['ausfall'],
        'meldung' => $a['meldung'],     // 3.1.27
        'schaubild' => $a['schaubild'],
        'tts' => ansage_sicherung_bereinigen($a['tts']),
        'ansage_regeln' => wi_ansage_regeln($a),
    );
    return sicherung_bauen(wi_sicherung_beschreibung(), $cfg, $teile);
}

/** Die Sicherungsdatei als JSON-Text; '' wenn sie sich nicht bilden laesst. X-3 wie bisher: wuerde das
 *  Zurueckspielen sie abweisen, nennt der Kopf _warnung die Namen (nie Werte); geliefert wird trotzdem. */
function wi_sicherung_json($cfg)
{
    return sicherung_json(wi_sicherung_daten($cfg));
}

/**
 * Speichern beim Zurueckspielen: genau den Stand, den das Modul liefert. wi_config_write() schreibt die
 * Einstellungen aus wi_defaults() und zieht die Zweitschrift mit. Die Teile der Sprachausgabe gehen nach
 * wolf_ansage.json; die geltenden Sprechtoken (in wi_sicherung_teil_tts()) und der geltende Vermerk
 * ansage_token_herkunft bleiben. Was die Datei an Sprachausgabe nicht traegt (Sicherung bis 3.1.7), bleibt, wie es
 * gilt. Rueckgabe false, wenn eine der beiden Dateien nicht geschrieben wurde.
 */
function wi_sicherung_speichern($neu, $jetzt, $r)
{
    if (!wi_config_write($neu)) {
        return false;
    }
    $t = (is_array($r) && isset($r['teile']) && is_array($r['teile'])) ? $r['teile'] : array();
    if (!$t) {
        return true;
    }
    $a = wi_ansage_lesen();
    foreach (array('ansage_stoerung' => 'stoerung', 'ansage_ausfall' => 'ausfall', 'tts' => 'tts', 'meldung' => 'meldung', 'schaubild' => 'schaubild',
                   'ansage_regeln' => 'ansage_regeln') as $teil => $feld) {
        if (array_key_exists($teil, $t) && $t[$teil] !== null) {
            $a[$feld] = $t[$teil];
        }
    }
    if (!wi_ansage_schreiben($a)) {
        wi_oberflaeche_log('<ERROR> Sicherung: ' . wi_ansage_datei() . ' liess sich nicht schreiben.');
        return false;
    }
    return true;
}

/** Den Dienst nachziehen und sagen, was mit ihm geschah - dieselben Schritte wie bis 3.1.21. */
function wi_sicherung_nachziehen($neu)
{
    $h = array();
    $an = wi_cfg($neu, 'enable', '0') === '1';
    $aus = trim((string) wi_dienst_uebernehmen($neu, null));
    $h[] = sprintf(wi_t($an ? 'MELDUNG.SICH_DIENST_EIN' : 'MELDUNG.SICH_DIENST_AUS'), wi_e($aus !== '' ? $aus : '-'));
    // Gruppe 5 (3.1.12): Abo-Datei und Befehlsbruecke folgen der zurueckgespielten Einstellung.
    wi_abo_datei(wi_cfg($neu, 'praefix', 'wolf_ng'), true);
    $bm = wi_bruecke_meldung(wi_bruecke_schalten(true));
    if ($bm !== '') {
        $h[] = $bm;
    }
    return $h;
}

/** Die Beschreibung mit allem, was sicherung_zurueckspielen() braucht. */
function wi_sicherung_zum_zurueckspielen()
{
    $b = wi_sicherung_beschreibung();
    $b['speichern'] = 'wi_sicherung_speichern';
    $z = wi_zweitschrift_pfad();
    if ($z !== '') {
        $b['zweitschrift'] = function () use ($z) { return array(wi_paths()['config'], $z); };
    }
    $b['nachziehen'] = function ($neu) { return wi_sicherung_nachziehen($neu); };
    $b['log'] = function ($z) { wi_oberflaeche_log('<INFO> ' . $z); };
    return $b;
}

/**
 * 3.1.22 (Entscheidung des Hausherrn 18.11.2026, "Ja, beim Speichern"): die Zweitschrift neben dem Konfigordner,
 * derselbe Name wie in preupgrade.sh und postinstall.sh (<ordner>.backup.wolf_ism8i.conf). '' ohne LoxBerry-Wurzel
 * (ausgepacktes Archiv) - dann gibt es keine.
 */
function wi_zweitschrift_pfad()
{
    $p = wi_paths();
    return $p['home'] !== '' ? $p['home'] . '/config/plugins/' . $p['plugin'] . '.backup.wolf_ism8i.conf' : '';
}

/**
 * Die Zweitschrift nachziehen: byte-gleich mit der eben geschriebenen Konfiguration, dieselben Rechte (0600, siehe
 * wi_config_write()), unteilbar (Nebendatei mit der Prozessnummer, Laengen- und Inhaltsvergleich, rename()). Nur
 * eine Datei MIT Inhalt (Zeile "enable 0|1", dieselbe Regel wie wi_hat_inhalt() in den Installationsskripten) wird
 * zur Zweitschrift. Bis 3.1.21 entstand sie nur in preupgrade.sh; ein Speichern nach dem letzten Update ging bei
 * einem Verlust der Konfiguration verloren. Rueckgabe true, wenn sie danach inhaltsgleich daliegt.
 */
function wi_zweitschrift_ziehen($file)
{
    $z = wi_zweitschrift_pfad();
    if ($z === '') {
        return false;
    }
    clearstatcache(true, $file);
    $inhalt = @file_get_contents($file);
    if (!wi_conf_hat_inhalt($inhalt)) {
        wi_oberflaeche_log('<WARNING> Zweitschrift nicht nachgezogen: die Konfiguration traegt keine Zeile "enable 0|1".');
        return false;
    }
    $tmp = $z . '.tmp.' . getmypid();
    @touch($tmp);
    @chmod($tmp, 0600);   // 3.1.23 (Frage 50): Rechte vor dem Inhalt
    $geschrieben = @file_put_contents($tmp, $inhalt, LOCK_EX);
    if ($geschrieben !== strlen($inhalt) || @file_get_contents($tmp) !== $inhalt) {
        @unlink($tmp);
        wi_oberflaeche_log('<WARNING> Zweitschrift ' . $z . ' liess sich nicht schreiben.');
        return false;
    }
    @chmod($tmp, 0600);
    if (!@rename($tmp, $z)) {
        @unlink($tmp);
        wi_oberflaeche_log('<WARNING> Zweitschrift ' . $z . ' liess sich nicht schreiben.');
        return false;
    }
    return true;
}

/** Traegt dieser Text einer wolf_ism8i.conf Einstellungen? Eine Zeile "enable 0|1" und keine Nullbytes. */
function wi_conf_hat_inhalt($txt)
{
    return is_string($txt) && strpos($txt, "\0") === false
        && preg_match('/^[ \t]*enable[ \t]+[01][ \t\r]*$/mi', $txt) === 1;
}

/** Stehen in diesem Text nur die Werkseinstellungen? */
function wi_conf_ist_vorgabe($txt)
{
    $v = wi_defaults();
    foreach (preg_split('/\R/', (string) $txt) as $z) {
        $f = preg_split('/\s+/', trim($z));
        if ($f[0] === '' || $f[0][0] === '#') { continue; }
        $k = strtolower($f[0]);
        if (count($f) > 2 || !isset($v[$k]) || $v[$k] !== (isset($f[1]) ? $f[1] : '')) { return false; }
    }
    return true;
}

/** Traegt die Einstellungsdatei nichts, nur einen abgeschnittenen Anfang oder nur die Werkseinstellungen, die Zweitschrift
 *  aber eigene? Dann schreibt nur wi_config_heilen(). */
function wi_config_heilbar()
{
    $file = wi_paths()['config'];
    $zweit = wi_zweitschrift_pfad();
    clearstatcache();
    $roh = is_file($file) ? @file_get_contents($file) : '';
    $z = $zweit !== '' && is_file($zweit) ? (string) @file_get_contents($zweit) : '';
    return $roh !== false && wi_conf_hat_inhalt($z)
        && (!wi_conf_hat_inhalt($roh) || (wi_conf_ist_vorgabe($roh) && !wi_conf_ist_vorgabe($z))
            || (strlen($roh) < strlen($z) && strncmp($z, $roh, strlen($roh)) === 0));
}

/**
 * Fehlende, leere oder beschaedigte Einstellungen aus der Zweitschrift zurueckholen. Nur fuer die Oberflaeche.
 * Rueckgabe array(lage, pfad): 'nichts', 'geheilt' (pfad: der beiseitegelegte Stand, sonst ''), 'fehler' (pfad: was
 * sich nicht schreiben liess).
 */
function wi_config_heilen()
{
    if (!wi_config_heilbar() || wi_upgrade_laeuft()) {
        return array('nichts', '');
    }
    $file = wi_paths()['config'];
    $zweit = wi_zweitschrift_pfad();
    $roh = is_file($file) ? (string) @file_get_contents($file) : '';
    $inhalt = (string) @file_get_contents($zweit);
    $kaputt = wi_conf_hat_inhalt($roh) || trim((string) preg_replace('/^[ \t]*#.*$/m', '', $roh), " \t\r\n") === ''
        ? '' : $file . '.kaputt';
    if ($kaputt !== '' && !wi_datei_ersetzen($kaputt, $roh)) {
        return array('fehler', $kaputt);
    }
    if (!wi_datei_ersetzen($file, $inhalt)) {
        return array('fehler', $file);
    }
    wi_oberflaeche_log('<WARNING> Die Einstellungsdatei ' . $file . ' fehlte, war leer oder beschaedigt oder trug nur die Werkseinstellungen; sie wurde aus der '
        . 'Zweitschrift ' . basename($zweit) . ' zurueckgeholt.'
        . ($kaputt !== '' ? ' Der vorherige Stand liegt als ' . basename($kaputt) . ' daneben.' : ''));
    return array('geheilt', $kaputt);
}

/** Eine Zeile der Oberflaeche ins Protokoll des Dienstes (Weg wie wi_config_vervollstaendigen()); Namen, nie Werte. */
function wi_oberflaeche_log($text)
{
    $p = wi_paths();
    if ($p['home'] === '') {
        return;
    }
    $log = wi_log_file('server');
    if ($log === '' && $p['logdir'] !== ''
        && (is_dir($p['logdir']) || @mkdir($p['logdir'], 0775, true))) {
        $log = $p['logdir'] . '/server.log';
    }
    if ($log !== '') {
        @file_put_contents($log, date('Y-m-d H:i:s') . ' ' . str_replace(array("\r", "\n"), ' ', (string) $text) . "\n",
                           FILE_APPEND);
    }
}

/**
 * Taugt dieser WERT fuer diese Einstellung?
 *
 * Dieselbe Positivliste, die der Speicher-Handler in index.php benutzt - eine
 * Funktion, zwei Aufrufer. Bis 3.0.10 prueften das Formular und das
 * Zurueckspielen verschieden streng: das Formular wies "praefix ../../x" ab,
 * eine hochgeladene Sicherung mit derselben Zeile wurde uebernommen.
 *
 * Ein LEERER Wert ist zulaessig, wo die Vorgabe leer ist (stoercodes) oder wo
 * er "nicht gesetzt" bedeutet - die Lesefunktion faellt dann auf die Vorgabe
 * zurueck. Melden ist richtig, blockieren nicht: eine Beanstandung nennt den
 * Schluessel und den abgewiesenen Wert.
 */
function wi_wert_taugt($k, $v)
{
    $v = (string) $v;
    // Was in eine Zeile "schluessel wert" gehoert: kein Steuerzeichen, kein
    // Leerraum, keine unmaessige Laenge.
    if (strlen($v) > 256) {
        return false;
    }
    if (preg_match('/[\x00-\x20\x7F]/', $v) === 1) {
        return false;
    }
    switch ($k) {
        case 'enable':
        case 'dp_log':
        case 'mqtt':
        case 'pull_on_write':
        case 'befehle_mqtt_ein':
        case 'befehle_mqtt_steuern':
        case 'mqtt_zustand_schreiben':
            return preg_match('/^[01]$/', $v) === 1;
        case 'ism8i_port':
        case 'input_port':
        case 'multicast_port':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 1 && (int) $v <= 65535;
        case 'herzschlag':
        case 'abgleich_takt':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 0 && (int) $v <= 86400;
        case 'online_timeout':
            return preg_match('/^(-1|[0-9]+)$/', $v) === 1;
        case 'output':
            return in_array($v, array('none', 'data', 'csv', 'fhem'), true);
        case 'fw_version':
            return in_array($v, array('1.4', '1.5', '1.7', '1.8', '1.9'), true);
        case 'praefix':
            // Dasselbe Muster wie im Dienst (bin/wolf_ism8i.pl, loadConfig).
            return preg_match('/^[a-z0-9_-]{1,32}$/', $v) === 1;
        case 'multicast_ip':
            return preg_match('/^(?:(?:\d|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])\.){3}'
                            . '(?:\d|[1-9]\d|1\d\d|2[0-4]\d|25[0-5])$/', $v) === 1;
        case 'stoercodes':
            // Leer heisst "keine gewaehlt" und ist der Werkszustand.
            return $v === '' || isset(wi_stoercode_tabellen()[$v]);
        case 'ism8i_ip':
            return $v === '' || preg_match('/^[A-Za-z0-9_.:-]{1,64}$/', $v) === 1;
        /* --- SG-Ready (V24) --------------------------------------------- */
        case 'sg_ein':
        case 'sg_senden':
        case 'sg_14a':
            return preg_match('/^[01]$/', $v) === 1;
        case 'sg_quelle':
            return in_array($v, array('aus', 'datei', 'awattar'), true);
        case 'sg_awattar_ordner':
            return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $v) === 1;
        case 'sg_stunden':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 0 && (int) $v <= 24;
        case 'sg_block':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 1 && (int) $v <= 12;
        case 'sg_horizont':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 1 && (int) $v <= 48;
        case 'sg_kreis':
            return in_array($v, array('direkt', 'mischer1', 'mischer2', 'mischer3'), true);
        case 'sg_ww_normal':
        case 'sg_ww_laden':
            // Der Bereich ist bewusst eng. 70 Grad sind an einem
            // Warmwasserspeicher schon die Legionellenschaltung; darueber
            // hat dieses Modul nichts zu suchen.
            return preg_match('/^[0-9]{1,2}(\.[0-9])?$/', $v) === 1
                   && (float) $v >= 30 && (float) $v <= 70;
        case 'sg_korrektur':
            // C8 (Durchgang 02.10.2026): -4 bis +4 K, wie die
            // ISM8i-Betriebsanleitung (10/2024, S. 46) den Eingang
            // "Sollwertkorrektur" begrenzt; der Dienst weist mehr ab. Bis
            // 3.1.5 liess das Formular -5 bis +5 zu.
            return preg_match('/^-?[0-9]{1,2}(\.[0-9])?$/', $v) === 1
                   && (float) $v >= -4 && (float) $v <= 4;
        case 'sg_laden_max':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 1 && (int) $v <= 24;
        case 'sg_14a_modus':
            return in_array($v, array('spar', 'standby'), true);
        case 'sg_14a_alter':
            return preg_match('/^[0-9]+\z/', $v) === 1 && (int) $v >= 0 && (int) $v <= 86400;
    }
    // Ein Schluessel, den diese Liste nicht kennt, kommt nicht durch. Wer
    // wi_defaults() erweitert, erweitert diese Liste mit - der Reiter Test
    // zaehlt beide gegeneinander (wi_wertpruefung_vollstaendig()).
    return false;
}

/**
 * Steht fuer JEDEN Vorgabeschluessel eine Wertpruefung bereit?
 * Rueckgabe: Liste der Schluessel ohne Pruefung (leer = in Ordnung).
 */
function wi_wertpruefung_luecken()
{
    $fehlt = array();
    foreach (wi_defaults() as $k => $v) {
        // Der Vorgabewert selbst MUSS durchkommen, sonst weist die Pruefung
        // den Werkszustand ab - genau der Fehler, den sicherung_wirkung.py
        // an einer anderen Linie schon einmal gefunden hat.
        if (!wi_wert_taugt($k, $v)) {
            $fehlt[] = $k;
        }
    }
    return $fehlt;
}

/**
 * 3.1.21: Seit welcher Fassung schreibt "Einstellungen sichern" diesen
 * Schluessel? Stufe 0 = seit der ersten Sicherung (3.0.8), 1 = 3.0.9,
 * 2 = 3.1.0 (SG-Ready), 3 = 3.1.5, 4 = 3.1.12 (Befehlsbruecke). Gemessen an
 * wi_defaults() der Ordner 3.0.9, 3.1.0, 3.1.5 und 3.1.12; die Stufe 0 an der
 * Liste, die der Kommentar in wi_defaults() fuer 3.0.8 nennt. 'stoercodes'
 * fehlt hier mit Absicht: ob 3.0.8 sie schon schrieb, ist nicht gemessen, und
 * ihr Vorgabewert (keine Tabelle) ist der sichere.
 *
 * wi_sicherung_quer() leitet daraus ab, aus welcher Fassung eine Sicherung
 * stammt (die hoechste Stufe unter ihren Schluesseln). Fehlt ihr ein
 * Schluessel, den diese Fassung schon schrieb, ist sie unvollstaendig und
 * wird abgewiesen; fehlt einer, den es damals noch nicht gab, behaelt er seit
 * 3.1.22 den geltenden Wert ('fehlt' => 'behalten' im Sicherungsmodul), und die
 * Meldung nennt ihn (bis 3.1.21: die Vorgabe). Ein neuer Schluessel in wi_defaults() gehoert hier mit der
 * naechsten Stufe hinein; fehlt er hier, gilt er als nachtragbar.
 */
function wi_sicherung_stufen()
{
    $s = array();
    foreach (array('enable', 'ism8i_port', 'input_port', 'fw_version', 'multicast_ip', 'multicast_port',
                   'dp_log', 'output', 'mqtt', 'pull_on_write', 'online_timeout') as $k) {
        $s[$k] = 0;
    }
    foreach (array('praefix', 'herzschlag', 'abgleich_takt') as $k) {
        $s[$k] = 1;
    }
    foreach (array('sg_ein', 'sg_senden', 'sg_quelle', 'sg_awattar_ordner', 'sg_stunden', 'sg_block',
                   'sg_horizont', 'sg_kreis', 'sg_ww_normal', 'sg_ww_laden', 'sg_korrektur', 'sg_14a',
                   'sg_14a_modus', 'sg_14a_alter') as $k) {
        $s[$k] = 2;
    }
    $s['sg_laden_max'] = 3;
    foreach (array('befehle_mqtt_ein', 'befehle_mqtt_steuern', 'mqtt_zustand_schreiben') as $k) {
        $s[$k] = 4;
    }
    return $s;
}

/**
 * O2/O4 (Durchgang 02.10.2026): die Querpruefungen der SG-Einstellungen an
 * EINER Stelle - Formular, Zurueckspielen und die Warnung beim Sichern
 * rufen sie. Rueckgabe: Liste aus array(Feld, Text). Leer = in Ordnung.
 */
function wi_sg_querpruefung($cfg)
{
    $aus = array();
    if ((float) wi_cfg($cfg, 'sg_ww_laden', '55') < (float) wi_cfg($cfg, 'sg_ww_normal', '48')) {
        $aus[] = array('sg_ww_laden', wi_t('MELDUNG.SG_SOLL_VERDREHT'));
    }
    if ((int) wi_cfg($cfg, 'sg_stunden', '4') > (int) wi_cfg($cfg, 'sg_horizont', '24')) {
        $aus[] = array('sg_stunden', wi_t('MELDUNG.SG_STUNDEN'));
    }
    if (wi_cfg($cfg, 'sg_senden', '0') === '1' && wi_cfg($cfg, 'sg_ein', '0') !== '1') {
        $aus[] = array('sg_senden', wi_t('MELDUNG.SG_SENDEN_OHNE_EIN'));
    }
    return $aus;
}

/**
 * O5 (Durchgang 02.10.2026): einen Rechnernamen in eine IPv4-Adresse
 * aufloesen. Rueckgabe '' wenn das nicht gelingt. Bis 3.1.5 ging ein
 * Miniserver mit Rechnernamen ungeprueft in multicast_ip, und der Dienst
 * sendete still an die Multicast-Gruppe (Bericht oberflaeche, O5).
 */
function wi_ipv4_aufloesen($name)
{
    $name = trim((string) $name);
    if ($name === '' || preg_match('/^[A-Za-z0-9.-]{1,253}$/', $name) !== 1
        || !function_exists('gethostbyname')) {
        return '';
    }
    $ip = @gethostbyname($name);
    return ($ip !== $name && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) ? $ip : '';
}

/**
 * O1 (Durchgang 02.10.2026): die Einmalmeldung nach einem POST (PRG). Sie
 * liegt im Datenordner des Plugins, 0600, und wird nur beim GET gelesen und
 * dabei geloescht. Ohne LoxBerry-Wurzel (Pruefordner) im Temp-Ordner.
 */
function wi_einmal_datei()
{
    $p = wi_paths();
    if ($p['home'] !== '') {
        return $p['home'] . '/data/plugins/' . $p['plugin'] . '/einmalmeldung.json';
    }
    return sys_get_temp_dir() . '/wolf_einmal_' . md5(__DIR__) . '.json';
}

/** JSON unteilbar schreiben (wi_datei_ersetzen()). */
function wi_json_schreiben($datei, $daten, $rechte = 0600)
{
    $js = json_encode($daten);
    return $js === false ? false : wi_datei_ersetzen($datei, $js, $rechte);
}

/** Eine Datei unteilbar ersetzen: Nebendatei, Rechte VOR dem Inhalt, Laenge pruefen, rename. */
function wi_datei_ersetzen($datei, $txt, $rechte = 0600)
{
    $ordner = dirname($datei);
    if (!is_dir($ordner)) {
        @mkdir($ordner, 0775, true);
    }
    $tmp = $datei . '.tmp.' . getmypid();
    $fh = @fopen($tmp, 'c');
    if (!$fh) {
        return false;
    }
    @chmod($tmp, $rechte);
    $ok = @ftruncate($fh, 0) && @fwrite($fh, $txt) === strlen($txt);
    @fclose($fh);
    if (!$ok || !@rename($tmp, $datei)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

/**
 * M3 (Durchgang 02.10.2026, Entscheidung 26): alte Praefixe vormerken.
 *
 * Bis 3.1.5 blieben nach einem Praefixwechsel alle retained Zustaende des
 * alten Praefixes fuer immer im Broker, auch nach der Deinstallation
 * (Bericht mqtt, Fall D/G). Die Liste liegt im KONFIGURATIONSordner -
 * preupgrade.sh sichert ihn, postupgrade.sh spielt ihn zurueck; sie
 * uebersteht also ein Upgrade. Je Zeile ein Praefix.
 */
function wi_praefixe_alt_datei()
{
    return dirname(wi_paths()['config']) . '/wolf_praefixe_alt';
}

function wi_praefixe_alt()
{
    $f = wi_praefixe_alt_datei();
    $aus = array();
    if (!is_file($f)) {
        return $aus;
    }
    foreach (preg_split('/\R/', (string) @file_get_contents($f)) as $z) {
        $z = trim($z);
        if (preg_match('/^[a-z0-9_-]{1,32}$/', $z) === 1 && !in_array($z, $aus, true)) {
            $aus[] = $z;
        }
    }
    return $aus;
}

function wi_praefixe_alt_schreiben($liste)
{
    $f = wi_praefixe_alt_datei();
    if (!$liste) {
        return is_file($f) ? @unlink($f) : true;
    }
    $txt = implode("\n", $liste) . "\n";
    $tmp = $f . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $txt) !== strlen($txt)) {
        @unlink($tmp);
        return false;
    }
    @chmod($tmp, 0644);
    if (!@rename($tmp, $f)) {
        @unlink($tmp);
        return false;
    }
    return true;
}

function wi_praefix_vormerken($alt)
{
    $l = wi_praefixe_alt();
    if (preg_match('/^[a-z0-9_-]{1,32}$/', (string) $alt) !== 1 || in_array($alt, $l, true)) {
        return true;
    }
    $l[] = $alt;
    return wi_praefixe_alt_schreiben($l);
}

function wi_praefix_vergessen($p)
{
    $l = wi_praefixe_alt();
    $neu = array_values(array_filter($l, function ($x) use ($p) { return $x !== $p; }));
    return count($neu) === count($l) ? true : wi_praefixe_alt_schreiben($neu);
}

/** SIGHUP an das laufende Auswertungsmodul (M6: danach folgt der Vollversand). */
function wi_dienst_hup()
{
    $pid = wi_ism8i_pid();
    if (!$pid) {
        return false;
    }
    if (function_exists('posix_kill') && @posix_kill((int) $pid, 1)) {
        return true;
    }
    $aus = array();
    $rc = 1;
    @exec('kill -HUP ' . (int) $pid . ' 2>&1', $aus, $rc);
    return $rc === 0;
}

/** Lokale IP des LoxBerry. */
function wi_localip()
{
    if (class_exists('LBSystem', false) && method_exists('LBSystem', 'get_localip')) {
        $ip = @LBSystem::get_localip();
        if ($ip) {
            return $ip;
        }
    }
    $out = array();
    @exec("hostname -I 2>/dev/null", $out);
    if ($out) {
        $teile = preg_split('/\s+/', trim($out[0]));
        if ($teile && filter_var($teile[0], FILTER_VALIDATE_IP)) {
            return $teile[0];
        }
    }
    return '127.0.0.1';
}

/** Miniserver aus general.json. Rueckgabe: nr => array(Name, IPAddress). */
function wi_miniservers()
{
    $out = array();
    $f = wi_general_json();
    if (!is_file($f)) {
        return $out;
    }
    $j = @json_decode((string) @file_get_contents($f), true);
    if (!is_array($j) || !isset($j['Miniserver']) || !is_array($j['Miniserver'])) {
        return $out;
    }
    foreach ($j['Miniserver'] as $nr => $ms) {
        $out[(string) $nr] = array(
            'name' => isset($ms['Name']) ? $ms['Name'] : ('Miniserver ' . $nr),
            'ip'   => isset($ms['Ipaddress']) ? $ms['Ipaddress']
                    : (isset($ms['IPAddress']) ? $ms['IPAddress'] : ''),
        );
    }
    return $out;
}

/** UDP-Eingangsport des MQTT-Gateways (Relay-Weg). Beide Schreibweisen pruefen. */
function wi_mqtt_udpinport()
{
    $f = wi_general_json();
    if (!is_file($f)) {
        return 0;
    }
    $j = @json_decode((string) @file_get_contents($f), true);
    if (!is_array($j)) {
        return 0;
    }
    foreach (array('Mqtt', 'mqtt') as $abschnitt) {
        if (!isset($j[$abschnitt]) || !is_array($j[$abschnitt])) {
            continue;
        }
        foreach (array('Udpinport', 'udpinport') as $schluessel) {
            if (!empty($j[$abschnitt][$schluessel])) {
                return (int) $j[$abschnitt][$schluessel];
            }
        }
    }
    return 0;
}

/**
 * Auskunft ueber das MQTT-Gateway: Autostart und Fassung, aus EINEM Lesen.
 *
 * Stand bis 3.0.7 als einzeilige Funktionsdefinition mitten im HTML des
 * Reiters - ein Helfer gehoert in die Bibliothek, nicht in die Ansicht.
 */
function wi_gateway_info()
{
    $f = wi_general_json();
    if (!is_file($f)) {
        return null;
    }
    $j = json_decode((string) @file_get_contents($f), true);
    if (!is_array($j) || !isset($j['Mqtt']) || !is_array($j['Mqtt'])) {
        return null;
    }
    return array(
        'autostart' => gesund_autostart(isset($j['Mqtt']['Gatewayautostart']) ? $j['Mqtt']['Gatewayautostart'] : null),
        'fassung'   => isset($j['Mqtt']['Gatewayversion'])
                       ? (int) $j['Mqtt']['Gatewayversion'] : 0,
    );
}

/** Adresse des MQTT-Brokers, nur zur Anzeige, ohne Kennwort. */
function wi_mqtt_broker()
{
    $f = wi_general_json();
    if (!is_file($f)) {
        return '';
    }
    $j = @json_decode((string) @file_get_contents($f), true);
    if (!is_array($j)) {
        return '';
    }
    foreach (array('Mqtt', 'mqtt') as $a) {
        if (isset($j[$a]['Brokerhost'])) {
            $port = isset($j[$a]['Brokerport']) ? $j[$a]['Brokerport'] : 1883;
            return $j[$a]['Brokerhost'] . ':' . $port;
        }
        if (isset($j[$a]['brokerhost'])) {
            $port = isset($j[$a]['brokerport']) ? $j[$a]['brokerport'] : 1883;
            return $j[$a]['brokerhost'] . ':' . $port;
        }
    }
    return '';
}

/**
 * Pfad der general.json - oder '' ohne Wurzel.
 *
 * Bis 3.1.4 stand an vier Stellen wi_paths()['home'] . '/config/system/...';
 * ohne Wurzel war das /config/system/general.json, ein Pfad ab der
 * Laufwerkswurzel (Muster 2 der Nachlese, Fall P5).
 */
function wi_general_json()
{
    $h = wi_paths()['home'];
    return $h !== '' ? $h . '/config/system/general.json' : '';
}

/* ==================================================================
 * Rueckfrage beim Broker und Abraeumen am Broker (seit 3.1.4)
 *
 * MQTT 3.1.1 von Hand, ohne fremde Bibliothek: CONNECT, PUBLISH (QoS 0),
 * SUBSCRIBE (QoS 0), DISCONNECT. Bauart bw_mqtt_behalten_liste()
 * (Beschattungswaechter 0.9.21). Die Anmeldung nimmt Brokeruser/Brokerpass
 * aus der general.json (Regeln/07, Abschnitt 2); das Kennwort steht nur im
 * CONNECT-Paket, nie in einem Protokoll oder auf einer Kommandozeile.
 * ================================================================== */

/** Zugang zum Broker aus der general.json, oder null. */
function wi_mqtt_zugang()
{
    $f = wi_general_json();
    if ($f === '' || !is_file($f)) {
        return null;
    }
    $d = @json_decode((string) @file_get_contents($f), true);
    if (!is_array($d) || !isset($d['Mqtt']) || !is_array($d['Mqtt'])) {
        return null;
    }
    $m = $d['Mqtt'];
    $hol = function ($k) use ($m) {
        return (isset($m[$k]) && is_scalar($m[$k])) ? (string) $m[$k] : '';
    };
    $host = trim($hol('Brokerhost'));
    if ($host === '' || $host === 'localhost') {
        $host = '127.0.0.1';
    }
    $port = (int) $hol('Brokerport');
    if ($port <= 0 || $port > 65535) {
        $port = 1883;
    }
    return array('host' => $host, 'port' => $port,
                 'user' => $hol('Brokeruser'), 'pass' => $hol('Brokerpass'));
}

/**
 * Eine Sitzung beim Broker: erst $senden (je array(thema, nutzlast, retain)),
 * DANACH die Filter $filter abonnieren und einsammeln, was der Broker als
 * zurueckbehalten liefert. Weil beides in derselben Verbindung nacheinander
 * geschieht, liest das Abonnement den Stand NACH dem Senden - das ist das
 * Nachlesen.
 *
 * Rueckgabe array('lage' => 'ok'|'unbekannt', 'belegt' => array(thema => wert)).
 * 'ok' nur mit CONNACK 0 UND jeder SUBACK-Rueckgabe unter 0x80 (Muster 11
 * der Nachlese): ein Broker, der das Lesen verweigert, schickt danach
 * nichts, und ungeprueft hiesse das "nichts belegt". Belegt ist ein Thema
 * nur am EMPFANGENEN Paket mit Retain-Merkmal und nicht leerer Nutzlast.
 */
function wi_mqtt_sitzung(array $filter, array $senden = array())
{
    $aus = array('lage' => 'unbekannt', 'belegt' => array());
    $z = wi_mqtt_zugang();
    if ($z === null || !$filter) {
        return $aus;
    }
    $errno = 0;
    $errstr = '';
    $s = @stream_socket_client('tcp://' . $z['host'] . ':' . $z['port'], $errno, $errstr, 2);
    if (!$s) {
        return $aus;
    }
    stream_set_timeout($s, 1);
    $zk = function ($t) { return pack('n', strlen($t)) . $t; };
    $laenge = function ($n) {
        $o = '';
        do {
            $b = $n % 128;
            $n = intdiv($n, 128);
            if ($n > 0) { $b |= 128; }
            $o .= chr($b);
        } while ($n > 0);
        return $o;
    };
    $lies = function ($n) use ($s) {
        $d = '';
        /* bis 3.1.13 ohne Frist: ein Broker, der ein Paket ankuendigt und nur tropfenweise liefert, hielt den Leser fest. Schweigt er ganz, greift schon stream_set_timeout(). */
        $lies_bis = microtime(true) + 5.0;
        while (strlen($d) < $n) {
            if (microtime(true) >= $lies_bis) { return null; }
            $t = @fread($s, $n - strlen($d));
            if ($t === false || $t === '') {
                $meta = stream_get_meta_data($s);
                if (!empty($meta['timed_out']) || !empty($meta['eof']) || feof($s)) { return null; }
                continue;
            }
            $d .= $t;
        }
        return $d;
    };
    $paket = function () use ($lies) {
        $k = $lies(1);
        if ($k === null) { return null; }
        $n = 0;
        $mult = 1;
        for ($i = 0; $i < 4; $i++) {
            $b = $lies(1);
            if ($b === null) { return null; }
            $n += (ord($b) & 127) * $mult;
            $mult *= 128;
            if (!(ord($b) & 128)) { break; }
        }
        $r = ($n > 0) ? $lies($n) : '';
        return ($r === null) ? null : array(ord($k), $r);
    };

    $flags = 0x02;                                   // saubere Sitzung
    $nutz = $zk('wolf-leeren-' . getmypid());
    if ($z['user'] !== '') {
        $flags |= 0x80;
        if ($z['pass'] !== '') { $flags |= 0x40; }
    }
    $kopf = $zk('MQTT') . chr(4) . chr($flags) . pack('n', 10);
    if ($z['user'] !== '') {
        $nutz .= $zk($z['user']);
        if ($z['pass'] !== '') { $nutz .= $zk($z['pass']); }
    }
    /* Kette, Bauart B (Durchgang 02.10.2026): Erfolg heisst, das GANZE
     * CONNECT-Paket ist geschrieben - eine kurze Schreibung ist keiner. */
    $wi_con = chr(0x10) . $laenge(strlen($kopf . $nutz)) . $kopf . $nutz;
    if (@fwrite($s, $wi_con) === strlen($wi_con)) {
        $ack = $paket();
        if ($ack !== null && ($ack[0] >> 4) === 2 && strlen($ack[1]) >= 2 && ord($ack[1][1]) === 0) {
            foreach ($senden as $p) {
                $rumpf = $zk((string) $p[0]) . (string) $p[1];
                @fwrite($s, chr(0x30 | (!empty($p[2]) ? 1 : 0)) . $laenge(strlen($rumpf)) . $rumpf);
            }
            $sub = pack('n', 1);
            foreach ($filter as $f) { $sub .= $zk((string) $f) . chr(0); }
            @fwrite($s, chr(0x82) . $laenge(strlen($sub)) . $sub);
            $bestaetigt = false;
            $abgelehnt = false;
            $ende = microtime(true) + 3.0;
            while (microtime(true) < $ende) {
                $pk = $paket();
                if ($pk === null) { break; }
                $art = $pk[0] >> 4;
                if ($art === 9) {
                    $rc = (string) substr($pk[1], 2);
                    if (strlen($rc) !== count($filter)) { $abgelehnt = true; }
                    for ($i = 0; $i < strlen($rc); $i++) {
                        if (ord($rc[$i]) >= 0x80) { $abgelehnt = true; }
                    }
                    if ($abgelehnt) { break; }
                    $bestaetigt = true;
                    // Zurueckbehaltenes kommt unmittelbar nach dem SUBACK.
                    $ende = min($ende, microtime(true) + 1.0);
                } elseif ($art === 3 && strlen($pk[1]) >= 2) {
                    $tl = unpack('n', substr($pk[1], 0, 2));
                    $t = substr($pk[1], 2, $tl[1]);
                    $versatz = 2 + $tl[1] + ((($pk[0] >> 1) & 3) > 0 ? 2 : 0);
                    $wert = (string) substr($pk[1], $versatz);
                    if (($pk[0] & 1) && $wert !== '') {
                        $aus['belegt'][$t] = $wert;
                    }
                }
            }
            if ($bestaetigt && !$abgelehnt) {
                $aus['lage'] = 'ok';
            } else {
                $aus['belegt'] = array();
            }
        }
        @fwrite($s, chr(0xE0) . chr(0));
    }
    fclose($s);
    return $aus;
}

/**
 * O11 (Durchgang 02.10.2026): die festen Themen des Dienstes (ohne Praefix)
 * mit Retain-Merkmal und Sprachschluessel der Bedeutung. Aus dieser Liste
 * entsteht die Themenliste im Reiter MQTT; der Reiter Test vergleicht sie
 * mit den Themen, die bin/wolf_ism8i.pl woertlich sendet.
 */
function wi_mqtt_feste_themen()
{
    return array(
        'online'      => array(1, 'MQTT.B_ONLINE'),
        'zeitstempel' => array(0, 'MQTT.B_ZEIT'),
        'zaehler'     => array(0, 'MQTT.B_ZAEHLER'),
        // Gruppe 5 (3.1.12, Entwurf wo E8): Lebenszeichen in Hausform, im selben Herzschlag, nie retained.
        'status/zaehler' => array(0, 'MQTT.B_ST_ZAEHLER'),
        'status/ok'      => array(0, 'MQTT.B_ST_OK'),
        'status/ts'      => array(0, 'MQTT.B_ST_TS'),
    );
}

/**
 * O6 (Durchgang 02.10.2026, X-3): welche Einstellungen das Zurueckspielen
 * der eigenen Sicherung abweisen wuerde - nur die SCHLUESSEL, nie die Werte.
 * Leer = die Sicherung laesst sich zurueckspielen.
 */
function wi_sicherung_maengel($cfg)
{
    /* 3.1.22: dieselbe Pruefung wie beim Zurueckspielen (sicherung_selbstpruefung() des Moduls) an genau der Datei,
     * die "Einstellungen sichern" liefern wuerde - Einstellungen und Sprachausgabe, Namen, nie Werte, nie ein Token. */
    return sicherung_selbstpruefung(wi_sicherung_beschreibung(), wi_sicherung_daten($cfg), $cfg);
}

/** Die Themen des SG-Moduls (ohne Praefix). Seit 3.1.4 alle fluechtig. */
function wi_sg_mqtt_themen()
{
    return array('sg/lage', 'sg/laden', 'sg/dimmen', 'sg/fenster',
                 'sg/naechster_start', 'sg/naechster_preis', 'sg/ts');
}

/**
 * Alle zurueckbehaltenen Themen der Linie leeren - fuer uninstall/uninstall
 * (bin/wolf_sg.php --mqtt-leeren). Schreibt kein Protokoll, legt nichts an.
 *
 * Geleert wird nur, was die Linie je gesendet haben kann: online, zeitstempel,
 * zaehler, jeder Datenpunkt aller Firmwarefassungen (wi_alle_themen()) und die
 * SG-Themen. Ein fremdes Thema unter demselben Praefix bleibt stehen. Gefragt
 * wird mit EINEM Filter <praefix>/#; geloescht wird am Broker (nicht ueber
 * das Gateway, dessen UDP-Eingang unter Last verwirft - Regeln/07), und in
 * derselben Verbindung wird nachgelesen. Hoechstens drei Runden.
 *
 * Rueckgabe array(rc, zeilen): rc 0 = vom Broker bestaetigt leer,
 * 1 = nicht bestaetigt (nicht zu fragen oder steht noch da).
 */
function wi_mqtt_leeren($cfg)
{
    /* M3 (Durchgang 02.10.2026): ueber das eingestellte UND alle vorgemerkten
     * alten Praefixe. Ein altes Praefix, das der Broker als leer bestaetigt,
     * faellt aus der Liste. */
    $pre = wi_cfg($cfg, 'praefix', 'wolf_ng');
    $rc = 0;
    $zeilen = array();
    foreach (array_values(array_unique(array_merge(array($pre), wi_praefixe_alt()))) as $p) {
        $e = wi_mqtt_leeren_praefix($cfg, $p, array());
        if ($e['lage'] !== 'ok') {
            $rc = 1;
            $zeilen[] = '<WARNING> MQTT: der Broker liess sich nicht befragen (Brokerhost, '
                . 'Brokerport, Zugangsdaten in general.json, Verbindung, Anmeldung oder Abonnement '
                . 'abgelehnt) - unter ' . $p . '/ kann noch Zurueckbehaltenes stehen. Von Hand: '
                . 'mosquitto_pub -r -n -t <thema>';
        } elseif ($e['rest']) {
            $rc = 1;
            $zeilen[] = '<WARNING> MQTT: nach drei Runden stehen noch ' . count($e['rest'])
                . ' zurueckbehaltene Themen im Broker, zum Beispiel ' . $e['rest'][0]
                . '. Von Hand: mosquitto_pub -r -n -t <thema>';
        } else {
            $zeilen[] = '<OK> MQTT: unter ' . $p . '/ steht kein zurueckbehaltenes Thema '
                . 'der Linie mehr im Broker (' . $e['geleert'] . ' geleert, vom Broker bestaetigt).';
            if ($p !== $pre) {
                wi_praefix_vergessen($p);
            }
        }
    }
    return array($rc, $zeilen);
}

/** Alle Themen, die die Linie unter diesem Praefix je gesendet haben kann. */
function wi_mqtt_bekannt($cfg, $pre)
{
    $c = $cfg;
    $c['praefix'] = $pre;
    $bekannt = array();
    foreach (wi_alle_themen($c) as $t) { $bekannt[$t] = true; }
    foreach (wi_sg_mqtt_themen() as $t) { $bekannt[$pre . '/' . $t] = true; }
    return $bekannt;
}

/**
 * M6 (Durchgang 02.10.2026): was die LAUFENDE Konfiguration retained sendet
 * und deshalb beim Aufraeumen stehen bleibt - online und die Zustaende der
 * eingestellten Firmware unter dem eingestellten Praefix. Mit MQTT aus
 * nichts. Rueckgabe: thema => true.
 */
function wi_mqtt_behalten($cfg)
{
    $aus = array();
    if (wi_cfg($cfg, 'mqtt', '0') !== '1') {
        return $aus;
    }
    $pre = wi_cfg($cfg, 'praefix', 'wolf_ng');
    $aus[$pre . '/online'] = true;
    foreach (wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8')) as $d) {
        if (strpos($d['io'], 'Out') === false || in_array($d['dpt'], array('DPT_TimeOfDay', 'DPT_Date'), true)) {
            continue;
        }
        if (wi_ist_zustand($d['dpt'], $d['io'])) {
            $aus[wi_topic_pre($pre, $d)] = true;
        }
    }
    return $aus;
}

/**
 * Zurueckbehaltene Themen der Linie unter EINEM Praefix am Broker leeren, mit
 * Nachlesen in derselben Verbindung, hoechstens drei Runden. $behalten nennt
 * Themen, die stehen bleiben (M6). Rueckgabe array('lage', 'geleert', 'rest').
 */
function wi_mqtt_leeren_praefix($cfg, $pre, $behalten)
{
    $bekannt = wi_mqtt_bekannt($cfg, $pre);
    $filter = array($pre . '/#');
    $senden = array();
    $geleert = 0;
    $rest = array();
    for ($runde = 1; $runde <= 3; $runde++) {
        $f = wi_mqtt_sitzung($filter, $senden);
        if ($f['lage'] !== 'ok') {
            return array('lage' => 'unbekannt', 'geleert' => $geleert, 'rest' => array());
        }
        $rest = array();
        foreach (array_keys($f['belegt']) as $t) {
            if (isset($bekannt[$t]) && !isset($behalten[$t])) { $rest[] = $t; }
        }
        if (!$rest) {
            return array('lage' => 'ok', 'geleert' => $geleert, 'rest' => array());
        }
        $senden = array();
        foreach ($rest as $t) { $senden[] = array($t, '', true); }
        $geleert += ($runde === 1) ? count($rest) : 0;
    }
    return array('lage' => 'ok', 'geleert' => $geleert, 'rest' => $rest);
}

/**
 * Gehoert die PID diesem Skript? ARGUMENTWEISE ueber /proc/<pid>/cmdline.
 *
 * Ein Treffer hat genau eine dieser Formen, und der Prozess gehoert dem
 * Dienstbenutzer (loxberry, wo es ihn nicht gibt der eigene):
 *   <bash|sh|dash|perl> <skript>        Start ueber den Shebang
 *   perl -X <skript>                    so startet der Watchdog das Modul
 * <skript> ist zeichengenau der erwartete Pfad (relativ gestartet gegen
 * /proc/<pid>/cwd aufgeloest, zusaetzlich ueber realpath verglichen). Ein
 * weiteres Argument ist ein Einmallauf, kein Dienst.
 *
 * Bis 3.1.4 genuegte "Interpreter vorn und der Pfad IRGENDWO unter den
 * Argumenten": ein "perl -e '...' <modulpfad>" galt als Dienst, der Reiter
 * Test meldete ihn als laufend, und stop beendete ihn (Faelle W4, W5,
 * Pruefung-WOLF-ISM-NG-3.1.4). Bauart wie tb_ist_dienst() (Spotpreis-Tibber
 * 0.9.19) und ist_dienst() in bin/wolf_server.
 */
function wi_dienst_uid()
{
    if (function_exists('posix_getpwnam')) {
        $pw = @posix_getpwnam('loxberry');
        if (is_array($pw) && isset($pw['uid'])) {
            return (int) $pw['uid'];
        }
    }
    return function_exists('posix_geteuid') ? (int) posix_geteuid() : (int) getmyuid();
}

function wi_ist_prozess($pid, $skript)
{
    $pid = (int) $pid;
    $roh = @file_get_contents('/proc/' . $pid . '/cmdline');
    if ($roh === false || $roh === '') {
        return false;
    }
    if (@fileowner('/proc/' . $pid) !== wi_dienst_uid()) {
        return false;
    }
    $args = explode("\0", rtrim($roh, "\0"));
    $interp = basename($args[0]);
    $pfad = null;
    if (count($args) === 2 && in_array($interp, array('bash', 'sh', 'dash', 'perl'), true)) {
        $pfad = $args[1];
    } elseif (count($args) === 3 && $interp === 'perl' && $args[1] === '-X') {
        $pfad = $args[2];
    }
    if ($pfad === null || $pfad === '') {
        return false;
    }
    if ($pfad[0] !== '/') {
        $wd = @readlink('/proc/' . $pid . '/cwd');
        if ($wd === false) {
            return false;
        }
        $pfad = preg_replace('/ \(deleted\)$/', '', $wd) . '/' . $pfad;
    }
    if ($pfad === $skript) {
        return true;
    }
    $a = @realpath($pfad);
    $b = @realpath($skript);
    return $a !== false && $b !== false && $a === $b;
}

/** Erste PID, die zu diesem Skript gehoert - 0 wenn keine. */
function wi_pid_von($skript)
{
    // Ohne /proc gibt es hier nichts zu suchen. Die Pruefung spart eine
    // Warnung je Aufruf; das @ haelt einen eigenen Fehler-Aufnehmer nicht auf.
    if (!is_dir('/proc')) {
        return 0;
    }
    foreach ((array) @scandir('/proc') as $e) {
        if (preg_match('/^[0-9]+\z/', (string) $e) === 1 && wi_ist_prozess((int) $e, $skript)) {
            return (int) $e;
        }
    }
    return 0;
}

/**
 * Laeuft der Server? Rueckgabe: PID des Watchdogs oder 0.
 *
 * Bis 2.5.0 stand hier "pgrep -o -f wolf_watchdog". Das durchsucht die ganze
 * Befehlszeile jedes Prozesses und trifft damit auch einen Editor, in dem die
 * Datei offen ist, oder ein zweites Exemplar des Plugins. "ps -C" und
 * "killall" waeren keine Alternative: die vergleichen den comm-Namen, der bei
 * einem Skript mit Shebang "bash" bzw. "perl" lautet - die finden gar nichts.
 */
function wi_server_pid()
{
    return wi_pid_von(wi_paths()['bindir'] . '/wolf_watchdog.sh');
}

/** Laeuft das Auswertungsmodul selbst? */
function wi_ism8i_pid()
{
    return wi_pid_von(wi_paths()['bindir'] . '/wolf_ism8i.pl');
}

/** Ein Alter in Sekunden als lesbarer Satzteil. */
function wi_alter_text($s)
{
    if ($s < 0) {
        return wi_t('ALTER.UNBEKANNT');
    }
    if ($s < 90) {
        return sprintf(wi_t('ALTER.SEK'), (int) $s);
    }
    if ($s < 5400) {
        return sprintf(wi_t('ALTER.MIN'), (int) round($s / 60));
    }
    return sprintf(wi_t('ALTER.STD'), (int) round($s / 3600));
}

/**
 * Eine geaenderte Konfiguration vom Dienst uebernehmen lassen (V16).
 *
 * Bis 3.0.8 loeste JEDE Aenderung einen vollstaendigen Neustart aus - dabei
 * bricht die TCP-Verbindung zum ISM8 ab, und bis das Geraet neu verbindet und
 * wieder sendet, steht in Loxone der alte Wert. Ein Neustart ist nur noch
 * noetig, wenn sich ein Port aendert oder wenn ueberhaupt nichts laeuft.
 */
function wi_dienst_uebernehmen($neu, $vorher)
{
    if (wi_cfg($neu, 'enable', '0') !== '1') {
        if (wi_ansage_stand_datei() !== '') {     // ausgeschaltet: Stoerung und Ausfall gelten beim Einschalten wieder als neu
            meld_merker_schreiben(wi_ansage_stand_datei(), json_encode(array_diff_key(wi_ansage_stand_lesen(), array('stoerung' => 1, 'ausfall' => 1))), 0600);
        }
        return trim(wi_server('stop'));
    }
    $pid = wi_ism8i_pid();
    if (!$pid || !is_array($vorher)) {
        return trim(wi_server('restart'));
    }
    foreach (array('ism8i_port', 'input_port', 'multicast_port') as $k) {
        if (wi_cfg($vorher, $k, '') !== wi_cfg($neu, $k, '')) {
            return trim(wi_server('restart'));
        }
    }
    // SIGHUP ist 1 - die Konstante gibt es nur mit der Erweiterung pcntl, und
    // die ist auf einem LoxBerry nicht garantiert geladen.
    if (function_exists('posix_kill') && @posix_kill((int) $pid, 1)) {
        return wi_t('MELDUNG.UEBERNOMMEN');
    }
    $aus = array();
    $rc = 1;
    @exec('kill -HUP ' . (int) $pid . ' 2>&1', $aus, $rc);
    if ($rc === 0) {
        return wi_t('MELDUNG.UEBERNOMMEN');
    }
    return trim(wi_server('restart'));
}

/** wolf_server start|stop|restart|status aufrufen. */
function wi_server($aktion)
{
    if (!in_array($aktion, array('start', 'stop', 'restart', 'status'), true)) {
        return '';
    }
    /* Aus einem ausgepackten Archiv wird nichts gestartet oder angehalten
     * (Muster 3 der Nachlese, Fall P6): bindir zeigte dann auf das Archiv. */
    if ($aktion !== 'status' && wi_paths()['home'] === '') {
        return wi_t('UPGRADE.ARCHIV');
    }
    $skript = wi_paths()['bindir'] . '/wolf_server';
    if (!is_file($skript)) {
        return 'wolf_server nicht gefunden: ' . $skript;
    }
    $out = array();
    @exec(escapeshellarg($skript) . ' ' . $aktion . ' 2>&1', $out);
    return implode("\n", $out);
}

/** Logdatei-Kandidaten (LoxBerry legt je nach Version unterschiedlich ab). */
function wi_log_file($name = 'server')
{
    $c = glob(wi_paths()['logdir'] . '/' . $name . '*.log');
    if (!$c) {
        return '';
    }
    usort($c, function ($a, $b) { return filemtime($b) - filemtime($a); });
    return $c[0];
}

/** Die letzten N Zeilen einer Datei, neueste zuerst. */
/**
 * Die letzten $max Zeilen einer Datei, neueste zuerst.
 *
 * Bis 2.5.1 wurde die ganze Datei mit file_get_contents() eingelesen. Mit
 * eingeschalteter Datenpunkt-Protokollierung (dp_log = 1) waechst sie
 * schnell - der Hinweis auf den Speicher war berechtigt.
 *
 * Der vorgeschlagene Weg ueber exec("tail") ist aber der langsamste der
 * drei. An einer Datei an der Rotationsgrenze gemessen, PHP 7.4 und 8.1:
 *
 *   ganz einlesen            rund 0,3 ms   Spitze rund 1,4 MB
 *   exec("tail -n 300")      rund 1,9 ms   Spitze rund  75 kB
 *   rueckwaerts mit fseek    rund 0,05 ms  Spitze rund 125 kB
 *
 * Ein Prozessstart kostet mehr, als das Einlesen je gespart hat - und er
 * braucht eine Shell, die man wieder absichern muesste.
 */
function wi_log_tail($file, $max = 300, $block = 8192)
{
    if ($file === '' || !is_file($file)) {
        return array();
    }
    $fp = @fopen($file, 'rb');
    if ($fp === false) {
        return array();
    }
    fseek($fp, 0, SEEK_END);
    $pos = ftell($fp);
    $puffer = '';
    $lines = array();
    while ($pos > 0 && count($lines) <= $max) {
        $lese = (int) min($block, $pos);
        $pos -= $lese;
        fseek($fp, $pos, SEEK_SET);
        $puffer = fread($fp, $lese) . $puffer;
        $lines = preg_split('/\R/', $puffer);
    }
    fclose($fp);
    $lines = array_values(array_filter(array_map('rtrim', $lines),
        function ($l) { return trim($l) !== ''; }));
    return array_slice(array_reverse($lines), 0, $max);
}

/* ==================================================================
 * Loxone-Vorlagen
 *
 * Nachbau der drei Bausteine aus LoxBerry::LoxoneTemplateBuilder
 * (VirtualInUdp, VirtualInHttp, VirtualOut). Das Perl-Modul steht in PHP
 * nicht zur Verfuegung; erzeugt wird deshalb exakt dieselbe Zeichenfolge,
 * einschliesslich Zeilenende CRLF, Tabulator vor den Kindelementen und der
 * Reihenfolge der Attribute.
 *
 * Ein Unterschied ist beabsichtigt: Die Perl-Fassung ruft auf ihre eigene
 * Ausgabe noch einmal decode_entities() auf, macht die Maskierung also
 * wieder rueckgaengig. Enthielte ein Datenpunktname ein & oder ein
 * Anfuehrungszeichen, waere die Datei kaputt. Hier bleibt die Maskierung
 * stehen. In allen fuenf mitgelieferten Datenpunkttabellen kommt kein
 * solches Zeichen vor, die Ausgabe ist daher Byte fuer Byte gleich.
 * ================================================================== */

/** Attributwert maskieren. */
function wi_x($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * Virtueller UDP-Eingang.
 * $cmds: Liste aus array('title' => ..., 'check' => ..., 'comment' => ...)
 */
/**
 * Grenzen, Einheit und Art eines Befehls aus dem KNX-Datenpunkttyp.
 *
 * Bis 3.0.7 stand in JEDEM Befehl MinVal="-2147483647" MaxVal="2147483647".
 * Loxone zieht daraus die Reglergrenzen und die Plausibilitaetspruefung; wer
 * alles offen laesst, verschenkt beides. Bei einem Schreibbefehl ist das mehr
 * als Kosmetik - ein Schieberegler fuer eine Warmwasser-Solltemperatur reichte
 * damit von minus zwei Milliarden bis plus zwei Milliarden.
 *
 * HERKUNFT DER ZAHLEN, und das gehoert dazu: die Bereiche der Aufzaehlungen
 * (HVACMode 0..4, DHWMode 0..4, HVACContrMode 0..15, Scaling 0..100,
 * Ucount 0..255 bzw. 0..65535) stammen AUS DEM EIGENEN CODE - aus den
 * Wertetabellen und Masken in getCsvResult() von bin/wolf_ism8i.pl. Die
 * Bereiche der Messgroessen (Temperatur, Druck, Leistung, Durchfluss) sind
 * dagegen fuer eine Heizungsanlage ABGELEITET, nicht am Geraet gemessen. Sie
 * sind bewusst weit gefasst, damit kein echter Wert abgeschnitten wird.
 */
function wi_grenzen($dpt, $einheit)
{
    $e = ($einheit !== '' && $einheit !== '-') ? $einheit : '';
    // dpt => array(MinVal, MaxVal, Nachkommastellen im Unit, analog)
    $t = array(
        'DPT_Switch'             => array(0, 1, 0, false),
        'DPT_Bool'               => array(0, 1, 0, false),
        'DPT_Enable'             => array(0, 1, 0, false),
        'DPT_OpenClose'          => array(0, 1, 0, false),
        'DPT_Scaling'            => array(0, 100, 0, true),
        'DPT_Value_1_Ucount'     => array(0, 255, 0, true),
        'DPT_Value_2_Ucount'     => array(0, 65535, 0, true),
        'DPT_Value_Temp'         => array(-60, 250, 1, true),
        'DPT_Value_Tempd'        => array(-100, 100, 1, true),
        // Welle Bild 20 (3.1.11, E9, Festlegung des Hausherrn 18.10.2026): bis 3.1.10 -10000..10000 - der
        // Dienst liefert Pa (1,5 bar = 150000 Pa), Loxone machte aus jedem Wert ueber MaxVal 0. Wirkt nur bei
        // einem Neuimport der Eingangsvorlage; bestehende Importe: Max am Befehl von Hand.
        'DPT_Value_Pres'         => array(-670000, 670000, 1, true),
        'DPT_Power'              => array(-100, 1000, 1, true),
        'DPT_Value_Volume_Flow'  => array(0, 65535, 1, true),
        'DPT_FlowRate_m3/h'      => array(0, 1000, 2, true),
        'DPT_ActiveEnergy'       => array(0, 2147483647, 0, true),
        'DPT_ActiveEnergy_kWh'   => array(0, 2147483647, 0, true),
        'DPT_HVACMode'           => array(0, 4, 0, true),
        'DPT_DHWMode'            => array(0, 4, 0, true),
        'DPT_HVACContrMode'      => array(0, 15, 0, true),
    );
    if (!isset($t[$dpt])) {
        // Ein unbekannter Typ bekommt KEINE erfundenen Grenzen.
        return array('', '', '', true);
    }
    list($min, $max, $stellen, $analog) = $t[$dpt];
    $platz = $stellen > 0 ? '<v.' . $stellen . '>' : '<v>';
    $unit = $e !== '' ? ($platz . ' ' . $e) : $platz;
    return array((string) $min, (string) $max, $unit, $analog);
}

/**
 * O12 (Durchgang 02.10.2026): der Wertplatzhalter eines ANALOGEN
 * Ausgangsbefehls, aus denselben Nachkommastellen wie die Einheit in
 * wi_grenzen(): <v.1> bei einer Nachkommastelle (Temperaturen, Korrektur
 * und Sparfaktor in 0,5-K-Schritten), <v.2> bei zweien, sonst <v>.
 * Bis 3.1.5 stand in tcp_out "\v" - die Befehlserkennung virtueller
 * EINGAENGE, die Loxone in einem Ausgang nicht ersetzt; der Dienst wies den
 * Text ab (Bericht oberflaeche, O12). mqtt_out schrieb <v.0> und schnitt
 * damit die 0,5-K-Schritte ab.
 * Welle Bild 20 (3.1.11, E12): ganzzahlige Befehle (Betriebsarten, Prozent,
 * Zaehler) bekommen <v.0> statt des blanken <v> - der Dienst nimmt
 * Betriebsarten nur als ganze Zahl ("^\d+$"), und was Loxone fuer <v>
 * schickt, ist nicht gemessen. Wirkt nur bei einem Neuimport.
 */
function wi_platzhalter($dpt)
{
    $g = array('DPT_Value_Temp' => 1, 'DPT_Value_Tempd' => 1, 'DPT_Value_Pres' => 1,
               'DPT_Power' => 1, 'DPT_Value_Volume_Flow' => 1, 'DPT_FlowRate_m3/h' => 2);
    return isset($g[$dpt]) ? '<v.' . $g[$dpt] . '>' : '<v.0>';
}

/** Ein Attribut nur schreiben, wenn es einen Wert hat. */
function wi_attr($name, $wert)
{
    return $wert === '' ? '' : ($name . '="' . wi_x($wert) . '" ');
}

/** Das Kindelement <Info>, erstes Element jeder Ausfuhr aus Loxone Config. */
function wi_xml_info($art)
{
    // templateType: 1 = UDP-Eingang, 2 = HTTP-Eingang, 3 = Ausgang.
    return "\t" . '<Info templateType="' . (int) $art . '" minVersion="17010727"/>' . "\r\n";
}

function wi_xml_virtual_in_udp($kopf, $cmds)
{
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualInUdp ';
    $o .= 'HintText="" ';
    $o .= 'Title="' . wi_x($kopf['title']) . '" ';
    $o .= 'Comment="' . wi_x(isset($kopf['comment']) ? $kopf['comment'] : '') . '" ';
    $o .= 'Address="' . wi_x(isset($kopf['address']) ? $kopf['address'] : '') . '" ';
    $o .= 'Port="' . wi_x(isset($kopf['port']) ? $kopf['port'] : '') . '"';
    $o .= '>' . $crlf;
    $o .= wi_xml_info(1);
    foreach ($cmds as $c) {
        $o .= "\t" . '<VirtualInUdpCmd ';
        $o .= 'Title="' . wi_x($c['title']) . '" ';
        $o .= 'Comment="' . wi_x(isset($c['comment']) ? $c['comment'] : '') . '" ';
        $o .= 'Address="" ';
        $o .= 'Check="' . wi_x(isset($c['check']) ? $c['check'] : '') . '" ';
        $o .= 'Signed="true" ';
        $o .= 'Analog="' . (isset($c['analog']) && !$c['analog'] ? 'false' : 'true') . '" ';
        $o .= 'SourceValLow="0" ';
        $o .= 'DestValLow="0" ';
        $o .= 'SourceValHigh="100" ';
        $o .= 'DestValHigh="100" ';
        $o .= 'DefVal="0" ';
        $o .= wi_attr('MinVal', isset($c['min']) ? $c['min'] : '');
        $o .= wi_attr('MaxVal', isset($c['max']) ? $c['max'] : '');
        $o .= wi_attr('Unit', isset($c['unit']) ? $c['unit'] : '');
        $o .= 'HintText=""';
        $o .= '/>' . $crlf;
    }
    $o .= '</VirtualInUdp>' . $crlf;
    return $o;
}

/** Virtueller HTTP-Eingang (dient hier nur als Traeger der MQTT-Themennamen). */
function wi_xml_virtual_in_http($kopf, $cmds)
{
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualInHttp ';
    $o .= 'HintText="" ';
    $o .= 'Title="' . wi_x($kopf['title']) . '" ';
    $o .= 'Comment="' . wi_x(isset($kopf['comment']) ? $kopf['comment'] : '') . '" ';
    $o .= 'Address="' . wi_x(isset($kopf['address']) ? $kopf['address'] : '') . '" ';
    $o .= 'PollingTime="' . wi_x(isset($kopf['polling']) ? $kopf['polling'] : '60') . '"';
    $o .= '>' . $crlf;
    $o .= wi_xml_info(2);
    foreach ($cmds as $c) {
        $o .= "\t" . '<VirtualInHttpCmd ';
        $o .= 'Title="' . wi_x($c['title']) . '" ';
        $o .= 'Comment="' . wi_x(isset($c['comment']) ? $c['comment'] : '') . '" ';
        $o .= 'Check="' . wi_x(isset($c['check']) ? $c['check'] : ' ') . '" ';
        $o .= 'Signed="true" ';
        $o .= 'Analog="' . (isset($c['analog']) && !$c['analog'] ? 'false' : 'true') . '" ';
        $o .= 'SourceValLow="0" ';
        $o .= 'DestValLow="0" ';
        $o .= 'SourceValHigh="100" ';
        $o .= 'DestValHigh="100" ';
        $o .= 'DefVal="0" ';
        $o .= wi_attr('MinVal', isset($c['min']) ? $c['min'] : '');
        $o .= wi_attr('MaxVal', isset($c['max']) ? $c['max'] : '');
        $o .= wi_attr('Unit', isset($c['unit']) ? $c['unit'] : '');
        $o .= 'HintText=""';
        $o .= '/>' . $crlf;
    }
    $o .= '</VirtualInHttp>' . $crlf;
    return $o;
}

/** Virtueller Ausgang. */
function wi_xml_virtual_out($kopf, $cmds)
{
    $crlf = "\r\n";
    $o = '<?xml version="1.0" encoding="utf-8"?>' . $crlf;
    $o .= '<VirtualOut ';
    $o .= 'HintText="" ';
    $o .= 'Title="' . wi_x($kopf['title']) . '" ';
    $o .= 'Comment="' . wi_x(isset($kopf['comment']) ? $kopf['comment'] : '') . '" ';
    $o .= 'Address="' . wi_x(isset($kopf['address']) ? $kopf['address'] : '') . '" ';
    $o .= 'CmdInit="" ';
    $o .= 'CloseAfterSend="true" ';
    $o .= 'CmdSep=";"';
    $o .= '>' . $crlf;
    $o .= wi_xml_info(3);
    // Kein ID-Attribut mehr: in keiner der drei Ausfuhren aus Loxone Config
    // steht eines. Die Reihenfolge der Attribute ist die gemessene -
    // CmdOffMethod folgt unmittelbar auf CmdOnMethod, CmdAnswer steht vor
    // Analog, und HintText schliesst ab.
    foreach ($cmds as $c) {
        $analog = !(isset($c['analog']) && !$c['analog']);
        $o .= "\t" . '<VirtualOutCmd ';
        $o .= 'Title="' . wi_x($c['title']) . '" ';
        $o .= 'Comment="' . wi_x(isset($c['comment']) ? $c['comment'] : '') . '" ';
        $o .= 'CmdOnMethod="' . strtoupper(isset($c['method']) ? $c['method'] : 'GET') . '" ';
        $o .= 'CmdOffMethod="GET" ';
        $o .= 'CmdOn="' . wi_x(isset($c['on']) ? $c['on'] : '') . '" ';
        $o .= 'CmdOnHTTP="" ';
        $o .= 'CmdOnPost="" ';
        $o .= 'CmdOff="' . wi_x(isset($c['off']) ? $c['off'] : '') . '" ';
        $o .= 'CmdOffHTTP="" ';
        $o .= 'CmdOffPost="" ';
        $o .= 'CmdAnswer="" ';
        $o .= 'Analog="' . ($analog ? 'true' : 'false') . '" ';
        $o .= 'Repeat="0" ';
        $o .= 'RepeatRate="0" ';
        if ($analog) {
            // Nur der ANALOGE Befehl traegt diese vier - gemessen an
            // VQU_Govee UDP-Ausgang_Test.xml, wo der digitale sie nicht hat.
            $o .= 'SourceValLow="0" ';
            $o .= 'DestValLow="0" ';
            $o .= 'SourceValHigh="100" ';
            $o .= 'DestValHigh="100" ';
        }
        $o .= 'HintText=""';
        $o .= '/>' . $crlf;
    }
    $o .= '</VirtualOut>' . $crlf;
    return $o;
}

/**
 * Die vier Vorlagen erzeugen.
 * $art: udp_in | tcp_out | mqtt_in | mqtt_out
 * $geraete: Liste der ausgewaehlten Geraetenamen
 * $nurgesehen: null = alle Datenpunkte des Geraets; sonst ein Feld
 *   id => true aus wi_gesehen(). Dann kommen NUR die Datenpunkte in die
 *   Vorlage, fuer die schon einmal ein Telegramm kam (V2). Aus 267 Zeilen
 *   wird damit die tatsaechliche Anlage - und ein virtueller Eingang, der
 *   nie einen Wert bekommt, sieht in Loxone genauso aus wie einer mit 0.
 * Rueckgabe: array(dateiname, inhalt, anzahl)
 *
 * Die Zahl der Befehle kommt mit zurueck, damit der Aufrufer eine LEERE
 * Vorlage abweisen kann. Bis 3.0.7 wurde sie ausgeliefert: wohlgeformt,
 * ohne einen einzigen Befehl, ohne jede Meldung. Ausgeloest hat das ein
 * Geraet, das die eingestellte Firmware nicht kennt, oder ein rein
 * lesendes Geraet bei einer Ausgangsvorlage (Solarmodul und Kaskadenmodul
 * haben keinen einzigen In-Datenpunkt).
 */
function wi_vorlage($art, $cfg, $geraete, $nurgesehen = null)
{
    $dps = wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8'));
    $ip = wi_localip();
    // Welle Bild 20 (3.1.11, E15): Kommentar des Behaelters aus der Sprachdatei, ohne Datum (wie die
    // Vorlagen im LoxBerry-Plugins Musterprojekt; bis 3.1.10 fest deutsch mit dem Tag der Erzeugung).
    $fuss = wi_t('LOXONE.VORLAGE_KOMMENTAR');

    $gewaehlt = function ($d) use ($geraete, $nurgesehen) {
        if (!in_array($d['geraet'], $geraete, true)) {
            return false;
        }
        return $nurgesehen === null || isset($nurgesehen[$d['id']]);
    };

    // Uhrzeit und Datum taugen auch im UDP-Weg nicht als Analogwert. Die
    // MQTT-Vorlage filtert sie seit jeher, die UDP-Vorlage nahm sie bis
    // 3.0.8 mit - in Firmware 1.9 acht Befehle, die nur eine KNX-Rohzahl
    // liefern. Gefunden von der Vorlagenpruefung ueber die fehlende Einheit.
    $zeit_typen = array('DPT_TimeOfDay', 'DPT_Date');

    if ($art === 'udp_in') {
        $cmds = array(
            array('title' => 'Online', 'check' => 'online;\\v',
                  'min' => '0', 'max' => '1', 'unit' => '<v>', 'analog' => false),
            // V3: Lebenszeichen. Ohne einen Wert, der sich zuverlaessig
            // aendert, laesst sich ein toter Dienst nicht von einer ruhigen
            // Heizung unterscheiden.
            array('title' => 'Zähler (Lebenszeichen)', 'check' => 'zaehler;\\v',
                  'min' => '0', 'max' => '999', 'unit' => '<v>', 'analog' => true),
            array('title' => 'Zeitstempel', 'check' => 'zeitstempel;\\v',
                  'min' => '0', 'max' => '2147483647', 'unit' => '<v>', 'analog' => true),
        );
        foreach ($dps as $d) {
            if (strpos($d['io'], 'Out') === false || !$gewaehlt($d)) {
                continue;
            }
            if (in_array($d['dpt'], $zeit_typen, true)) {
                continue;
            }
            list($min, $max, $unit, $analog) = wi_grenzen($d['dpt'], $d['einheit']);
            $cmds[] = array(
                'title' => $d['geraet'] . ' ' . $d['name'],
                'check' => sprintf('%03d', $d['id']) . ';\\v',
                'min' => $min, 'max' => $max, 'unit' => $unit, 'analog' => $analog,
            );
        }
        return array('wolf_udp_input.xml', wi_xml_virtual_in_udp(array(
            'title'   => 'Wolf ISM8',
            'address' => $ip,
            'port'    => wi_cfg($cfg, 'multicast_port', '35353'),
            'comment' => $fuss,
        ), $cmds), count($cmds));
    }

    if ($art === 'tcp_out') {
        $cmds = array();
        foreach ($dps as $d) {
            if (strpos($d['io'], 'In') === false || !$gewaehlt($d)) {
                continue;
            }
            // Uhrzeit und Datum gehoeren auch hier nicht hin. Der Filter stand
            // bis 3.0.10 nur in den beiden EINGANGS-Zweigen; die Ausgangs-
            // vorlagen trugen je acht analoge Befehle fuer DPT_TimeOfDay und
            // DPT_Date, die der Dienst nie annehmen kann (to_pdt_time verlangt
            // HH:MM:SS, to_pdt_date TT.MM.JJJJ - ein analoger Loxone-Befehl
            // schickt eine Dezimalzahl). Jede Betaetigung erzeugte nur eine
            // Fehlerzeile im Protokoll.
            if (in_array($d['dpt'], $zeit_typen, true)) {
                continue;
            }
            list($min, $max, $unit, $analog) = wi_grenzen($d['dpt'], $d['einheit']);
            $nr = sprintf('%03d', $d['id']);
            // Ein DIGITALER Befehl braucht beide Nutzlasten. Bis 3.0.10 blieb
            // CmdOff bei allen 71 Befehlen leer, weil kein Zweig 'off' setzte:
            // die Schalt-Datenpunkte liessen sich einschalten und nicht wieder
            // aus. <v.0> taugt dort ohnehin nicht - parseInput nimmt 0, 1,
            // true und false, keine Dezimalzahl.
            $cmds[] = $analog
                ? array(
                    'title'  => $d['geraet'] . ' ' . $d['name'] . ' setzen',
                    'method' => 'get',
                    'on'     => $nr . ';' . wi_platzhalter($d['dpt']),
                    'analog' => true,
                  )
                : array(
                    'title'  => $d['geraet'] . ' ' . $d['name'] . ' setzen',
                    'method' => 'get',
                    'on'     => $nr . ';1',
                    'off'    => $nr . ';0',
                    'analog' => false,
                  );
        }
        return array('wolf_output.xml', wi_xml_virtual_out(array(
            'title'   => 'Wolf ISM8',
            'address' => 'tcp://' . $ip . ':' . wi_cfg($cfg, 'input_port', '12005'),
            'comment' => $fuss,
        ), $cmds), count($cmds));
    }

    if ($art === 'mqtt_in') {
        $pre = wi_cfg($cfg, 'praefix', 'wolf_ng');
        $cmds = array(
            array('title' => $pre . '_online',
                  'comment' => wi_t('LOXONE.K_ONLINE'),
                  'check' => ' ', 'min' => '0', 'max' => '1',
                  'unit' => '<v>', 'analog' => false),
            array('title' => $pre . '_zaehler',
                  'comment' => wi_t('LOXONE.K_ZAEHLER'),
                  'check' => ' ', 'min' => '0', 'max' => '999',
                  'unit' => '<v>', 'analog' => true),
            array('title' => $pre . '_zeitstempel',
                  'comment' => wi_t('LOXONE.K_ZEIT'),
                  'check' => ' ', 'min' => '0', 'max' => '2147483647',
                  'unit' => '<v>', 'analog' => true),
        );
        foreach ($dps as $d) {
            if (strpos($d['io'], 'Out') === false || !$gewaehlt($d)) {
                continue;
            }
            if (in_array($d['dpt'], $zeit_typen, true)) {
                continue;   // Datum und Uhrzeit taugen nicht als Analogwert
            }
            list($min, $max, $unit, $analog) = wi_grenzen($d['dpt'], $d['einheit']);
            $cmds[] = array(
                'title'   => str_replace('/', '_', wi_topic($d)),
                'comment' => $d['geraet'] . ' ' . $d['name'],
                'check'   => ' ',
                'min' => $min, 'max' => $max, 'unit' => $unit, 'analog' => $analog,
            );
        }
        // Der Online-Befehl zaehlt nicht als Datenpunkt.
        return array('wolf_mqtt_input.xml', wi_xml_virtual_in_http(array(
            'title'   => 'Wolf ISM8 MQTT',
            'address' => 'http://localhost',
            'polling' => '604800',
            'comment' => $fuss,
        ), $cmds), count($cmds) - 3);
    }

    if ($art === 'mqtt_out') {
        $port = wi_mqtt_udpinport();
        $cmds = array();
        foreach ($dps as $d) {
            if (strpos($d['io'], 'In') === false || !$gewaehlt($d)) {
                continue;
            }
            // Derselbe Zeitfilter wie im Eingangszweig - siehe tcp_out.
            if (in_array($d['dpt'], $zeit_typen, true)) {
                continue;
            }
            $thema = wi_topic($d);
            list($min, $max, $unit, $analog) = wi_grenzen($d['dpt'], $d['einheit']);
            // Der Titel traegt den Zusatz "setzen". Ohne ihn hiess der
            // Ausgangsbefehl genauso wie der virtuelle Eingang desselben
            // Datenpunkts - 63 Titelpaare, und das MQTT-Gateway spricht seine
            // Objekte ueber den Namen an. Die Adresse steht im CmdOn und
            // bleibt davon unberuehrt.
            $titel = str_replace('/', '_', $thema) . '_setzen';
            $cmds[] = $analog
                ? array(
                    // O12: Platzhalter je Typ (wi_platzhalter): <v.1>/<v.2> bei Nachkommastellen,
                    // seit 3.1.11 (E12) <v.0> an ganzzahligen Befehlen statt <v>.
                    // M5 (Durchgang 02.10.2026): publish statt retain. Der
                    // Befehl lag bis 3.1.5 retained auf DEMSELBEN Thema, auf
                    // dem der Dienst den Istwert meldet; nach einem Neustart
                    // von Gateway oder Miniserver las Loxone den einst
                    // befohlenen Wert als aktuellen (Bericht mqtt, Fall C).
                    // Der Dienst fuehrt zurueckbehaltene Nachrichten ohnehin
                    // nie aus.
                    'title'   => $titel,
                    'comment' => $d['geraet'] . ' ' . $d['name'],
                    'on'      => 'publish ' . $thema . ' ' . wi_platzhalter($d['dpt']),
                    'analog'  => true,
                  )
                : array(
                    'title'   => $titel,
                    'comment' => $d['geraet'] . ' ' . $d['name'],
                    'on'      => 'publish ' . $thema . ' 1',
                    'off'     => 'publish ' . $thema . ' 0',
                    'analog'  => false,
                  );
        }
        return array('wolf_mqtt_output.xml', wi_xml_virtual_out(array(
            // Welle Bild 20 (3.1.11, E4): eigener Titel - bis 3.1.10 hiessen Eingangs- und Ausgangsvorlage
            // gleich (zwei Behaelter verschiedener Art mit demselben Namen im Baum). Nur bei Neuimport.
            'title'   => 'Wolf ISM8 MQTT Befehle',
            'address' => '/dev/udp/' . $ip . '/' . $port,
            'comment' => $fuss,
        ), $cmds), count($cmds));
    }

    return array('', '', 0);
}

/* ==================================================================
 * Sprachausgabe (Nr. 36 b, Stufe 2, seit 3.1.8)
 *
 * Die Ausgabe selbst macht die gemeinsame Sprachausgabe der Plugins dieses
 * Hauses (sprachausgabe.php, Abschrift neben dieser Datei). Hier steht nur,
 * WANN gesprochen wird und WAS.
 *
 * Der Dienst bin/wolf_ism8i.pl ist Perl und spricht nicht selbst. Ein
 * PHP-Takt (bin/wolf_ansage.php aus cron/cron.05min, neben wolf_sg.php)
 * liest das Zustandsabbild, das der Dienst schreibt
 * (data/plugins/<ordner>/zustand.json), und erkennt die Flanke:
 *   - Stoerung: ein Datenpunkt "Stoerung" (DPT_Switch) wechselt auf "An".
 *     Je Datenpunkt einmal; erst nach "Aus" und neuem "An" wieder.
 *   - Ausfall: der Dienst laeuft nicht oder das ISM8 ist nicht verbunden,
 *     ununterbrochen laenger als wi_ansage_ausfall_grenze(). Einmal je
 *     Ausfall; erst nach der Rueckkehr und einem neuen Ausfall wieder.
 * Ein Ausfall des Dienstes ist nur von aussen zu erkennen - deshalb der
 * Takt und keine Bruecke aus dem Perl-Dienst.
 *
 * Die Einstellungen liegen in config/plugins/<ordner>/wolf_ansage.json
 * (0600): der Block tts (13 Schluessel des Moduls) und je Anlass ein Haken.
 * NICHT in wolf_ism8i.conf - die liest der Dienst, schreibt jede Zeile
 * klein und kennt nur "schluessel wert" ohne Leerzeichen; ein Sprechtoken
 * oder eine Adressvorlage passen dort nicht hinein.
 *
 * Ab Werk: Ausgabe aus (D-Regel), beide Haken an - wer die Ausgabe
 * einschaltet, hoert bei beiden Anlaessen etwas. Sprechtoken nie in Seite,
 * Sicherung, Protokoll oder Merker; ins Protokoll kommt nur ansage_kurz().
 * ================================================================== */

/** Ausfall: so lange (s) muss Dienst oder Verbindung ununterbrochen weg sein - drei Takte des Cron. */
function wi_ansage_ausfall_grenze()
{
    return 900;
}

/** Laenger (s) als zwei Takte samt Nachlauf stand der Takt still: LoxBerry aus, Aktualisierung oder Plugin aus. */
function wi_ansage_luecke()
{
    return 660;
}

/** Erlaubte Ausgabearten. Nicht 'audioserver' - Loxone holt hier keinen Text ab. 'sonos4lox' und 'sonox' seit
 *  3.1.13 (Nachtwelle N6, Entscheidung Pflegewelle 22), an dieser Linie ungemessen (kein Sonos im Haus). */
function wi_ansage_modi()
{
    /* Nachtwelle N6 (3.1.13, Pflegewelle 22): dazu Sonos4Lox und, ab Modul 1.1.4, SonoX (ungemessen, kein Sonos im
     * Haus; das Modul prueft Installation und Zone bzw. Raum). Weitere Ausgabeziele (Tabelle, 'ziele') seit 3.1.13
     * mit Stamm 1.2.1 - wi_mit_zielen() unten; ohne Tabelle wie 1.1.4. Die Fassungspruefung schuetzt vor einer zuerst
     * geladenen aelteren Abschrift (Modul 1.1.4, Kopf "Wer 'sonox' anbietet"). */
    $m = array('aus', 'musicserver', 'ms4h', 'custom', 'alexang', 'cc4lox', 'sonos4lox');
    if (defined('ANSAGE_FASSUNG') && version_compare(ANSAGE_FASSUNG, '1.1.4', '>=')) { $m[] = 'sonox'; }
    return $m;
}

/** Optionen fuer Formular-Baustein und Formular-Lesen. */
function wi_ansage_opt()
{
    return array('modi' => wi_ansage_modi());
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1): bietet diese Linie die Tabelle der weiteren Ausgabeziele an? Nur, wenn die
 *  geladene Abschrift sie kann - laden zwei Abschriften im selben Prozess, gilt die zuerst geladene. */
function wi_mit_zielen() {
    return version_compare(ANSAGE_FASSUNG, '1.2.0', '>=') && function_exists('ansage_ziele_html')
        && function_exists('ansage_ziele_pruefen') && function_exists('ansage_testknoepfe_html');
}

/** Welle Mehrfach-Ziele (Sprachmodul 1.2.1), X-2 mit flachen Schluesseln (name.N): die Felder der Tabelle heissen im
 *  Formular name[N] (N = 2..6, ansage_ziel_feldnamen()). wi_ziele_x2_name() macht daraus name.N (Beanstandung und
 *  Markierung), wi_ziele_x2_post() aus den gesammelten Eingaben wieder das POST der Tabelle (ziele_post). */
function wi_ziele_x2_name($n) {
    return is_string($n) ? (string) preg_replace('/^(tts_ziel_[a-z]+)\[([2-9])\]\z/', '$1.$2', $n) : $n;
}
function wi_ziele_x2_post(array $werte) {
    $p = array();
    foreach ($werte as $k => $v) {
        if (is_string($v) && preg_match('/^(tts_ziel_[a-z]+)\.([2-9])\z/', (string) $k, $m)) { $p[$m[1]][(int) $m[2]] = $v; }
    }
    return isset($p['tts_ziel_art']) ? $p : null;
}

/** Welle Mehrfach-Ziele (3.1.13), X-2: die Tabelle aus dem POST (name[N], N = 2..6) flach als name.N - nur, was gesendet
 *  wurde (ein fehlender Haken bleibt aus), und nur, wenn die geladene Abschrift die Tabelle kann. */
function wi_ziele_x2_werte()
{
    $w = array();
    if (!wi_mit_zielen()) { return $w; }
    foreach (array('tts_ziel_art', 'tts_ziel_wo', 'tts_ziel_laut', 'tts_ziel_sprache', 'tts_ziel_ein', 'tts_ziel_loeschen') as $n) {
        if (!isset($_POST[$n]) || !is_array($_POST[$n])) { continue; }
        for ($i = 2; $i <= 6; $i++) {
            if (isset($_POST[$n][$i]) && is_string($_POST[$n][$i]) && strlen($_POST[$n][$i]) <= 1024
                && preg_match('//u', $_POST[$n][$i])) {
                $w[$n . '.' . $i] = $_POST[$n][$i];
            }
        }
    }
    return $w;
}

/** Welle Mehrfach-Ziele (3.1.13): eine Zeile ins Protokoll des Dienstes - die Stuecke rufen wi_log($text);
 *  wi_ansage_log() nimmt Stufe UND Text (wie gardena_log(), Los D). Nie Text, nie Token (nur ansage_kurz()). */
function wi_log($text)
{
    wi_ansage_log('INFO', $text);
}

/** Die Ansageanlaesse in der Reihenfolge der Oberflaeche. */
function wi_ansage_anlaesse()
{
    return array('stoerung', 'ausfall');
}

/** Vorgaben: Ausgabe ab Werk EIN (3.1.14, nie gesetzt), beide Haken an. */
function wi_ansage_vorgaben()
{
    return array('tts' => ansage_werk_block(), 'stoerung' => '1', 'ausfall' => '1', 'ansage_regeln' => array(), 'ansage_token_herkunft' => array(),
                 'meldung' => meld_vorgaben(wi_meld_anlaesse(), wi_meld_haken_vorgabe()),     // 3.1.27: Meldungen an SignalBot, ab Werk aus
                 'schaubild' => schaubild_vorgaben());
}

function wi_ansage_datei()
{
    return dirname(wi_paths()['config']) . '/wolf_ansage.json';
}

/** Die Zweitschrift von wolf_ansage.json, derselbe Name wie in preupgrade.sh und postinstall.sh. */
function wi_ansage_zweit()
{
    $p = wi_paths();
    return $p['home'] !== '' ? $p['home'] . '/config/plugins/' . $p['plugin'] . '.backup.wolf_ansage.json' : '';
}

/** Fehlt wolf_ansage.json oder ist sie leer oder beschaedigt, waehrend die Zweitschrift Einstellungen traegt? */
function wi_ansage_heilbar()
{
    $traegt = function ($f) {
        $d = $f !== '' && is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($d) && $d;
    };
    return !$traegt(wi_ansage_datei()) && $traegt(wi_ansage_zweit());
}

/** wolf_ansage.json aus der Zweitschrift zurueckholen. Nur fuer die Oberflaeche; Rueckgabe wie wi_config_heilen(). */
function wi_ansage_heilen()
{
    if (!wi_ansage_heilbar() || wi_upgrade_laeuft()) {
        return array('nichts', '');
    }
    $datei = wi_ansage_datei();
    $roh = is_file($datei) ? trim((string) @file_get_contents($datei), " \t\r\n\0") : '';
    $kaputt = $roh === '' || $roh === '{}' || $roh === '[]' ? '' : $datei . '.kaputt';
    if ($kaputt !== '' && !wi_datei_ersetzen($kaputt, $roh)) {
        return array('fehler', $kaputt);
    }
    if (!wi_datei_ersetzen($datei, (string) @file_get_contents(wi_ansage_zweit()))) {
        return array('fehler', $datei);
    }
    wi_oberflaeche_log('<WARNING> wolf_ansage.json fehlte, war leer oder beschaedigt; sie wurde aus der Zweitschrift zurueckgeholt.');
    return array('geheilt', $kaputt);
}

/** Ist die Datei da, aber nicht lesbar (kein JSON-Objekt)? Fuer den Reiter Test. */
function wi_ansage_datei_kaputt()
{
    $f = wi_ansage_datei();
    if (!is_file($f)) {
        return false;
    }
    $d = json_decode((string) @file_get_contents($f), true);
    return !is_array($d);
}

/**
 * Die Einstellungen der Sprachausgabe, vervollstaendigt (Aktualisierungsfall:
 * Datei fehlt oder ihr fehlen Schluessel). Werte bleiben, wie sie sind - auch
 * ungueltige; die meldet X-3 (wi_sicherung_maengel()).
 */
function wi_ansage_lesen()
{
    $v = wi_ansage_vorgaben();
    $f = wi_ansage_datei();
    $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
    if (!is_array($d)) {
        $d = array();
    }
    /* 3.1.14: ein nie gespeicherter Block = ab Werk EIN; ein gespeicherter bleibt, auch 'aus'. */
    list($tts) = ansage_vervollstaendigen(isset($d['tts']) && is_array($d['tts']) ? $d['tts'] : $v['tts'], 'aus');
    $a = array('tts' => $tts);
    $a['ansage_regeln'] = (isset($d['ansage_regeln']) && is_array($d['ansage_regeln'])) ? $d['ansage_regeln'] : array();
    $a['ansage_token_herkunft'] = (isset($d['ansage_token_herkunft']) && is_array($d['ansage_token_herkunft'])) ? $d['ansage_token_herkunft'] : array();
    foreach (wi_ansage_anlaesse() as $n) {
        $a[$n] = (isset($d[$n]) && is_scalar($d[$n])) ? (string) $d[$n] : $v[$n];
    }
    /* 3.1.27: der Block der Meldungen an SignalBot, wie er steht (gueltig oder nicht entscheidet meld_block()). */
    $a['meldung'] = array_key_exists('meldung', $d) ? $d['meldung'] : $v['meldung'];
    $a['schaubild'] = array_key_exists('schaubild', $d) ? $d['schaubild'] : $v['schaubild'];
    return $a;
}

/** Schreiben: unteilbar, 0600 (die Datei traegt die Sprechtoken); die Zweitschrift folgt. Einen verlorenen Stand holt
 *  zuerst wi_ansage_heilen() zurueck, sonst ueberschrieben ihn die Vorgaben. */
function wi_ansage_schreiben($a)
{
    if (wi_ansage_heilbar()) { return false; }
    $aus = array('tts' => $a['tts'], 'ansage_regeln' => isset($a['ansage_regeln']) ? $a['ansage_regeln'] : array(), 'ansage_token_herkunft' => isset($a['ansage_token_herkunft']) ? $a['ansage_token_herkunft'] : array());
    foreach (wi_ansage_anlaesse() as $n) {
        $aus[$n] = (string) $a[$n];
    }
    if (isset($a['meldung'])) { $aus['meldung'] = $a['meldung']; }     // 3.1.27
    if (isset($a['schaubild'])) { $aus['schaubild'] = $a['schaubild']; }
    if (!wi_json_schreiben(wi_ansage_datei(), $aus, 0600)) { return false; }
    if (wi_ansage_zweit() !== '' && !wi_json_schreiben(wi_ansage_zweit(), $aus, 0600)) {
        wi_oberflaeche_log('<WARNING> Zweitschrift ' . basename(wi_ansage_zweit()) . ' liess sich nicht schreiben.');
    }
    return true;
}

/** Der Block tts, vervollstaendigt. */
/** Der Datenordner der Sprachansagen. */
function wi_ansage_ordner()
{
    $p = wi_paths();
    return $p['home'] !== '' ? $p['home'] . '/data/plugins/' . $p['plugin'] : '';
}

/** Eine Protokollzeile der Sprachansagen. */
function wi_ansage_zeile($t)
{
    wi_ansage_log('INFO', $t);
}

/** Der Block tts aus dem gelesenen Stand. */
function wi_ansage_tts($a)
{
    return (is_array($a) && isset($a['tts']) && is_array($a['tts'])) ? ansage_block_oder_aus($a['tts'], wi_ansage_modi()) : wi_tts();
}

/* ---------------- Sprachansagen: Regeln aus dem Stamm (3.1.14, Welle S2, Stamm sprachausgabe.php 1.3.2) ----------------
 *
 * Nachtruhe, Sperre und Schalter "Ansagen aus" stehen im Stamm. Ab Werk EIN: ansage_werk_block() in den Vorgaben, also nur fuer einen
 * nie gespeicherten Block; ein gespeicherter bleibt, auch 'aus'. Ein Minutenlauf und ein Dienst sprechen nie selbst: Sie legen den Anlass
 * in <Daten>/ansage_warte.json, ein abgekoppelter Sender (php -r, eigene Sperre) spricht und wartet auf die Lautsprecher.
 */

/** So alt darf ein wartender Anlass werden (nach einem Update oder Hang wird nichts Aufgestautes angesagt). */
if (!defined('WI_ANSAGE_HOECHSTALTER')) { define('WI_ANSAGE_HOECHSTALTER', 600); }

/** Die Regeln: gespeichert und gueltig, sonst aus einer alten Einstellung dieser Linie, sonst die Vorgabe (mit Nachtruhe). */
function wi_ansage_regeln($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    $g = '';
    if (!empty($cfg['ansage_regeln'])) {
        $r = ansage_regeln_wert($cfg['ansage_regeln'], $g);
        return $r === null ? ansage_regeln_vorgaben() : $r;
    }
    $r = ansage_regeln_vorgaben();
    $p = ansage_regeln_wert($r, $g);
    return $p === null ? ansage_regeln_vorgaben() : $p;
}

/** Die Warteliste unter einer Dateisperre aendern: $fn(Liste) -> array(neue Liste, Ergebnis). */
function wi_ansage_warte($fn)
{
    $d = wi_ansage_ordner();
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $h = meld_auf($d . '/ansage_warte.json');
    if ($h === null) { return null; }
    $alt = json_decode((string) stream_get_contents($h), true);
    list($neu, $erg) = call_user_func($fn, is_array($alt) ? $alt : array());
    meld_fuellen($h, $neu);
    fclose($h);
    return $erg;
}

/**
 * Anlaesse hinlegen und den Sender starten; wartet auf nichts. $l: Eintraege fuer ansage_regel_sprechen() (schluessel, text, dringend,
 * sperre_min, nur_nach). Die Schale schliesst vor dem exec jede Deskriptor-Nummer ueber 2, sonst erbte der Sender die Sperren des Rufers.
 */
function wi_ansage_legen(array $l, $jetzt = null)
{
    if (!$l) { return 'nichts'; }
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    wi_ansage_warte(function ($alt) use ($l, $jetzt) {
        foreach ($l as $e) { $alt[] = $e + array('zeit' => $jetzt); }
        return array(array_slice($alt, -50), null);
    });
    $php = (defined('PHP_BINARY') && PHP_BINARY !== '' && is_executable(PHP_BINARY) && stripos(basename(PHP_BINARY), 'php') === 0 && stripos(basename(PHP_BINARY), 'fpm') === false) ? PHP_BINARY : 'php';
    $befehl = 'for f in /proc/$$/fd/*; do n=${f##*/}; [ "$n" -gt 2 ] 2>/dev/null && eval "exec $n>&-"; done; '
            . 'exec ' . escapeshellarg($php) . ' -r ' . escapeshellarg('chdir(dirname($argv[1])); $_SERVER["SCRIPT_FILENAME"] = $_SERVER["PHP_SELF"] = $argv[1]; require $argv[1]; wi_ansage_senden();') . ' -- ' . escapeshellarg(__FILE__);
    $aus = array();
    $rc = 1;
    @exec('bash -c ' . escapeshellarg($befehl) . ' </dev/null >/dev/null 2>&1 &', $aus, $rc);
    return $rc === 0 ? 'gestartet' : 'kein_start';
}

/** Das Sprechtoken aus Alexa-NG und Chromecast4lox uebernehmen (Stamm 1.3.1). Schreibt NUR bei einer Aenderung, nennt nie das Token. */
function wi_ansage_token_pflegen($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    list($neu, $her2, $g) = ansage_token_abgleich(wi_ansage_tts($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), wi_ansage_k());
    if (!$g) { return false; }
    $cfg = wi_ansage_lesen();
    $cfg['tts'] = $neu;
    $cfg['ansage_token_herkunft'] = $her2;
    if (!wi_ansage_schreiben($cfg)) { return false; }
    wi_ansage_zeile('Ansage: Sprechtoken uebernommen (' . implode(', ', $g) . ').');
    return true;
}

/** Der Block fuer Testansage und Pruefzeile: uebernommene Token aufgeloest. Nur im Speicher. */
function wi_ansage_vor_ort($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    return ansage_tafel_einreihen(ansage_token_fuer_lauf(wi_ansage_tts($cfg), isset($cfg['ansage_token_herkunft']) ? $cfg['ansage_token_herkunft'] : array(), wi_ansage_k()), wi_ansage_regeln($cfg), wi_ansage_k(), true);     // Stamm 1.4.0: die Tafel, wenn sie bereitsteht
}

/** Der Block fuer die Pruefzeile: nur die eingerichteten Ziele; ist keines eingerichtet, sagt die Zeile "aus" statt eines Kreuzes. */
function wi_ansage_pruefblock($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    $t = wi_ansage_tts($cfg);
    if ($t['mode'] === 'aus') { return $t; }
    list($b) = ansage_ziele_bereit(wi_ansage_vor_ort($cfg), wi_ansage_k());
    if ($b === null) { $t['mode'] = 'aus'; return $t; }
    return $b;
}

/** Die Lage im Reiter Test: Ziele, Nachtruhe, Schalter. Nur im geoeffneten Reiter (der Schalter fragt den Broker). */
function wi_ansage_lage_html($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    $k = wi_ansage_k();
    $o = array();
    foreach (ansage_regel_lage(wi_ansage_tts($cfg), wi_ansage_regeln($cfg), $k, true) as $z) {
        $o[] = '<div class="sm-hilfe">' . htmlspecialchars((string) $z[1], ENT_QUOTES, 'UTF-8') . '</div>';
    }
    return implode("\n", $o) . "\n";
}

/** Die Felder der Regeln fuer die Einmalmeldung (X-2). */
function wi_ansage_regel_felder(array $anlaesse = array())
{
    return ansage_regeln_x2_felder($anlaesse);
}

/**
 * Im Vorgang sprechen, wo der Rufer das Ergebnis braucht (Antwort an Loxone, Befehl): Regeln aus dem Stamm mit "dringend, ohne Sperre" - es zaehlt nur der Schalter.
 * Schalter gesetzt: stand -1, Kennung SCHALTER. Nichts bereit oder Original-Audioserver: wie bisher ansage_sprechen(), damit die Antwort sagt, was fehlt.
 */
function wi_ansage_direkt($text, array $e = array(), $tts = null)
{
    $conf = wi_ansage_lesen();
    $k = wi_ansage_k();
    $t = $tts === null ? wi_ansage_tts($conf) : $tts;
    $a = ansage_regel_sprechen(array($e + array('schluessel' => 'direkt', 'text' => (string) $text, 'dringend' => true, 'sperre_min' => 0)), $t, wi_ansage_regeln($conf), $k);
    if ($a['r'] !== null) { return $a['r']; }
    if ($a['regel'] === 'SCHALTER') {
        return array('stand' => -1, 'kennung' => 'SCHALTER', 'art' => isset($t['mode']) ? (string) $t['mode'] : '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    }
    return ansage_sprechen((string) $text, $t, $k);
}

/**
 * Der Sender: eigene Sperre, nimmt die Warteliste und spricht nach den Regeln. "aus" und "kein Ziel eingerichtet" hinterlassen keine Zeile;
 * ein gescheitertes Ziel genau eine je Aenderung (ab Werk EIN darf kein Protokoll vollaufen). Text und Token stehen nie im Protokoll.
 */
function wi_ansage_senden($jetzt = null, $noch = 20)
{
    $d = wi_ansage_ordner();
    if (!is_dir($d)) { @mkdir($d, 0775, true); }
    $fh = @fopen(meld_ort($d . '/ansage_senden.lock'), 'c');
    if ($fh === false || !flock($fh, LOCK_EX | LOCK_NB)) { return 'laeuft'; }
    $erg = 'nichts';
    $l = wi_ansage_warte(function ($alt) { return array(array(), $alt); });
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    $frisch = array();
    foreach (is_array($l) ? $l : array() as $e) {
        if (is_array($e) && isset($e['zeit']) && $jetzt - (int) $e['zeit'] <= WI_ANSAGE_HOECHSTALTER) { $frisch[] = $e; }
    }
    $frisch = meld_ueberholt($frisch);
    if ($frisch) {
        $conf = wi_ansage_lesen();
        wi_ansage_token_pflegen($conf);
        $conf = wi_ansage_lesen();
        wi_meld_senden($frisch, $conf);     // 3.1.27: dieselben Anlaesse an SignalBot (eigene Haken)
        $frisch = wi_meld_nur_ansage($frisch, $conf);     // die Ansage nur mit ihrem eigenen Haken
        $a = ansage_regel_sprechen($frisch, wi_ansage_tts($conf), wi_ansage_regeln($conf), wi_ansage_k());
        $erg = $a['regel'] !== '' ? $a['regel'] : 'gesprochen';
        if ($a['r'] !== null) {
            $merk = $d . '/ansage_lage.txt';
            $lage = $a['r']['stand'] === 1 ? 'gesprochen' : ansage_kurz($a['r']);
            if ($a['r']['stand'] === 1 || (string) @file_get_contents($merk) !== $lage) { wi_ansage_zeile('Ansage: ' . ansage_regel_kurz($a)); }
            @file_put_contents($merk, $lage);
        } elseif (!in_array($a['regel'], array('AUS', 'KEIN_ZIEL', 'KEIN_TEXT'), true)) {     // KEIN_TEXT: alles war nur fuer SignalBot
            wi_ansage_zeile('Ansage entfaellt: ' . ansage_regel_kurz($a));
        }
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    // was waehrend des Sendens dazukam, traf auf die Sperre
    if ($noch > 0 && wi_ansage_warte(function ($alt) { return array($alt, count($alt)); })) { wi_ansage_senden($jetzt, $noch - 1); }
    return $erg;
}

function wi_tts()
{
    $a = wi_ansage_lesen();
    return $a['tts'];
}

/** Ist die Ausgabe eingeschaltet? */
function wi_ansage_an()
{
    $m = wi_tts();
    return is_string($m['mode']) && $m['mode'] !== 'aus' && in_array($m['mode'], wi_ansage_modi(), true);
}

/** Der Kontext des Moduls: Webport, Kopfzeile, Ordner fuer <art>_letzte.json, Texte. */
function wi_ansage_k()
{
    $p = wi_paths();
    $d = $p['home'] !== '' ? $p['home'] . '/data/plugins/' . $p['plugin'] : '';
    return array(
        'werk' => ansage_werk_modus(),
        'port'   => ansage_webport(wi_general_json()),
        /* seit Modul 1.1.0: https-Port (Umleitung an 127.0.0.1) und Wurzel fuer die Plugin-Datenbank
         * (Ordnername von Alexa-NG/Chromecast); '' = keine Datenbank, feste Ordnernamen. */
        'sslport' => ansage_sslport(wi_general_json()),
        'home'   => $p['home'],
        'kopf'   => array('User-Agent: LoxBerry WOLF ISM NG'),
        'ordner' => ($d !== '' && @is_dir($d)) ? $d : '',
        't'      => function ($s) { return wi_t($s); },
        /* K_TTS_EINTRAG: den Satz bringt das Modul seit 1.1.2 selbst mit; die Umlenkung auf
         * SPRACHAUSGABE.SICH_TTS_EINTRAG ist seit 3.1.10 gestrichen (X-10). Ab Werk aus - kein 'werk'. */
    );
}

/** Eine Zeile ins Protokoll des Dienstes - nie Text, nie Token (nur ansage_kurz()). */
function wi_ansage_log($stufe, $text)
{
    $datei = wi_log_file('server');
    if ($datei === '') {
        $verz = wi_paths()['logdir'];
        if ($verz === '' || (!is_dir($verz) && !@mkdir($verz, 0775, true))) {
            return;
        }
        $datei = $verz . '/server.log';
    }
    clearstatcache(true, $datei);
    if (is_file($datei) && filesize($datei) > 512000) {
        $rest = array_slice(file($datei, FILE_IGNORE_NEW_LINES) ?: array(), -200);
        @file_put_contents($datei, implode("\n", $rest) . "\n");
    }
    @file_put_contents($datei, date('Y-m-d H:i:s') . ' <' . $stufe . '> Ansage: '
        . preg_replace('/[^\x20-\x7E]/', '?', (string) $text) . "\n", FILE_APPEND);
}

/** Merker der Flanken: data/plugins/<ordner>/ansage_stand.json. */
function wi_ansage_stand_datei()
{
    $p = wi_paths();
    if ($p['home'] === '') {
        return '';
    }
    return $p['home'] . '/data/plugins/' . $p['plugin'] . '/ansage_stand.json';
}

function wi_ansage_stand_lesen()
{
    $f = wi_ansage_stand_datei();
    $d = $f !== '' ? json_decode(meld_merker_lesen($f), true) : null;
    if (!is_array($d)) {
        $d = array();
    }
    if (!isset($d['stoerung']) || !is_array($d['stoerung'])) {
        $d['stoerung'] = array();
    }
    if (isset($d['ausfall']) && !is_array($d['ausfall'])) {
        unset($d['ausfall']);
    }
    return $d;
}

/** Geraetename ohne den Klammerzusatz der Datenpunkttabelle ("Heizgeraet 1 (TOB,CGB-2,...)"). */
function wi_ansage_geraet($g)
{
    $g = trim((string) preg_replace('/\s*\([^)]*\)\s*$/u', '', (string) $g));
    return $g !== '' ? $g : (string) $g;
}

/**
 * Die Lage fuer die Ansageanlaesse - ohne Seiteneffekt, damit sie sich
 * pruefen laesst. $zu: Zustandsabbild (wi_zustand()), $dps: Datenpunkte der
 * eingestellten Firmware, $dienst: 1 laeuft, 0 laeuft nicht, -1 nicht
 * feststellbar (kein /proc).
 * Rueckgabe: array('stoerung' => array(id => array('aktiv' => true|false|null,
 * 'geraet', 't')), 'code' => array(nr, t) oder null, 'ausfall' => '' |
 * 'dienst' | 'verbindung').
 */
function wi_ansage_lage($zu, $dps, $dienst)
{
    $werte = (is_array($zu) && isset($zu['werte']) && is_array($zu['werte'])) ? $zu['werte'] : array();
    $st = array();
    foreach ($dps as $d) {
        if ($d['name'] !== 'Störung' || $d['dpt'] !== 'DPT_Switch') {
            continue;
        }
        $w = isset($werte[(string) $d['id']]) && is_array($werte[(string) $d['id']]) ? $werte[(string) $d['id']] : null;
        $aktiv = null;   // unbekannt: kein Wert seit dem Start des Dienstes - der Merker bleibt
        if ($w !== null && isset($w['w'])) {
            if ($w['w'] === 'An') {
                $aktiv = true;
            } elseif ($w['w'] === 'Aus') {
                $aktiv = false;
            }
        }
        $st[(int) $d['id']] = array('aktiv' => $aktiv, 'geraet' => $d['geraet'],
                                    't' => ($w !== null && isset($w['t'])) ? (int) $w['t'] : 0);
    }
    $code = null;
    if (isset($werte['372']) && is_array($werte['372']) && isset($werte['372']['w'])
        && preg_match('/^[0-9]{1,5}$/', (string) $werte['372']['w'])) {
        $code = array((int) $werte['372']['w'], isset($werte['372']['t']) ? (int) $werte['372']['t'] : 0);
    }
    $aus = '';
    if ($dienst === 0) {
        $aus = 'dienst';
    } elseif (!is_array($zu) || !isset($zu['online']) || (int) $zu['online'] !== 1) {
        $aus = 'verbindung';
    }
    return array('stoerung' => $st, 'code' => $code, 'ausfall' => $aus);
}

/** Der Satz zu neu eingetretenen Stoerungen, mit Stoercode nur, wenn er zur Stoerung gehoert. */
function wi_ansage_text_stoerung($neu, $code)
{
    $namen = array();
    $t_max = 0;
    foreach ($neu as $s) {
        $g = wi_ansage_geraet($s['geraet']);
        if (!in_array($g, $namen, true)) {
            $namen[] = $g;
        }
        $t_max = max($t_max, (int) $s['t']);
    }
    $text = sprintf(wi_t('SPRACHAUSGABE.S_STOERUNG'), implode(', ', $namen));
    /* Datenpunkt 372 ist der ZULETZT aktive Stoercode. Er kommt nur dazu,
     * wenn er hoechstens 5 min vor der Stoerung ankam - sonst ist er der
     * Code einer frueheren Stoerung. Den Klartext gibt es nur mit einer
     * gewaehlten Tabelle (wi_stoercode()); geraten wird nichts. */
    if (is_array($code) && $code[0] > 0 && $code[1] >= $t_max - 300) {
        $klar = wi_stoercode($code[0]);
        $text .= ' ' . ($klar !== ''
            ? sprintf(wi_t('SPRACHAUSGABE.S_STOERCODE_TEXT'), $code[0], $klar)
            : sprintf(wi_t('SPRACHAUSGABE.S_STOERCODE'), $code[0]));
    }
    return $text;
}

/** Der Satz zum Ausfall. */
function wi_ansage_text_ausfall($grund, $sekunden)
{
    $min = max(1, (int) floor($sekunden / 60));
    return sprintf(wi_t($grund === 'dienst' ? 'SPRACHAUSGABE.S_AUSFALL_DIENST'
                                            : 'SPRACHAUSGABE.S_AUSFALL_VERBINDUNG'), $min);
}

/** Ist der Haken gesetzt und die Stoerung seit $seit unter einem der Schluessel wirklich angesagt worden? */
function wi_ansage_schon($anlass, array $schluessel, $seit, $a)
{
    if (!isset($a[$anlass]) || (string) $a[$anlass] !== '1') { return false; }
    foreach ($schluessel as $s) {
        if (ansage_gesprochen($s, $seit, wi_tts(), wi_ansage_k())) { return true; }
    }
    return false;
}

/**
 * Ein Takt (bin/wolf_ansage.php --einmal, alle fuenf Minuten aus cron.05min).
 * Ein Anlass ohne eingeschalteten Weg wird still zurueckgesetzt; haelt die
 * Stoerung beim Einschalten noch an, gilt sie als neu und wird einmal gemeldet.
 * Rueckgabe: die Protokollzeilen (Kurzform, ohne Text und Token).
 */
function wi_ansage_takt($jetzt = null)
{
    $jetzt = $jetzt === null ? time() : (int) $jetzt;
    $cfg = wi_config_read();
    $a = wi_ansage_lesen();
    $st = wi_ansage_stand_lesen();
    $vorher = json_encode($st);
    $pid = is_dir('/proc') ? (int) wi_ism8i_pid() : 0;
    $dienst = is_dir('/proc') ? ($pid > 0 ? 1 : 0) : -1;
    $zu = wi_zustand();
    /* Ein neu gestarteter Dienst schreibt sein Abbild erst bei der ersten
     * Aenderung; bis dahin steht dort das des vorigen Laufs - mit dessen
     * "online 1" (in WSL gemessen: nach einem Neustart ohne ISM8 noch nach
     * 3 s). Hat sich die PID seit dem letzten Takt geaendert, das Abbild aber
     * nicht (gleicher Start), gilt es als veraltet: die Verbindung ist dann
     * nicht bestaetigt - sonst verschwiege ein Neustart des LoxBerry mit
     * totem ISM8 den Ausfall. Ohne /proc (kein Geraet) gibt es keine PID. */
    $zstart = (is_array($zu) && isset($zu['start'])) ? (int) $zu['start'] : 0;
    $neustart = $pid > 0 && isset($st['pid']) && (int) $st['pid'] !== $pid;
    if ($neustart && isset($st['start']) && (int) $st['start'] === $zstart) {
        $st['veraltet'] = $zstart;
    }
    if (isset($st['veraltet']) && (int) $st['veraltet'] !== $zstart) {
        unset($st['veraltet']);
    }
    if ($pid > 0) {
        $st['pid'] = $pid;
    }
    $st['start'] = $zstart;
    $lage = wi_ansage_lage(isset($st['veraltet']) ? null : $zu,
                           wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8')), $dienst);
    /* Ohne eingeschalteten Weg gilt eine Stoerung beim Einschalten wieder als neu, ausser sie ist schon angesagt und gerade hoert niemand. */
    $will = wi_meld_will('stoerung', $a);
    foreach ($will ? array() : $st['stoerung'] as $k => $seit) {
        if (!wi_ansage_schon('stoerung', array('stoerung|' . $k, 'stoerung'), $seit, $a)) { unset($st['stoerung'][$k]); }
    }
    if (!wi_meld_will('ausfall', $a) && (empty($st['ausfall']['gemeldet']) || !wi_ansage_schon('ausfall', array('ausfall'), $st['ausfall']['gemeldet'], $a))) {
        $lage['ausfall'] = '';
    }

    $stand = array('ausfall' => empty($st['ausfall']['gemeldet']) ? 0 : 1);
    foreach ($lage['stoerung'] as $id => $s) {
        $k = (string) $id;
        if ($s['aktiv'] === true && ($will || isset($st['stoerung'][$k]))) {
            $stand['stoerung|' . $k] = isset($st['stoerung'][$k]) ? 1 : 2;
            $st['stoerung'] += array($k => $jetzt);
        } elseif ($s['aktiv'] !== null) {
            $stand['stoerung|' . $k] = 0;
            unset($st['stoerung'][$k]);
        }
    }

    if ($lage['ausfall'] === '') {
        $stand['ausfall'] = 0;
        unset($st['ausfall']);
    } elseif (!isset($st['ausfall']['seit'])) {
        $st['ausfall'] = array('seit' => $jetzt, 'gemeldet' => 0, 'takt' => $jetzt);
    } elseif ((int) $st['ausfall']['gemeldet'] === 0) {
        /* Es zaehlt nur beobachtete Zeit. Ein Neustart des Dienstes setzt die Frist nur einmal zurueck, sonst
         * verschwiege ein Dienst, der immer wieder abstuerzt, den Ausfall. */
        $pause = $jetzt - (isset($st['ausfall']['takt']) ? (int) $st['ausfall']['takt'] : 0);
        if ($pause < 0 || $pause > wi_ansage_luecke() || ($neustart && empty($st['ausfall']['neustart']))) {
            $st['ausfall']['seit'] = $jetzt;
        }
        if ($neustart) {
            $st['ausfall']['neustart'] = 1;
        }
        $st['ausfall']['takt'] = $jetzt;
        if ($jetzt - (int) $st['ausfall']['seit'] >= wi_ansage_ausfall_grenze()) {
            $st['ausfall']['gemeldet'] = $jetzt;
            $stand['ausfall'] = 2;
        }
    }

    if (json_encode($st) !== $vorher && wi_ansage_stand_datei() !== '') {
        meld_merker_schreiben(wi_ansage_stand_datei(), json_encode($st), 0600);
    }

    /* 3.1.14: Sperre, Nachtruhe und Schalter stehen im Stamm, gesprochen wird in einem eigenen Vorgang. Die Stoerung der Heizung spricht auch nachts, der Ausfall nicht. */
    $zeilen = array();
    $legen = array();
    foreach ($stand as $anlass => $s) {
        $weg = wi_meld_nachholen($anlass, $s, $jetzt);
        if ($s !== 2 && $weg === '') {
            continue;
        }
        $text = $anlass === 'ausfall' ? wi_ansage_text_ausfall($lage['ausfall'], $jetzt - (int) $st['ausfall']['seit'])
              : wi_ansage_text_stoerung(array($lage['stoerung'][(int) substr($anlass, 9)]), $lage['code']);
        $legen[] = array('schluessel' => $anlass, 'text' => $text, 'dringend' => $anlass !== 'ausfall') + ($weg !== '' ? array('weg' => $weg) : array());
        $zeilen[] = array('INFO', $anlass . ': hingelegt');
    }
    if ($legen) {
        wi_ansage_token_pflegen($a);
        wi_ansage_legen($legen, $jetzt);
    }
    return $zeilen;
}

/** Die Zeilen im Reiter Test: die Ausgabe (Modul) und die Anlaesse. */
function wi_ansage_pruefzeilen($cfg)
{
    $z = array();
    if (wi_ansage_datei_kaputt()) {
        $z[] = array(0, wi_t('SPRACHAUSGABE.PZ_AUSGABE'),
                     sprintf(wi_t('SPRACHAUSGABE.PZ_KAPUTT'), wi_ansage_datei()));
        return $z;
    }
    $a = wi_ansage_lesen();
    $k = wi_ansage_k();
    $k['e'] = function ($s) { return (string) $s; };     // der Reiter maskiert selbst
    list($s, $t) = ansage_pruefzeile($a['tts'], true, $k);
    $z[] = array($s === 1 ? 1 : ($s === 0 ? 0 : -1), wi_t('SPRACHAUSGABE.PZ_AUSGABE'), $t);

    $namen = array();
    foreach (wi_ansage_anlaesse() as $n) {
        if ($a[$n] === '1') {
            $namen[] = wi_t('SPRACHAUSGABE.N_' . strtoupper($n));
        }
    }
    if (!wi_ansage_an()) {
        $z[] = array(-1, wi_t('SPRACHAUSGABE.PZ_ANLAESSE'), wi_t('SPRACHAUSGABE.PZ_ANLAESSE_AUS'));
    } elseif (!$namen) {
        $z[] = array(-1, wi_t('SPRACHAUSGABE.PZ_ANLAESSE'), wi_t('SPRACHAUSGABE.PZ_ANLAESSE_KEINE'));
    } elseif (wi_cfg($cfg, 'enable', '0') !== '1') {
        $z[] = array(-1, wi_t('SPRACHAUSGABE.PZ_ANLAESSE'), wi_t('SPRACHAUSGABE.PZ_ANLAESSE_DIENST_AUS'));
    } else {
        $txt = sprintf(wi_t('SPRACHAUSGABE.PZ_ANLAESSE_JA'), implode(', ', $namen),
                       (int) (wi_ansage_ausfall_grenze() / 60));
        $st = wi_ansage_stand_lesen();
        if ($st['stoerung']) {
            $txt .= ' ' . sprintf(wi_t('SPRACHAUSGABE.PZ_STOERUNG_LAEUFT'), count($st['stoerung']));
        }
        if (isset($st['ausfall']['seit'])) {
            $txt .= ' ' . sprintf(wi_t('SPRACHAUSGABE.PZ_AUSFALL_LAEUFT'),
                                  wi_alter_text(time() - (int) $st['ausfall']['seit']));
        }
        $z[] = array(1, wi_t('SPRACHAUSGABE.PZ_ANLAESSE'), $txt);
    }
    return $z;
}

/* ==================================================================
 * Gruppe 5 / MQTT (3.1.12): Namenstabelle, Hakenliste, Gateway-Abo und Befehlsbruecke
 *
 * Grundlage: Musterprojekt/entwurf_gruppe5_wo.txt (E1-E18 nach Empfehlung bzw. nach
 * ENTSCHEIDUNGEN_GRUPPE5_MQTT.md), Bauvorschrift wz_bild/GRUPPE5_BAUVORSCHRIFT.md.
 *
 * Werte: fuer Werte ueber das MQTT-Gateway gibt es keine Importvorlage mehr als Hauptweg, sondern je Wert einen
 * einfachen Virtuellen Eingang mit dem Namen, den das Gateway vergibt (Gruppe 1 Nachtrag 2, R2_078). Die Namen
 * kommen aus EINER Funktion (wi_mqtt_gateway_name()) fuer Namenstabelle, Hakenliste, Baustein-Liste und
 * Selbstpruefung. Die Vorlagen "MQTT-Eingaenge" (VirtualHttpIn-Kunstgriff) und "MQTT-Ausgaenge" bleiben fuer
 * bestehende Anlagen.
 *
 * Befehle (Hausherr 21.10.2026, E1): ueber die gemeinsame Befehlsbruecke (bin/befehlsbruecke.php, Stammfassung
 * Werkzeuge/gemeinsam), Thema <praefix>/befehl/<geraet>/<datenpunkt>, uebergeben an wi_befehl_senden() - denselben
 * Befehls-Port, den Schreibprobe und SG-Modul benutzen. Plausibilitaet (%PLAUSIBEL), 60-s-Gleichwertsperre (C6),
 * Zaehler und ISM8-Pruefung bleiben im Dienst; die Bruecke bringt Haken, zweiten Haken, Quittung und ein eigenes
 * Befehlsthema neben dem Istwert. Kein -1/-999 (E10): der Dienst ist ein Relais.
 * ================================================================== */

/** Der Name, unter dem das MQTT-Gateway ein Thema an den Miniserver gibt: "/", Leerzeichen und "%" werden "_"
 *  (Regeln/07, build_vi_name des Gateways V2; V1 gleich). Umlaute bleiben. Thema MIT Praefix. */
function wi_mqtt_gateway_name($thema)
{
    return str_replace(array('/', ' ', '%'), '_', (string) $thema);
}

/**
 * Die Eingaenge der drei Musterseiten - EINE Quelle fuer Baustein-Liste, Namenstabelle und Hakenliste:
 * array(Seite => array(Nr => Art)). Art: array('pre', Thema ohne Praefix), array('dp', Kennung der Firmware) oder
 * array('kr', Datenpunkt des Heizkreises aus dem Reiter SG-Ready, ab Werk "direkt").
 */
function wi_muster_eingaenge()
{
    return array(
        1 => array(1 => array('pre', 'status/zaehler'), 2 => array('pre', 'status/ok'), 10 => array('dp', 1),
                   11 => array('dp', 53), 12 => array('dp', 372), 17 => array('dp', 2)),
        2 => array(1 => array('dp', 4), 2 => array('dp', 364), 3 => array('dp', 6), 5 => array('dp', 8),
                   6 => array('kr', 'raum'), 7 => array('dp', 3), 8 => array('dp', 9), 9 => array('dp', 10),
                   11 => array('dp', 197), 13 => array('dp', 7), 14 => array('kr', 'ww_soll'),
                   15 => array('dp', 11), 16 => array('kr', 'ww_modus'), 18 => array('dp', 13)),
        3 => array(11 => array('kr', 'hk_modus'), 12 => array('kr', 'korrektur'), 14 => array('pre', 'sg/laden'),
                   15 => array('pre', 'sg/dimmen'), 16 => array('pre', 'sg/fenster'),
                   17 => array('pre', 'sg/naechster_preis'), 18 => array('pre', 'sg/lage')),
    );
}

/** Die Befehle der Musterseite "WOLF ISM NG Bedienung": Nr => Datenpunkt des Heizkreises; das Thema rechnet
 *  wi_bb_name() aus der Firmware, die Liste nennt es fuer Firmware 1.8, Kreis "direkt", Praefix wolf_ng. */
function wi_muster_befehle()
{
    return array(3 => 'hk_modus', 6 => 'ww_modus', 8 => 'ww_soll', 10 => 'korrektur');
}

/** Rechengrundlage der Baustein-Namen: Praefix, Firmware, Datenpunkte nach Kennung, Kreis-Datenpunkte. */
function wi_baustein_kx($cfg, $dps)
{
    if (!function_exists('wi_sg_punkte')) {
        require_once __DIR__ . '/wi_sg.php';
    }
    $kx = array('pre' => wi_cfg($cfg, 'praefix', 'wolf_ng'), 'fw' => wi_cfg($cfg, 'fw_version', '1.8'),
                'dp' => array(), 'kr' => array());
    foreach ($dps as $d) {
        $kx['dp'][(int) $d['id']] = $d;
    }
    $kreise = wi_sg_kreise();
    $kreis = wi_cfg($cfg, 'sg_kreis', 'direkt');
    if (!isset($kreise[$kreis])) {
        $kreis = 'direkt';
    }
    foreach (wi_sg_punkte($cfg, $kreis) as $k => $p) {
        $kx['kr'][$k] = (int) $p['id'];
    }
    foreach ($dps as $d) {   // die Raumtemperatur des Kreises ist nur lesbar, wi_sg_punkte() kennt sie nicht
        if ($d['geraet'] === $kreise[$kreis] && $d['name'] === 'Raumtemperatur') {
            $kx['kr']['raum'] = (int) $d['id'];
        }
    }
    return $kx;
}

/** Der Datenpunkt zu einer Art 'dp'/'kr' oder null (fehlt in dieser Firmware). */
function wi_baustein_dp($art, $kx)
{
    $id = $art[0] === 'dp' ? (int) $art[1] : (isset($kx['kr'][$art[1]]) ? $kx['kr'][$art[1]] : 0);
    return isset($kx['dp'][$id]) ? $kx['dp'][$id] : null;
}

/** Name einer Listenzeile mit eigenem Praefix, eigener Firmware und eigenem Heizkreis (bis 3.1.11 in index.php). */
function wi_baustein_name($art, $kx)
{
    if ($art[0] === 'pre') {
        return wi_mqtt_gateway_name($kx['pre'] . '/' . $art[1]);
    }
    $d = wi_baustein_dp($art, $kx);
    if ($d === null) {
        return sprintf(wi_t('BAUSTEIN.NAME_FEHLT'), $kx['fw']);
    }
    return wi_mqtt_gateway_name(wi_topic_pre($kx['pre'], $d));
}

/** Bereichs- und Bedeutungsangabe der festen Themen (ohne Praefix): Thema => array(Bereich, Sprachschluessel,
 *  retained, Text). */
function wi_mqtt_feste_info()
{
    return array(
        'status/zaehler'     => array("0 \xe2\x80\xa6 999", 'MQTT.B_ST_ZAEHLER', false, false),
        'status/ok'          => array("0 \xe2\x80\xa6 1", 'MQTT.B_ST_OK', false, false),
        'status/ts'          => array("0 \xe2\x80\xa6 2147483647 s", 'MQTT.B_ST_TS', false, false),
        'status/befehle'     => array("-1 \xe2\x80\xa6 1", 'MQTT.B_ST_BEFEHLE', false, false),
        'online'             => array("0 \xe2\x80\xa6 1", 'MQTT.B_ONLINE', true, false),
        'zaehler'            => array("0 \xe2\x80\xa6 999", 'MQTT.B_ZAEHLER', false, false),
        'zeitstempel'        => array("0 \xe2\x80\xa6 2147483647 s", 'MQTT.B_ZEIT', false, false),
        'sg/lage'            => array('normal | laden | dimmen | aus', 'MQTT.B_SG_LAGE', false, true),
        'sg/laden'           => array("0 \xe2\x80\xa6 1", 'MQTT.B_SG_LADEN', false, false),
        'sg/dimmen'          => array("-1 \xe2\x80\xa6 1", 'MQTT.B_SG_DIMMEN', false, false),
        'sg/fenster'         => array("0 \xe2\x80\xa6 24", 'MQTT.B_SG_FENSTER', false, false),
        'sg/naechster_start' => array("0 \xe2\x80\xa6 2147483647 s", 'MQTT.B_SG_NAECHSTER_START', false, false),
        'sg/naechster_preis' => array("-1 \xe2\x80\xa6 1000 ct/kWh", 'MQTT.B_SG_NAECHSTER_PREIS', false, false),
        'sg/ts'              => array("0 \xe2\x80\xa6 2147483647 s", 'MQTT.B_SG_TS', false, false),
    );
}

/** Noncached unter Gateway V2 (Nachtwelle N6, Nachtrag 29.10.): status/ok und status/befehle (ohne Praefix) - V2
 *  reicht einen gleichbleibenden Wert nach einem Neustart des Miniservers sonst nicht neu weiter. EINE Quelle fuer
 *  Namenstabelle, Hakenliste (Spalte Noncached) und Selbsttest. */
function wi_mqtt_noncached()
{
    return array('status/ok', 'status/befehle');
}

/**
 * Die Namenstabelle (Reiter "Einbindung in Loxone", Schritt 4) - EINE Liste fuer Tabelle, Hakenliste und
 * Selbstpruefung. Zuerst die 27 Eingaenge der Musterseiten in Listenfolge, dann status/befehle (Haken, keine
 * Musterseite), dann die weiteren Themen (feste Themen, SG-Themen ohne Musterplatz, alle uebrigen lesbaren
 * Datenpunkte der eingestellten Firmware ohne Datum/Uhrzeit). Je Zeile: thema (voll), name, bedeutung (Text,
 * fertig), bereich, text (bool), retained (bool), muster (bool), haken (bool), fehlt (Musterzeile ohne Datenpunkt),
 * noncached (bool, seit 3.1.13 aus wi_mqtt_noncached()).
 */
function wi_mqtt_namen($cfg)
{
    $dps = wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8'));
    $kx = wi_baustein_kx($cfg, $dps);
    $pre = $kx['pre'];
    $info = wi_mqtt_feste_info();
    $aus = array();
    $da = array();
    $nc = wi_mqtt_noncached();
    $fest = function ($t, $muster, $haken) use ($pre, $info, $nc) {
        $i = $info[$t];
        return array('thema' => $pre . '/' . $t, 'name' => wi_mqtt_gateway_name($pre . '/' . $t),
                     'bedeutung' => wi_t($i[1]), 'bereich' => $i[0], 'text' => $i[3], 'retained' => $i[2],
                     'muster' => $muster, 'haken' => $haken, 'fehlt' => false,
                     'noncached' => in_array($t, $nc, true));
    };
    $dp = function ($d, $muster) use ($pre) {
        list($min, $max, $unit) = wi_grenzen($d['dpt'], $d['einheit']);
        $u = trim(preg_replace('/<v(\.\d)?>/', '', (string) $unit));
        $t = wi_topic_pre($pre, $d);
        return array('thema' => $t, 'name' => wi_mqtt_gateway_name($t),
                     'bedeutung' => $d['geraet'] . ' - ' . $d['name'],
                     'bereich' => ($min !== '' ? $min . " \xe2\x80\xa6 " . $max : '') . ($u !== '' ? ' ' . $u : ''),
                     'text' => false, 'retained' => wi_ist_zustand($d['dpt'], $d['io']),
                     'muster' => $muster, 'haken' => $muster, 'fehlt' => false, 'noncached' => false);
    };
    foreach (wi_muster_eingaenge() as $seite => $nrn) {
        foreach ($nrn as $nr => $art) {
            if ($art[0] === 'pre') {
                $z = $fest($art[1], true, true);
            } else {
                $d = wi_baustein_dp($art, $kx);
                if ($d === null) {
                    $aus[] = array('thema' => '', 'name' => sprintf(wi_t('BAUSTEIN.NAME_FEHLT'), $kx['fw']),
                                   'bedeutung' => $seite . '/#' . $nr, 'bereich' => '', 'text' => false,
                                   'retained' => false, 'muster' => true, 'haken' => false, 'fehlt' => true,
                                   'noncached' => false);
                    continue;
                }
                $z = $dp($d, true);
            }
            if (isset($da[$z['thema']])) {
                continue;
            }
            $da[$z['thema']] = true;
            $aus[] = $z;
        }
    }
    $z = $fest('status/befehle', false, true);
    $da[$z['thema']] = true;
    $aus[] = $z;
    foreach (array_keys($info) as $t) {
        if (!isset($da[$pre . '/' . $t])) {
            $da[$pre . '/' . $t] = true;
            $aus[] = $fest($t, false, false);
        }
    }
    foreach ($dps as $d) {
        if (strpos($d['io'], 'Out') === false || in_array($d['dpt'], array('DPT_TimeOfDay', 'DPT_Date'), true)) {
            continue;
        }
        $z = $dp($d, false);
        if (!isset($da[$z['thema']])) {
            $da[$z['thema']] = true;
            $aus[] = $z;
        }
    }
    return $aus;
}

/* ---------------- Gateway V2: Selbsttest der Haken (Nachtwelle N6, 3.1.13) ---------------- */

/** Die angehakten Themen des MQTT-Gateways V2 (gesund.php): Thema => Noncached, null = nicht lesbar. */
function wi_v2_abos($daten)
{
    return gesund_abos($daten);
}

/** Soll gegen Ist (gesund.php): array(1|0, fehlt, noncached_fehlt, noncached_zu_viel, angehakt, soll). */
function wi_v2_haken_abgleich(array $soll, array $abo)
{
    return gesund_haken_abgleich($soll, $abo);
}

/**
 * Das Soll fuer den Selbsttest: die Zeilen von wi_mqtt_namen() mit Haken (der Filter des Reiters) - DIESELBE Funktion wie die Hakenliste im Reiter "Einbindung in Loxone"
 * (Regeln/07), mit ihren Textthemen (die Musterseiten haben dafuer Texteingaenge) und Noncached aus wi_mqtt_noncached().
 */
function wi_v2_haken_soll($cfg)
{
    $aus = array();
    foreach (wi_mqtt_namen($cfg) as $z) {
        if (!$z['haken'] || $z['fehlt']) {
            continue;
        }
        $aus[] = array('thema' => $z['thema'], 'name' => $z['name'], 'noncached' => !empty($z['noncached']));
    }
    return $aus;
}

/**
 * Selbsttestzeile "Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?" (Nachtwelle N6, Vorschrift Punkt 4):
 * array(1|0|2, Text ohne Markup). 1 alle Haken da und Noncached wie in der Hakenliste; 0 es fehlt ein Haken oder
 * Noncached stimmt nicht (mit Namen); 2 trifft nicht zu (MQTT dieses Plugins aus, Gateway V1) oder nicht
 * feststellbar (Fassung 0, keine Wurzel, subscriptions.json nicht lesbar). Liest nur.
 */
function wi_v2_haken_lage($cfg)
{
    if (wi_cfg($cfg, 'mqtt', '0') !== '1') {
        return array(2, wi_t('PZ.V2_AUS'));
    }
    $g = wi_gateway_info();
    $fassung = $g === null ? 0 : (int) $g['fassung'];
    $home = (string) wi_paths()['home'];
    if ($fassung === 0 || $home === '') {
        return array(2, wi_t('PZ.V2_UNKLAR'));
    }
    if ($fassung < 2) {
        return array(2, wi_t('PZ.V2_V1'));
    }
    $abo = wi_v2_abos(@json_decode((string) @file_get_contents($home . '/config/system/subscriptions.json'), true));
    if ($abo === null) {
        return array(2, wi_t('PZ.V2_UNKLAR'));
    }
    $liste = wi_v2_haken_soll($cfg);
    if (!$liste) {
        return array(2, wi_t('PZ.V2_LEER'));   // leere Hakenliste: kein Urteil (Hausform wie N7)
    }
    list($ok, $fehlt, $nc_fehlt, $nc_zuviel, $da, $soll) = wi_v2_haken_abgleich($liste, $abo);
    $txt = sprintf(wi_t('PZ.V2_ZAHL'), $da, $soll);
    if ($fehlt) {
        $txt .= ' ' . sprintf(wi_t('PZ.V2_FEHLT'), implode(', ', array_slice($fehlt, 0, 12))
            . (count($fehlt) > 12 ? ' …' : ''));
    }
    if ($nc_fehlt) {
        $txt .= ' ' . sprintf(wi_t('PZ.V2_NC_FEHLT'), implode(', ', $nc_fehlt));
    }
    if ($nc_zuviel) {
        $txt .= ' ' . sprintf(wi_t('PZ.V2_NC_ZUVIEL'), implode(', ', $nc_zuviel));
    }
    return array($ok, $txt);
}

/** Laufzeit eines Prozesses in s aus /proc (Startzeit in Hundertstelsekunden seit dem Hochfahren), -1 = unbekannt. */
function wi_prozess_laufzeit($pid)
{
    $s = $pid > 0 ? (string) @file_get_contents('/proc/' . (int) $pid . '/stat') : '';
    $f = $s !== '' ? explode(' ', trim(substr($s, (int) strrpos($s, ')') + 1))) : array();
    $auf = gesund_laufzeit();
    return $auf >= 0 && isset($f[19]) ? max(0, $auf - (int) ($f[19] / 100)) : -1;
}

/** Die Fakten fuer den Healthcheck (gesund.php); schreibt nichts. */
function wi_gesund_lage()
{
    $cfg = wi_config_read();
    $datei = wi_paths()['config'];
    $roh = is_file($datei) ? trim((string) @file_get_contents($datei)) : '';
    $heilbar = wi_config_heilbar();
    $kaputt = $heilbar || ($roh !== '' && !wi_conf_hat_inhalt($roh));
    $an = wi_cfg($cfg, 'enable', '0') === '1';
    $zu = wi_zustand();
    /* Nicht wi_zustand_alter(): das Abbild wird auch geschrieben, wenn nur ein Befehl ankam. */
    $letzt = 0;
    foreach (isset($zu['werte']) && is_array($zu['werte']) ? $zu['werte'] : array() as $w) {
        if (is_array($w) && isset($w['t'])) { $letzt = max($letzt, (int) $w['t']); }
    }
    $alter = $letzt > 0 ? max(0, time() - $letzt) : -1;
    $mqtt = wi_cfg($cfg, 'mqtt', '0') === '1';
    $b = array($heilbar ? array(3, gesund_t('KONFIG_FEHLT')) : gesund_b_konfig($kaputt));
    if (!$an) {
        $b[] = $kaputt ? null : ($zu === null ? gesund_b_einrichten() : gesund_b_aus());
    } else {
        $pid = wi_ism8i_pid();
        $laeuft = !is_dir('/proc') || $pid > 0 || wi_server_pid() > 0;
        $b[] = gesund_b_dienst(true, $laeuft);
        if ($laeuft) {
            $seit = wi_prozess_laufzeit($pid);
            if (!empty($zu['online'])) {
                $b[] = gesund_b_alter('WERTE', $alter, 86400, 4 * wi_ansage_ausfall_grenze(), $seit);
            } else {
                $x = gesund_b_alter('WERTE', $alter, wi_ansage_ausfall_grenze(), null, $seit);
                $b[] = $x;
                if ($x) { $b[] = array($x[0], wi_t('GESUND.GETRENNT')); }
            }
            $fv = wi_fw_verdacht();
            $fw = wi_cfg($cfg, 'fw_version', '1.8');
            if ($fv && $fv['fw'] !== $fw) {
                $b[] = array(4, sprintf(wi_t('GESUND.FIRMWARE'), $fw, $fv['anzahl'])
                    . ($fv['fw'] !== '' ? ' ' . sprintf(wi_t('GESUND.FIRMWARE_TIPP'), $fv['fw']) : ''));
            }
        }
        if (!$mqtt && wi_cfg($cfg, 'output', 'none') === 'none') { $b[] = array(6, wi_t('GESUND.AUSGABE')); }
        if (wi_cfg($cfg, 'sg_ein', '0') === '1') {
            require_once __DIR__ . '/wi_sg.php';
            $sg = wi_sg_lage($cfg);
            $dimm = wi_cfg($cfg, 'sg_14a', '0') === '1';
            $auf = gesund_laufzeit();
            $stufe = $auf >= 0 && $auf < GESUND_HOCHFAHREN ? 6 : 4;
            if ($sg['fehlt']) { $b[] = array(4, sprintf(wi_t('GESUND.PUNKTE'), wi_cfg($cfg, 'fw_version', '1.8'))); }
            if ((wi_cfg($cfg, 'sg_quelle', 'aus') !== 'aus' || !$dimm)
                    && (!$sg['preise'] || max(array_keys($sg['preise'])) + 3600 <= time())) {
                $b[] = array($stufe, wi_t('GESUND.PREISE'));
            }
            if ($dimm && $sg['dimmen'] === null) { $b[] = array($stufe, wi_t('GESUND.DIMMSIGNAL')); }
        }
    }
    return array('bereit' => $an, 'befunde' => $b, 'gut' => gesund_gut('WERTE', $alter),
        'mqtt' => $mqtt ? 'broker' : '', 'haken' => $mqtt ? wi_v2_haken_soll($cfg) : null);
}

/**
 * Pruefzeile "Namenstabelle" (Entwurf wo 2.4): jeder Name der Musterseiten ist ein Thema der eingestellten Firmware
 * bzw. ein festes Thema des Dienstes, und jedes dieser Themen steht in der Tabelle. Die Gegenseite wird OHNE
 * wi_mqtt_gateway_name() gebildet (strtr). $namen: fuer die Gegenprobe (ein falsch geschriebener Name muss rot
 * werden). Rueckgabe array(1|0, Text).
 */
function wi_mqtt_namen_probe($cfg, $namen = null)
{
    $dps = wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8'));
    $kx = wi_baustein_kx($cfg, $dps);
    $tab = wi_mqtt_namen($cfg);
    if ($namen === null) {
        $namen = array();
        foreach ($tab as $z) {
            if ($z['muster'] && !$z['fehlt']) {
                $namen[] = $z['name'];
            }
        }
    }
    $soll = array();
    $fehlt = array();
    foreach (wi_muster_eingaenge() as $seite => $nrn) {
        foreach ($nrn as $nr => $art) {
            if ($art[0] === 'pre') {
                $t = $kx['pre'] . '/' . $art[1];
            } else {
                $d = wi_baustein_dp($art, $kx);
                if ($d === null) {
                    $fehlt[] = $seite . '/#' . $nr;
                    continue;
                }
                $t = $kx['pre'] . '/' . wi_mqtt_friendly($d['geraet']) . '/' . wi_mqtt_friendly($d['name']);
            }
            $soll[strtr($t, array('/' => '_', ' ' => '_', '%' => '_'))] = true;
        }
    }
    $soll = array_keys($soll);
    $nur_tabelle = array_values(array_diff($namen, $soll));
    $nur_themen = array_values(array_diff($soll, $namen));
    if ($nur_tabelle || $nur_themen) {
        return array(0, sprintf(wi_t('PZ.NAMEN_NEIN'),
            $nur_tabelle ? implode(', ', $nur_tabelle) : '-', $nur_themen ? implode(', ', $nur_themen) : '-'));
    }
    if ($fehlt) {
        return array(-1, sprintf(wi_t('PZ.NAMEN_FEHLT'), $kx['fw'], implode(', ', $fehlt)));
    }
    $haken = 0;
    foreach ($tab as $z) {
        if ($z['haken']) {
            $haken++;
        }
    }
    return array(1, sprintf(wi_t('PZ.NAMEN_JA'), count($namen), $haken));
}

/**
 * Das Abo fuer Gateway V1 (Entwurf wo E11, Bauart ev_abo_datei() EVCC 0.9.45): config/plugins/<ordner>/
 * mqtt_subscriptions.cfg traegt "<praefix>/#"; das Gateway liest die Plugin-Abos selbst. Mitgeliefert mit
 * "wolf_ng/#", nachgefuehrt beim Speichern des Reiters MQTT, beim Zurueckspielen und in bin/wolf_sg.php --einmal
 * (alle fuenf Minuten aus cron.05min) - ein Update spielt die Konfiguration aus der Sicherung zurueck, die Datei
 * kommt aber aus dem Paket. Rueckgabe array(Pfad, liegt richtig).
 */
function wi_abo_datei($praefix, $schreiben = false)
{
    $p = wi_paths();
    if ($p['home'] === '') {
        return array('', false);
    }
    $ordner = dirname($p['config']);
    $pfad = $ordner . '/mqtt_subscriptions.cfg';
    $soll = (string) $praefix . '/#';
    $roh = is_readable($pfad) ? (string) @file_get_contents($pfad) : '';
    $da = in_array($soll, array_map('trim', preg_split('/\r?\n/', $roh)), true);
    if ($schreiben && $roh !== $soll . "\n" && is_dir($ordner)
        && preg_match('/^[a-z0-9_-]{1,32}$/', (string) $praefix)) {
        $tmp = $pfad . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $soll . "\n") === strlen($soll) + 1) {
            @chmod($tmp, 0644);
            if (@rename($tmp, $pfad)) {
                $da = true;
            } else {
                @unlink($tmp);
            }
        } else {
            @unlink($tmp);
        }
    }
    return array($pfad, $da);
}

/* ---------------- Befehle: Tabelle der Befehlsbruecke aus der Datenpunkttabelle ---------------- */

/** Plausibilitaetsbereiche je Datenpunktname - dieselbe Tabelle wie %PLAUSIBEL in bin/wolf_ism8i.pl (Herkunft
 *  dort: ISM8i-Betriebsanleitung 10/2024, S. 46-47). Sie steht zwangslaeufig zweimal da; der Reiter Test vergleicht
 *  beide (wi_plausibel_pruefen()). */
function wi_bb_plausibel()
{
    return array(
        'Warmwassersolltemperatur'     => array(20, 80),
        'Sollwertkorrektur'            => array(-4, 4),
        'Sparfaktor'                   => array(0, 10),
        'Kesselsolltemperaturvorgabe'  => array(20, 90),
        'Sammlersolltemperaturvorgabe' => array(20, 90),
        'Programmwahl Heizkreis'       => array(0, 3),
        'Programmwahl Mischer'         => array(0, 3),
    );
}

/** Befehlsname eines Datenpunkts (Entwurf wo 3.2, E3): Themenrest wie wi_topic_pre() (wi_mqtt_friendly von Geraet
 *  und Name), Umlaute ausgeschrieben (strtr - PHP 8.5 am Geraet hat kein mbstring), klein, jedes andere Zeichen
 *  ausser a-z0-9_/ wird "_". Beispiel: direkter/heizkreis/warmwassersolltemperatur. */
function wi_bb_name($d)
{
    $t = wi_mqtt_friendly($d['geraet']) . '/' . wi_mqtt_friendly($d['name']);
    $t = strtr($t, array("\xc3\xa4" => 'ae', "\xc3\xb6" => 'oe', "\xc3\xbc" => 'ue', "\xc3\x84" => 'ae', "\xc3\x96" => 'oe',
                        "\xc3\x9c" => 'ue', "\xc3\x9f" => 'ss'));
    return preg_replace('#[^a-z0-9_/]#', '_', strtolower($t));
}

/** Art und Bereich eines schreibbaren Datenpunkts fuer die Bruecke (Entwurf wo 3.2, E4) oder null (Datum,
 *  Uhrzeit und unbekannte Typen nimmt nur der Befehls-Port als Text). Die Feinpruefung bleibt im Dienst:
 *  Warmwasser-Programm nur 0, 2, 4; CWL-Programm nur 0, 1, 3. */
function wi_bb_art($d)
{
    $pl = wi_bb_plausibel();
    $dpt = (string) $d['dpt'];
    if (in_array($dpt, array('DPT_Switch', 'DPT_Bool', 'DPT_Enable', 'DPT_OpenClose'), true)) {
        return array('art' => 'schalter');
    }
    if ($dpt === 'DPT_Scaling') {
        return array('art' => 'ganz', 'min' => 0, 'max' => 100);
    }
    if ($dpt === 'DPT_HVACMode') {
        $b = isset($pl[$d['name']]) ? $pl[$d['name']] : array(0, 3);
        return array('art' => 'ganz', 'min' => (int) $b[0], 'max' => (int) $b[1]);
    }
    if ($dpt === 'DPT_DHWMode') {
        return array('art' => 'ganz', 'min' => 0, 'max' => 4);
    }
    if ($dpt === 'DPT_Value_Temp' || $dpt === 'DPT_Value_Tempd') {
        if (isset($pl[$d['name']])) {
            $b = $pl[$d['name']];
        } else {
            list($mi, $ma) = wi_grenzen($dpt, $d['einheit']);
            $b = array((float) $mi, (float) $ma);
        }
        return array('art' => 'zahl', 'min' => $b[0], 'max' => $b[1]);
    }
    return null;
}

/** Geraetename ohne Klammer- und Pluszusatz fuer den Titel ("Direkter Heizkreis + direktes Warmwasser" ->
 *  "Direkter Heizkreis"). */
function wi_bb_geraet($g)
{
    return trim((string) preg_replace('/\s*[\(\+].*$/u', '', (string) $g));
}

/**
 * Die Befehle der Zuordnungstabelle (bin/befehle_zuordnung.php), gebaut aus der Datenpunkttabelle der eingestellten
 * Firmware: EIN Eintrag je schreibbarem Datenpunkt ausser Datum/Uhrzeit (FW 1.8/1.9: 63). Alle eingreifend (zweiter
 * Haken befehle_mqtt_steuern), Sperrzeit 0 s mit Begruendung (E5), Quittung "ausgefuehrt". $geraete: nur diese
 * Geraete (Vorlage), null = alle. Ein Name, der die Regel der Bruecke (a-z0-9_, 1-40 Zeichen je Ebene, hoechstens
 * 8 Ebenen) nicht erfuellt, wird ausgelassen - nachgerechnet fuer alle fuenf Firmwares: keiner.
 */
function wi_bb_befehle($cfg, $geraete = null)
{
    $grund = 'Der Dienst sendet dasselbe Telegramm binnen 60 s nicht noch einmal (C6, Antwort UNVERAENDERT). Eine '
        . 'Sperrminute der Bruecke je Name UND Wert verschluckte einen gewollten Rueckwechsel: Warmwasser 48 -> 50 -> '
        . '48 Grad binnen 60 s liesse die Heizung auf 50 Grad stehen. Ereignisse (1x Warmwasserladung, Filterwarnung '
        . 'zuruecksetzen) nimmt C6 bewusst aus (Entwurf wo E5).';
    $aus = array();
    foreach (wi_datenpunkte(wi_cfg($cfg, 'fw_version', '1.8')) as $d) {
        if (strpos($d['io'], 'In') === false) {
            continue;
        }
        if ($geraete !== null && !in_array($d['geraet'], $geraete, true)) {
            continue;
        }
        $a = wi_bb_art($d);
        if ($a === null) {
            continue;
        }
        $name = wi_bb_name($d);
        $ebenen = explode('/', $name);
        $gut = count($ebenen) <= 8;
        foreach ($ebenen as $x) {
            if (!preg_match('/^[a-z0-9_]{1,40}$/', $x)) {
                $gut = false;
            }
        }
        if (!$gut || $ebenen[count($ebenen) - 1] === 'quittung' || isset($aus[$name])) {
            continue;
        }
        $id = (int) $d['id'];
        $aus[$name] = $a + array(
            'eingreifend' => true, 'sperre_s' => 0, 'begruendung' => $grund,
            'titel' => 'WOLF ISM NG ' . wi_bb_geraet($d['geraet']) . ' ' . $d['name'] . ' (MQTT)',
            'kachel' => 'BEFEHL.K_DP', 'quittung' => 'ausgefuehrt', 'kennung' => $id,
            'tun' => function ($w, $t) use ($id) {
                return wi_befehl_bruecke(wi_befehl_senden(wi_config_read(), $id . ';' . $w));
            },
        );
    }
    return $aus;
}

/** Die Antwort des Befehls-Ports fuer die Bruecke: array(bool, Grund). "OK ..." (auch UNVERAENDERT=1) heisst
 *  angenommen; "ERR <GRUND> ..." abgelehnt mit dem Grund (KEINE_ISM8_VERBINDUNG, BEREICH, ABGEWIESEN, SENDEN,
 *  ABSENDER); keine Antwort: DIENST_ANTWORTET_NICHT (Dienst steht oder der Port ist belegt). */
function wi_befehl_bruecke($antwort)
{
    $a = trim((string) $antwort);
    if ($a === '') {
        return array(false, 'DIENST_ANTWORTET_NICHT');
    }
    if (substr($a, 0, 2) === 'OK') {
        return array(true, '');
    }
    if (preg_match('/^ERR ([A-Z0-9_]+)/', $a, $m)) {
        return array(false, $m[1]);
    }
    return array(false, 'UNBEKANNTE_ANTWORT');
}

/** Einstellungen fuer die Zuordnung (Entwurf gemeinsam 2.5, wo E7): annehmen = Haken "Befehle ueber MQTT annehmen"
 *  UND MQTT an UND Server eingeschaltet (ohne Dienst gaebe jede Nachricht nur "DIENST_ANTWORTET_NICHT"); eingreifend
 *  = zweiter Haken "Heizung ueber MQTT stellen". */
function wi_befehle_einstellungen()
{
    $c = wi_config_read();
    $mqtt = wi_cfg($c, 'mqtt', '1') === '1';
    return array('praefix' => wi_cfg($c, 'praefix', 'wolf_ng'),
                 'annehmen' => wi_cfg($c, 'befehle_mqtt_ein', '0') === '1' && $mqtt && wi_cfg($c, 'enable', '0') === '1',
                 'eingreifend' => wi_cfg($c, 'befehle_mqtt_steuern', '0') === '1', 'mqtt_ein' => $mqtt);
}

/** Protokoll der Bruecke: in das Serverprotokoll (wie wi_log_sg() in bin/wolf_sg.php), damit es im Reiter
 *  Logdateien steht; dieselbe Zeile hoechstens stuendlich ist Sache der Bruecke (bb_log_gebremst). */
function wi_log_bruecke($stufe, $text)
{
    $datei = wi_log_file('server');
    if ($datei === '') {
        $verz = wi_paths()['logdir'];
        if ($verz === '' || (!is_dir($verz) && !@mkdir($verz, 0775, true))) {
            return;
        }
        $datei = $verz . '/server.log';
    }
    $s = in_array($stufe, array('ERROR', 'WARN', 'WARNING'), true) ? ($stufe === 'ERROR' ? 'ERROR' : 'WARNING') : 'INFO';
    @file_put_contents($datei, date('Y-m-d H:i:s') . ' <' . $s . '> ' . preg_replace('/[\r\n]+/', ' ', (string) $text) . "\n",
                       FILE_APPEND);
}

/* ---------------- Befehlsbruecke (bin/befehlsbruecke.php, Stammfassung Werkzeuge/gemeinsam) ---------------- */

/** Wo liegt bin/befehlsbruecke.php? Installiert unter bin/plugins/<ordner>, im Archiv neben webfrontend. */
function wi_bruecke_datei()
{
    $p = wi_paths();
    $kand = array();
    if ($p['home'] !== '') {
        $kand[] = $p['bindir'] . '/befehlsbruecke.php';
    }
    $kand[] = dirname(dirname(__DIR__)) . '/bin/befehlsbruecke.php';
    foreach ($kand as $k) {
        if (is_file($k)) {
            return $k;
        }
    }
    return '';
}

/** Die Bruecke als Bibliothek laden (BB_NUR_LADEN: kein Hauptteil). */
function wi_bruecke_laden()
{
    if (function_exists('bb_waechter')) {
        return true;
    }
    $f = wi_bruecke_datei();
    if ($f === '') {
        return false;
    }
    if (!defined('BB_NUR_LADEN')) {
        define('BB_NUR_LADEN', true);
    }
    require_once $f;
    return function_exists('bb_waechter');
}

/**
 * Direktstart bzw. -stopp beim Speichern (Bauart wp_bruecke_schalten(), Waermepumpe 0.9.35): der Waechter
 * (cron.01min) startet nach einem Start hoechstens alle 600 s neu. $neu_laden: die Firmware hat sich geaendert - die
 * Bruecke laedt ihre Tabelle nur beim Start, also anhalten und neu starten. Rueckgabe
 * array(''|'ein'|'aus'|'neu'|'start_fehl'|'stop_fehl', Ausgabe).
 */
function wi_bruecke_schalten($neu_laden = false)
{
    if (!wi_bruecke_laden()) {
        return array('', '');
    }
    $p = bb_pfade();
    if (!$p) {
        return array('', '');
    }
    $e = wi_befehle_einstellungen();
    $laeuft = (bool) bb_dienste();
    if ($e['annehmen']) {
        $art = 'ein';
        if ($laeuft && !$neu_laden) {
            return array('', '');
        }
        if ($laeuft) {
            list($rc, $aus) = bb_sh($p, 'stop');
            if ($rc !== 0 || bb_dienste()) {
                return array('stop_fehl', $aus);
            }
            $art = 'neu';
        }
        list($rc, $aus) = bb_sh($p, 'start');
        if ($rc === 0 && bb_dienste()) {
            wi_log_bruecke('INFO', 'Befehlsbruecke beim Speichern ' . ($art === 'neu' ? 'neu ' : '') . 'gestartet.');
            return array($art, $aus);
        }
        wi_log_bruecke('WARN', 'Befehlsbruecke: Start beim Speichern gescheitert (Rueckgabe ' . (int) $rc . '): '
                       . substr($aus, 0, 200));
        return array('start_fehl', $aus);
    }
    if (!$laeuft) {
        return array('', '');
    }
    list($rc, $aus) = bb_sh($p, 'stop');
    if ($rc === 0 && !bb_dienste()) {
        wi_log_bruecke('INFO', 'Befehlsbruecke beim Speichern angehalten.');
        return array('aus', $aus);
    }
    return array('stop_fehl', $aus);
}

/** Meldung zum Ergebnis von wi_bruecke_schalten() fuer die Einmalmeldung, '' ohne Ereignis. */
function wi_bruecke_meldung($r)
{
    $t = array('ein' => 'BEFEHL.M_EIN', 'aus' => 'BEFEHL.M_AUS', 'neu' => 'BEFEHL.M_NEU');
    if (isset($t[$r[0]])) {
        return wi_t($t[$r[0]]);
    }
    if ($r[0] === 'start_fehl') {
        return sprintf(wi_t('BEFEHL.M_START_FEHL'), wi_e(substr((string) $r[1], 0, 200)));
    }
    if ($r[0] === 'stop_fehl') {
        return sprintf(wi_t('BEFEHL.M_STOP_FEHL'), wi_e(substr((string) $r[1], 0, 200)));
    }
    return '';
}

/** Die Befehlsliste der Bruecke (bb_liste(): EINE Quelle fuer Reiter und Vorlage) oder null. $geraete: nur die
 *  Befehle dieser Geraete (Vorlage). */
function wi_befehle_liste($geraete = null)
{
    if (!wi_bruecke_laden()) {
        return null;
    }
    list($z) = bb_zuordnung_laden();
    if ($z === null) {
        return null;
    }
    list($f) = bb_zuordnung_pruefen($z);
    if ($f) {
        return null;
    }
    if ($geraete !== null) {
        $z['befehle'] = wi_bb_befehle(wi_config_read(), $geraete);
        if (!$z['befehle']) {
            return array('befehle' => array());
        }
    }
    return bb_liste($z, bb_einstellungen($z));
}

/** Vorlage "WOLF ISM NG MQTT-Befehle" (bb_vorlage()): eigener Virtueller Ausgang an den UDP-Eingang des Gateways,
 *  nur die Befehle der angehakten Geraete. Rueckgabe array(name, inhalt, anzahl) oder null. */
function wi_befehle_vorlage($geraete)
{
    $l = wi_befehle_liste($geraete);
    if ($l === null) {
        return null;
    }
    if (!$l['befehle']) {
        return array('VQ_wolf_ism_mqtt.xml', '', 0);
    }
    $port = wi_mqtt_udpinport();
    return array('VQ_wolf_ism_mqtt.xml', bb_vorlage($l, wi_localip(), $port > 0 ? $port : 11884), count($l['befehle']));
}

/** Zeile "Laeuft die Befehlsbruecke?" (Entwurf gemeinsam 2.11): array(1|0|-1, Text). Gemessen wird das Erzeugnis
 *  (zustand.json: ts, abo, Zaehler) und ob ein Dienst argumentweise laeuft - wie der Waechter. */
function wi_pruef_bruecke()
{
    if (!wi_bruecke_laden()) {
        return array(0, wi_t('BEFEHL.P_FEHLT'));
    }
    list($z, $fehler) = bb_zuordnung_laden();
    if ($z === null) {
        return array(0, sprintf(wi_t('BEFEHL.P_DEFEKT'), $fehler));
    }
    list($f) = bb_zuordnung_pruefen($z);
    if ($f) {
        return array(0, sprintf(wi_t('BEFEHL.P_DEFEKT'), $f[0]));
    }
    $c = wi_config_read();
    if (wi_cfg($c, 'befehle_mqtt_ein', '0') !== '1') {
        return array(-1, wi_t('BEFEHL.P_AUS'));
    }
    if (wi_cfg($c, 'mqtt', '1') !== '1' || wi_cfg($c, 'enable', '0') !== '1') {
        return array(-1, wi_t('BEFEHL.P_MQTT_AUS'));
    }
    if (!bb_pfade()) {
        return array(-1, wi_t('BEFEHL.P_ARCHIV'));
    }
    $zu = bb_zustand_lesen();
    $alter = ($zu && isset($zu['ts'])) ? time() - (int) $zu['ts'] : null;
    if (!bb_dienste()) {
        return array(0, wi_t('BEFEHL.P_STEHT'));
    }
    if ($alter === null || $alter > BB_WACHE_GRENZE) {
        return array(0, sprintf(wi_t('BEFEHL.P_HAENGT'), (int) $alter));
    }
    if (empty($zu['abo'])) {
        return array(0, sprintf(wi_t('BEFEHL.P_OHNE_ABO'), isset($zu['fehler']) ? (string) $zu['fehler'] : ''));
    }
    $zl = (isset($zu['zaehler']) && is_array($zu['zaehler'])) ? $zu['zaehler'] : array();
    $t = sprintf(wi_t('BEFEHL.P_LAEUFT'), date('d.m.Y H:i', isset($zu['start']) ? (int) $zu['start'] : time()),
                 isset($zl['angenommen']) ? (int) $zl['angenommen'] : 0, isset($zl['abgelehnt']) ? (int) $zl['abgelehnt'] : 0,
                 isset($zl['verworfen']) ? (int) $zl['verworfen'] : 0);
    if (!empty($zu['letzter']) && is_array($zu['letzter'])) {
        $t .= ' ' . sprintf(wi_t('BEFEHL.P_LETZTER'), (string) $zu['letzter']['name'],
                            (string) $zu['letzter']['ergebnis'], max(0, time() - (int) $zu['letzter']['zeit']));
    }
    if (!empty($zl['verworfen'])) {
        $t .= ' ' . wi_t('BEFEHL.P_VERWORFEN');
    }
    return array(1, $t);
}

/** Die Zeilen von "befehlsbruecke.php --pruefen" (bb_pruefen()); leer ohne Bruecke. */
function wi_bruecke_pruefzeilen()
{
    if (!wi_bruecke_laden()) {
        return array();
    }
    ob_start();
    bb_pruefen();
    $aus = (string) ob_get_clean();
    return array_values(array_filter(explode("\n", $aus), 'strlen'));
}

/**
 * Wertebereiche: wi_bb_plausibel() gegen %PLAUSIBEL in bin/wolf_ism8i.pl (Bauart wi_zustandstypen_pruefen()).
 * Rueckgabe array(true|false|null, Text).
 */
function wi_plausibel_pruefen()
{
    $p = wi_paths();
    $quelle = '';
    foreach (array($p['bindir'] . '/wolf_ism8i.pl', dirname(dirname(__DIR__)) . '/bin/wolf_ism8i.pl') as $k) {
        if (is_file($k)) {
            $quelle = (string) @file_get_contents($k);
            break;
        }
    }
    if ($quelle === '' || !preg_match('/my\s+%PLAUSIBEL\s*=\s*\((.*?)\);/s', $quelle, $m)) {
        return array(null, wi_t('PZ.PLAUS_UNLESBAR'));
    }
    preg_match_all("/'([^']+)'\s*=>\s*\[\s*(-?[0-9.]+)\s*,\s*(-?[0-9.]+)\s*\]/", $m[1], $t, PREG_SET_ORDER);
    $dienst = array();
    foreach ($t as $x) {
        $dienst[$x[1]] = array((float) $x[2], (float) $x[3]);
    }
    $php = array();
    foreach (wi_bb_plausibel() as $k => $b) {
        $php[$k] = array((float) $b[0], (float) $b[1]);
    }
    if (!$dienst) {
        return array(null, wi_t('PZ.PLAUS_UNLESBAR'));
    }
    $anders = array();
    foreach (array_unique(array_merge(array_keys($dienst), array_keys($php))) as $k) {
        if (!isset($dienst[$k]) || !isset($php[$k]) || $dienst[$k] !== $php[$k]) {
            $anders[] = $k;
        }
    }
    if ($anders) {
        return array(false, sprintf(wi_t('PZ.PLAUS_NEIN'), implode(', ', $anders)));
    }
    return array(true, sprintf(wi_t('PZ.PLAUS_JA'), count($php)));
}

/**
 * 3.1.27 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): Zeile im Reiter Test -
 * faellt das gespeicherte Themen-Praefix auf einen gemeinsamen Bereich unter haus/? Speichern und Zurueckspielen
 * weisen ein solches Praefix ab; ein schon gespeichertes bleibt in Betrieb und ist hier rot, grau bei ausgeschaltetem MQTT.
 * Liste und Pruefung aus dem gemeinsamen Modul haus_bereiche.php. Rueckgabe array(stand, html).
 */
function wi_pruef_praefix_haus($cfg)
{
    $p = (string) wi_cfg($cfg, 'praefix', 'wolf_ng');
    $b = hb_bereich($p);
    if ($b !== '') {
        if (!(wi_cfg($cfg, 'mqtt', '1') === '1')) {
            return array(-1, sprintf(wi_t('HAUSBEREICH.A_AUS'), strval($p), strval($b)));
        }
        return array(0, sprintf(wi_t('HAUSBEREICH.A_NEIN'), strval($p), strval($b)));
    }
    return array(1, sprintf(wi_t('HAUSBEREICH.A_JA'), strval($p)));
}

if (!function_exists('wi_meld_block')) {

/* ---------------- Statusmeldungen an SignalBot (3.1.27, gemeinsames Modul meldung.php) ----------------
 *
 * Auftrag des Hausherrn 23.11.2026, Entscheidungen 23./24.11.2026: dieselben Anlaesse wie die Ansage, eigener Haken je
 * Anlass, ab Werk aus; Sperre, Bremse und Versand im Modul. Die Erkennung laeuft auch ohne Ausgabeart, wenn eine Meldung
 * eingeschaltet ist, und legt einen Anlass hin, wenn Ansage ODER Meldung ihn will
 * (wi_meld_will()); der Sender trennt die Wege wieder (wi_meld_nur_ansage()).
 */

/** Die meldbaren Anlaesse: Name => Beschriftung (dieselben wie die Ansage). */
function wi_meld_anlaesse()
{
    return array('stoerung' => wi_t('SPRACHAUSGABE.N_STOERUNG'), 'ausfall' => wi_t('SPRACHAUSGABE.N_AUSFALL'));
}

/** Die ab-Werk-Haken der Ansage dieser Linie: so stehen auch die Haken der Meldung, solange der Block nie gespeichert ist. */
function wi_meld_haken_vorgabe()
{
    return array('stoerung' => 1, 'ausfall' => 1);
}

/** Ist der Haken dieses Anlasses fuer die ANSAGE gesetzt? */
function wi_ansage_anlass_sprache($a, $cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    return in_array((string) $a, wi_ansage_anlaesse(), true) && is_array($cfg) && isset($cfg[$a])
        && (string) $cfg[$a] === '1' && ansage_hoerbar(wi_tts(), wi_ansage_regeln($cfg), wi_ansage_k());
}

/** Der wirksame Block 'meldung' fuer den Betrieb (ungueltig gespeichert gilt als aus und wird im Formular genannt). */
function wi_meld_block($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    list($b) = meld_block(is_array($cfg) && array_key_exists('meldung', $cfg) ? $cfg['meldung'] : null, wi_meld_anlaesse(), wi_meld_haken_vorgabe());
    return $b;
}

/** Die Beanstandungen eines gespeicherten Blocks (leer = gueltig). */
function wi_meld_bean($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    list(, $f) = meld_block(is_array($cfg) && array_key_exists('meldung', $cfg) ? $cfg['meldung'] : null, wi_meld_anlaesse(), wi_meld_haken_vorgabe());
    return $f;
}

/** Will die Ansage ODER die Meldung diesen Anlass? */
function wi_meld_will($a, $cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    return wi_ansage_anlass_sprache($a, $cfg) || meld_anlass_an(wi_meld_block($cfg), (string) $a);
}

/** Der Kontext des Moduls: Datenordner (data/plugins/<ordner>, daraus der Absender) und Texte - wie bei der Ansage. */
function wi_meld_k()
{
    return wi_ansage_k();
}

/** Fiel eine Stoerung in die Sperre und haelt sie an: die Wege, auf denen sie jetzt noch einmal zu legen ist (meld_nachholen()). */
function wi_meld_nachholen($s, $stand, $jetzt)
{
    if (!function_exists('meld_nachholen')) { return ''; }
    $d = wi_ansage_ordner();
    return meld_nachholen($s, $stand, $jetzt, $d, function () use ($d, $s) {
        $c = wi_ansage_lesen();
        $a = strtok($s, '|');
        return array('block' => wi_meld_block($c), 'm' => wi_meld_block($c)['sperre_min'], 'a' => wi_ansage_regeln($c)['sperre_min'], 'ordner' => $d,
            'ansage' => wi_ansage_anlass_sprache($a, $c));
    });
}

/** Fuer die Ansage nur Eintraege, deren Ansage-Haken gesetzt ist; ein Eintrag ohne bekannten Anlass bleibt wie bisher. */
function wi_meld_nur_ansage(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    $anl = wi_meld_anlaesse();
    $aus = array();
    foreach ($l as $e) {
        if (is_array($e) && array_key_exists(meld_anlass_von($e), $anl) && !wi_ansage_anlass_sprache(meld_anlass_von($e), $cfg)) { continue; }
        $aus[] = $e;
    }
    return $aus;
}

/** Die Eintraege an SignalBot melden. Protokoll: eine Zeile, wenn gesendet oder gescheitert (nie der Text). */
function wi_meld_senden(array $l, $cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    $b = wi_meld_block($cfg);
    if (empty($b['ein']) || !$l) { return null; }
    $a = meld_regel_senden($l, $b, wi_meld_k());
    if ($a['regel'] === '' || in_array($a['regel'], array('BREMSE', 'STAND', 'ORDNER'), true)) {
        wi_ansage_zeile(meld_regel_kurz($a));
    }
    return $a;
}

/** Der Knopf "Testmeldung senden": array(angenommen, Satz). Geht an Haken, Sperre und Bremse vorbei. */
function wi_meld_test()
{
    $r = meld_testmeldung(wi_meld_k());
    wi_ansage_zeile('Testmeldung an SignalBot: ' . ($r[0] ? 'angenommen' : 'nicht angenommen'));
    return $r;
}

/** Der Block im Einstellungsformular (unter den Ansage-Regeln, im selben Formular), mit Lage und Knopf. */
function wi_meld_form_html($cfg = null)
{
    if ($cfg === null) { $cfg = wi_ansage_lesen(); }
    $e = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
    $k = wi_meld_k();
    $o = array();
    /* 3.1.27: unsichtbarer Doppel des Speicherknopfs VOR dem Knopf Testmeldung - die Eingabetaste in einem Textfeld
     * loest den ersten Absendeknopf des Formulars aus; sie soll speichern wie bisher, nicht die Testmeldung senden. */
    $o[] = '<button data-role="none" type="submit" name="save_ansage" value="1" tabindex="-1" aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden"></button>';
    $o[] = '<h3>' . $e(meld_t('TITEL', $k)) . '</h3>';
    $o[] = meld_formular_html(wi_meld_block($cfg), wi_meld_anlaesse(), array(), $k);
    list(, $lage) = meld_pruefzeile(wi_meld_block($cfg), wi_meld_bean($cfg), $k);
    $o[] = '<div class="sm-hilfe">' . $e(meld_t('F_TEST', $k) . ' ' . $lage) . '</div>';
    $o[] = '<div class="sm-knopfreihe"><button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="meld_test" value="1">'
         . $e(meld_t('K_TEST', $k)) . '</button></div>';
    return implode("\n", $o) . "\n";
}
}
