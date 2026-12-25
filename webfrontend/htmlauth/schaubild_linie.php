<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
if (!function_exists('wi_config_read')) { require_once __DIR__ . '/wi_lib.php'; }
if (!function_exists('wi_sg_lage')) { require_once __DIR__ . '/wi_sg.php'; }
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('wi_schaubild')) {

/** Gesehene Datenpunkte: Kennung => Eintrag der Tabelle mit dem letzten Wert. */
function wi_schaubild_punkte(array $c)
{
    $z = wi_zustand();
    $w = is_array($z) && isset($z['werte']) && is_array($z['werte']) ? $z['werte'] : array();
    $aus = array();
    foreach (wi_datenpunkte(wi_cfg($c, 'fw_version', '1.8')) as $d) {
        $k = (string) $d['id'];
        if (!isset($w[$k]['w']) || !is_scalar($w[$k]['w'])) { continue; }
        $d['roh'] = (string) $w[$k]['w'];
        $d['zahl'] = is_numeric($d['roh']) ? (float) $d['roh'] : null;
        $aus[$d['id']] = $d;
    }
    return $aus;
}

/** Zahl einer Programmwahl; im Zustandsabbild steht ihr Klartext. */
function wi_schaubild_programm(array $d, $fw)
{
    if ($d['zahl'] !== null) { return (string) (int) $d['zahl']; }
    $t = wi_art_tabelle($d, $fw);
    $n = is_array($t) && $d['roh'] !== '-' ? array_search($d['roh'], $t, true) : false;
    return $n === false ? null : (string) $n;
}

function wi_schaubild_programme()
{
    return array(
        'Programmwahl Heizkreis' => array('0' => wi_t('BILD.P_AUTO'), '1' => wi_t('BILD.P_HEIZ'), '2' => wi_t('BILD.P_STANDBY'), '3' => wi_t('BILD.P_SPAR')),
        'Programmwahl Mischer' => array('0' => wi_t('BILD.P_AUTO'), '1' => wi_t('BILD.P_HEIZ'), '2' => wi_t('BILD.P_STANDBY'), '3' => wi_t('BILD.P_SPAR')),
        'Programmwahl Warmwasser' => array('0' => wi_t('BILD.P_AUTO'), '2' => wi_t('BILD.P_DAUER'), '4' => wi_t('BILD.P_STANDBY')),
    );
}

function wi_schaubild()
{
    $c = wi_config_read();
    $fw = wi_cfg($c, 'fw_version', '1.8');
    $z = wi_zustand();
    $dp = wi_schaubild_punkte($c);
    $soll = function ($name, $geraet) use ($dp) {
        foreach ($dp as $d) { if ($d['name'] === $name && ($geraet === '' || $d['geraet'] === $geraet) && $d['zahl'] !== null) { return $d['zahl']; } }
        return null;
    };
    $arten = array('Kesseltemperatur' => array('KESSEL', 90, 'Kesselsolltemperatur'), 'Sammlertemperatur' => array('SAMMLER', 90, ''), 'Vorlauftemperatur Mischerkreis' => array('VORLAUF', 70, ''),
        'Warmwassertemperatur' => array('WW', 80, 'Warmwassersolltemperatur'), 'Raumtemperatur' => array('RAUM', 35, ''), 'Außentemperatur' => array('AUSSEN', 40, ''));
    $ringe = array();
    foreach ($arten as $name => $a) {
        $n = 0;
        foreach ($dp as $d) {
            if ($d['name'] !== $name || $d['zahl'] === null || $d['zahl'] < -60 || $d['zahl'] > 150 || ++$n > 2) { continue; }
            if ($a[0] === 'AUSSEN' && $n > 1) { continue; }
            $s = $a[2] === '' ? null : $soll($a[2], $a[0] === 'KESSEL' ? $d['geraet'] : '');
            $ringe[] = array('name' => wi_t('BILD.R_' . $a[0]), 'unter' => $a[0] === 'AUSSEN' ? '' : wi_bb_geraet($d['geraet']), 'wert' => $d['zahl'], 'einheit' => '°C', 'stellen' => 1,
                'min' => $a[0] === 'AUSSEN' ? -20 : ($a[0] === 'RAUM' ? 5 : 0), 'max' => $a[1], 'marken' => $s === null ? array() : array(array('name' => wi_t('BILD.SOLL'), 'wert' => $s)));
        }
    }
    $programme = wi_schaubild_programme();
    $felder = array('Programmwahl Heizkreis' => 'programm', 'Programmwahl Mischer' => 'programm', 'Sollwertkorrektur' => 'korrektur', 'Warmwassersolltemperatur' => 'wwsoll', 'Programmwahl Warmwasser' => 'wwprogramm');
    $sg = array();
    if (wi_cfg($c, 'sg_ein', '0') === '1' && wi_cfg($c, 'sg_senden', '0') === '1') {
        foreach (wi_sg_punkte($c, wi_cfg($c, 'sg_kreis', 'direkt')) as $x) { $sg[$x['id']] = true; }
    }
    $karten = array();
    $regler = array();
    foreach (array_slice(array_values(wi_sg_kreise()), 0, 4) as $i => $geraet) {
        $werte = array();
        $ids = array();
        $haupt = null;
        foreach ($dp as $d) {
            if ($d['geraet'] !== $geraet) { continue; }
            if ($d['name'] === 'Raumtemperatur' && $d['zahl'] !== null) { $werte[] = array(wi_t('BILD.R_RAUM'), schaubild_zahl($d['zahl'], 1, array('t' => 'wi_t')) . ' °C'); }
            if (!isset($felder[$d['name']])) { continue; }
            $f = $felder[$d['name']];
            $r = array('id' => 'k' . $i . '_' . $f, 'name' => wi_t('BILD.F_' . strtoupper($f)), 'befehl' => wi_bb_name($d), 'frage' => wi_t('BILD.FRAGE'), 'hilfe' => isset($sg[$d['id']]) ? wi_t('BILD.H_SG') : '');
            if (isset($programme[$d['name']])) {
                $w = wi_schaubild_programm($d, $fw);
                $r += array('werte' => $programme[$d['name']], 'wert' => $w !== null && isset($programme[$d['name']][$w]) ? $w : null);
                $text = $r['wert'] !== null ? $programme[$d['name']][$w] : ($d['roh'] !== '' ? $d['roh'] : '–');
                if ($f === 'programm') { $haupt = $w; }
            } else {
                $r += array('wert' => $d['zahl'], 'einheit' => $d['einheit'], 'stellen' => $f === 'korrektur' ? 1 : 0, 'schritt' => $f === 'korrektur' ? 0.5 : 1);
                $text = $d['zahl'] === null ? '–' : schaubild_zahl($d['zahl'], 1, array('t' => 'wi_t')) . ' ' . $d['einheit'];
            }
            if (count($regler) < 12) { $regler[] = $r; $ids[] = $r['id']; } else { $werte[] = array($r['name'], $text); }
        }
        if ($ids || $werte) { $karten[] = array('name' => wi_bb_geraet($geraet), 'text' => trim((string) strstr($geraet, '+'), '+ '), 'lage' => $haupt === '2' ? 'aus' : 'an', 'werte' => $werte, 'regler' => $ids); }
    }
    $teile = array(
        array('art' => 'ring', 'id' => 'temperaturen', 'titel' => wi_t('BILD.T_TEMP'), 'ringe' => $ringe, 'leer' => wi_t('BILD.LEER_TEMP')),
        array('art' => 'karten', 'id' => 'kreise', 'titel' => wi_t('BILD.T_KREISE'), 'karten' => $karten, 'leer' => wi_t('BILD.LEER_KREISE')));
    $l = wi_sg_lage($c);
    $stunde = time() - time() % 3600;
    $b = array();
    foreach ($l['preise'] as $ts => $ct) {
        if ($ts < $stunde - 7200 || count($b) >= 48) { continue; }
        $x = array('name' => date('G', $ts) === '0' ? schaubild_wochentag($ts, array('t' => 'wi_t')) : date('G', $ts), 'text' => schaubild_wochentag($ts, array('t' => 'wi_t')) . ' ' . date('H:i', $ts), 'wert' => (float) $ct, 'jetzt' => $ts === $stunde);
        if (wi_sg_im_fenster($l['fenster'], $ts)) { $x['art'] = 'gut'; $x['text'] .= ', ' . wi_t('SG.LAGE_LADEN'); }
        $b[] = $x;
    }
    $lage = $l['ein'] ? sprintf(wi_t('BILD.X_SG'), wi_t('SG.LAGE_' . strtoupper($l['lage']))) . ' ' . wi_t($l['senden'] ? 'BILD.X_SENDET' : 'BILD.X_RECHNET') : wi_t('BILD.X_SGAUS');
    $teile[] = array('art' => 'balken', 'id' => 'sg', 'titel' => wi_t('BILD.T_SG'), 'text' => $lage, 'einheit' => 'ct/kWh', 'stellen' => 1, 'balken' => $b, 'leer' => wi_t('BILD.LEER_SG'));
    if ($b) {
        $regler[] = array('id' => 'sg_stunden', 'name' => wi_t('BILD.R_STUNDEN'), 'einstellung' => true, 'art' => 'ganz', 'min' => 0, 'max' => 24, 'einheit' => 'h', 'wert' => (int) wi_cfg($c, 'sg_stunden', '4'), 'hilfe' => wi_t('BILD.H_STUNDEN'));
        $regler[] = array('id' => 'sg_block', 'name' => wi_t('BILD.R_BLOCK'), 'einstellung' => true, 'art' => 'ganz', 'min' => 1, 'max' => 12, 'einheit' => 'h', 'wert' => (int) wi_cfg($c, 'sg_block', '2'));
    }
    return array('stand' => is_array($z) && !empty($z['zeit']) ? (int) $z['zeit'] : null, 'alt_ab' => 3600, 'hinweis' => is_array($z) && empty($z['online']) ? wi_t('BILD.G_ISM8') : '', 'teile' => $teile, 'regler' => $regler);
}

function wi_schaubild_sperre($befehl, $wert)
{
    if (wi_cfg(wi_config_read(), 'enable', '0') !== '1') { return wi_t('BILD.G_SERVER'); }
    $z = wi_zustand();
    return is_array($z) && !empty($z['online']) ? '' : wi_t('BILD.G_ISM8');
}

function wi_schaubild_einstellen($id, $wert)
{
    if (!in_array($id, array('sg_stunden', 'sg_block'), true)) { return wi_t('BILD.F_SPEICHERN'); }
    $c = wi_config_read();
    if (!wi_wert_taugt($id, $wert)) { return strip_tags(sprintf(wi_t('MELDUNG.SG_WERT'), $id, $wert, wi_cfg($c, $id, wi_defaults()[$id]))); }
    $c[$id] = $wert;
    foreach (wi_sg_querpruefung($c) as $q) { return strip_tags($q[1]); }
    return wi_config_write($c) ? true : wi_t('BILD.F_SPEICHERN');
}

function wi_schaubild_linie()
{
    static $L = null;
    if ($L !== null) { return $L; }
    $L = array(
        't' => 'wi_t',
        'titel' => 'WOLF ISM NG',
        'bild' => 'wi_schaubild',
        'cfg' => 'wi_ansage_lesen',
        'speichern' => function ($block) {
            $a = wi_ansage_lesen();
            $a['schaubild'] = $block;
            return wi_ansage_schreiben($a) ? true : wi_t('BILD.F_SPEICHERN');
        },
        'befehle' => function () {
            $f = basename(dirname(__DIR__)) === 'plugins' ? wi_paths()['home'] . '/bin/plugins/' . wi_paths()['plugin'] : dirname(__DIR__, 2) . '/bin';
            if (!is_file($f . '/befehle_zuordnung.php')) { return array(); }
            $z = require $f . '/befehle_zuordnung.php';
            $p = wi_schaubild_programme();
            foreach (wi_datenpunkte(wi_cfg(wi_config_read(), 'fw_version', '1.8')) as $d) {
                $n = wi_bb_name($d);
                if (isset($p[$d['name']], $z['befehle'][$n])) { $z['befehle'][$n]['art'] = 'auswahl'; $z['befehle'][$n]['werte'] = array_map('strval', array_keys($p[$d['name']])); }
            }
            return $z;
        },
        'sperre' => 'wi_schaubild_sperre',
        'einstellen' => 'wi_schaubild_einstellen',
    );
    return $L;
}

}
return wi_schaubild_linie();
