<?php
/** Schaubild der Linie: was gezeigt und bedient wird. Zeichnen, Pruefen und Senden macht schaubild.php. */
require_once __DIR__ . '/ev_lib.php';
if (PHP_SAPI !== 'cli' && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) { http_response_code(403); exit; }

if (!function_exists('ev_schaubild')) {

function ev_schaubild_mit($wert, $einheit, $stellen = 0)
{
    return schaubild_mit($wert, array('einheit' => $einheit, 'stellen' => $stellen), array('t' => 'ev_t'));
}

function ev_schaubild_uhr($ts)
{
    return date('Ymd', $ts) === date('Ymd') ? date('H:i', $ts) : schaubild_wochentag($ts, array('t' => 'ev_t')) . ' ' . date('H:i', $ts);
}

/** Ein Wert aus dem gespeicherten Zustand von EVCC oder null. */
function ev_schaubild_wert(array $roh, $pfade, $typ = 'zahl')
{
    list($w) = ev_hole($roh, $pfade);
    if ($w === null) { return null; }
    if ($typ === 'modus') { $n = array_search(strtolower(trim((string) $w)), ev_modus_liste(), true); return $n === false ? null : $n; }
    if ($typ === 'bool' || $typ === 'text') { return ev_umrechnen($typ, $w); }
    return is_numeric($w) && is_finite((float) $w) ? ev_umrechnen($typ, $w) : null;
}

/** Der Ladeplan, den dieses Plugin zuletzt gesendet hat: array(Ziel, Zeitpunkt, Sendezeit), oder null. */
function ev_schaubild_plan($lp, $soll)
{
    $lies = function ($n) { $f = ev_tmpdir() . '/' . $n; $j = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null; return is_array($j) ? $j : array(); };
    $m = $lies('befehlsbremse.json');
    $t = function ($k) use ($m, $lp) { $k .= '|' . $lp; return isset($m[$k]['t']) && is_numeric($m[$k]['t']) ? (int) $m[$k]['t'] : 0; };
    $teile = $lies('ladeplan.json');
    $p = isset($teile[(string) $lp]) && is_array($teile[(string) $lp]) ? $teile[(string) $lp] : array();
    $ab = max($t('plansoc_ziel'), $t('plansoc_stunden'));
    $ziel = isset($p['ziel']) ? $p['ziel'] : null;
    $std = isset($p['stunden']) ? $p['stunden'] : null;
    if ($t('plansoc') > $ab) {
        $ab = $t('plansoc');
        list($ziel, $std) = explode('|', (isset($m['plansoc|' . $lp]['w']) ? (string) $m['plansoc|' . $lp]['w'] : '') . '||');
    }
    if ($ab === 0 || $t('planaus') >= $ab || !is_numeric($ziel) || !is_numeric($std) || ($soll !== null && (int) $soll !== (int) $ziel)) { return null; }
    $bis = $ab + (int) round(3600 * $std);
    return $bis > time() ? array((int) $ziel, $bis, $ab) : null;
}

/** Die Ladepunkte, die EVCC meldet, Schluessel = Nummer. */
function ev_schaubild_ladepunkte(array $roh, array $c)
{
    $n = isset($roh['loadpoints']) && is_array($roh['loadpoints']) ? count($roh['loadpoints']) : 0;
    $n = min($n, (int) $c['ladepunkte'] > 0 ? (int) $c['ladepunkte'] : EV_LADEPUNKTE, EV_LADEPUNKTE);
    $aus = array();
    for ($i = 1; $i <= $n; $i++) {
        $w = function ($feld, $typ = 'zahl') use ($roh, $i) { return ev_schaubild_wert($roh, 'loadpoints.' . ($i - 1) . '.' . $feld, $typ); };
        $null = function ($x) { return $x !== null && $x > 0 ? $x : null; };
        $auto = $w('vehicleTitle', 'text');
        $x = array(
            'name' => sprintf(ev_t('BILD.LADEPUNKT'), $i), 'auto' => $auto !== null && $auto !== '' ? $auto : (string) $w('vehicleName', 'text'),
            'da' => $w('connected', 'bool'), 'laedt' => $w('charging', 'bool'), 'modus' => $w('mode', 'modus'), 'leistung' => $w('chargePower', 'kw'),
            'soc' => $w('vehicleSoc'), 'km' => $null($w('vehicleRange')), 'rest' => $null($w('chargeRemainingDuration', 'minuten')),
            'kwh' => $null($w('chargedEnergy', 'kwh')), 'sonne' => $w('sessionSolarPercentage'), 'grenze' => $null($w('limitSoc')), 'min' => $null($w('minSoc')),
            'preis' => $w('smartCostLimit', 'komma3'), 'guenstig' => $w('smartCostActive', 'bool'), 'warten' => $null($w('pvRemaining', 'minuten')), 'planziel' => $null($w('planSoc')));
        $x['plan'] = ev_schaubild_plan($i, $x['planziel']);
        $aus[$i] = $x;
    }
    return $aus;
}

function ev_schaubild_karte(array $x, $ok, array $regler)
{
    $w = array();
    if ($x['auto'] !== '' && $x['da'] === 1) { $w[] = array(ev_t('BILD.W_FAHRZEUG'), $x['auto']); }
    if ($x['modus'] !== null) { $w[] = array(ev_t('BILD.R_MODUS'), ev_schaubild_modi()[$x['modus']]); }
    if ($x['laedt'] === 1 && $x['leistung'] !== null) { $w[] = array(ev_t('BILD.W_LEISTUNG'), ev_schaubild_mit($x['leistung'], 'kW', 1)); }
    if ($x['laedt'] === 1 && $x['rest'] !== null) { $w[] = array(ev_t('BILD.W_FERTIG'), ev_schaubild_uhr(time() + 60 * $x['rest'])); }
    if ($x['kwh'] !== null && $x['da'] === 1) { $w[] = array(ev_t('BILD.W_SITZUNG'), ev_schaubild_mit($x['kwh'], 'kWh', 1)); }
    if ($x['kwh'] !== null && $x['da'] === 1 && $x['sonne'] !== null) { $w[] = array(ev_t('BILD.W_SOLAR'), ev_schaubild_mit($x['sonne'], '%')); }
    if ($x['min'] !== null) { $w[] = array(ev_t('BILD.W_MIN'), ev_schaubild_mit($x['min'], '%')); }
    if ($x['warten'] !== null) { $w[] = array(ev_t('BILD.W_WARTEN'), ev_schaubild_mit($x['warten'], 'min')); }
    if ($x['guenstig'] === 1) { $w[] = array(ev_t('BILD.W_GUENSTIG'), ev_t('SCHAUBILD.AN')); }
    if ($x['plan'] !== null) { $w[] = array(ev_t('BILD.W_PLAN'), sprintf(ev_t('BILD.PLAN_BIS'), $x['plan'][0], ev_schaubild_uhr($x['plan'][1]))); }
    elseif ($x['planziel'] !== null) { $w[] = array(ev_t('BILD.W_PLAN'), ev_schaubild_mit($x['planziel'], '%')); }
    $lage = !$ok ? 'fehler' : ($x['laedt'] === 1 ? 'an' : ($x['da'] === 0 ? 'weg' : 'aus'));
    $text = !$ok ? ev_t('BILD.Z_AUSFALL') : ($x['laedt'] === 1 ? ev_t('BILD.Z_LAEDT') : ($x['da'] === null ? '' : ev_t($x['da'] === 1 ? 'BILD.Z_DA' : 'BILD.Z_FREI')));
    return array('name' => $x['name'], 'text' => $text, 'lage' => $lage, 'werte' => $w, 'regler' => $regler);
}

function ev_schaubild_modi()
{
    return array(0 => ev_t('BILD.M_AUS'), 1 => ev_t('BILD.M_SOFORT'), 2 => ev_t('BILD.M_MINPV'), 3 => ev_t('BILD.M_PV'));
}

function ev_schaubild_fluss(array $roh, array $lps)
{
    $pv = ev_schaubild_wert($roh, array('pvPower', 'pv.power'), 'kw');
    $netz = ev_schaubild_wert($roh, array('grid.power', 'gridPower'), 'kw');
    $akku = ev_schaubild_wert($roh, array('batteryPower', 'battery.power'), 'kw');
    $haus = ev_schaubild_wert($roh, 'homePower', 'kw');
    $soc = ev_schaubild_wert($roh, array('batterySoc', 'battery.soc'));
    $l = array_filter(array_column($lps, 'leistung'), 'is_numeric');
    $laden = $l ? array_sum($l) : null;
    $k = array();
    $q = array();
    $neu = function ($id, $name, $platz, $symbol, $wert, $unter = '', $art = '') use (&$k) {
        if ($wert !== null) { $k[] = array('id' => $id, 'name' => $name, 'platz' => $platz, 'symbol' => $symbol, 'wert' => $wert, 'einheit' => 'kW', 'stellen' => 1, 'unter' => $unter, 'art' => $art); }
    };
    if ($netz === null && $pv === null) { return array($k, $q); }
    $neu('pv', ev_t('BILD.F_PV'), 'oben', 'sonne', $pv);
    $neu('netz', ev_t('BILD.F_NETZ'), 'links', 'netz', $netz === null ? null : abs($netz), abs((float) $netz) < 0.05 ? '' : ev_t($netz > 0 ? 'BILD.BEZUG' : 'BILD.EINSPEISUNG'));
    $k[] = array('id' => 'haus', 'name' => ev_t('BILD.F_HAUS'), 'platz' => 'mitte', 'symbol' => 'haus', 'wert' => $haus, 'einheit' => 'kW', 'stellen' => 1);
    $neu('akku', ev_t('BILD.SPEICHER'), 'rechts', 'speicher', $akku === null ? null : abs($akku), ($soc === null ? '' : ev_schaubild_mit($soc, '%')) . (abs((float) $akku) < 0.05 ? '' : ' ' . ev_t($akku > 0 ? 'BILD.ENTLAEDT' : 'BILD.Z_LAEDT')));
    $neu('laden', ev_t('BILD.F_LADEN'), 'unten', 'auto', $laden);
    foreach (array(array('pv', 'haus', $pv), array('netz', 'haus', $netz), array('akku', 'haus', $akku), array('haus', 'laden', $laden)) as $x) {
        if ($x[2] !== null) { $q[] = array('von' => $x[0], 'nach' => $x[1], 'wert' => $x[2], 'einheit' => 'kW', 'stellen' => 1); }
    }
    return array($k, $q);
}

/** Die Preise ab der laufenden Stunde, je Stunde das Mittel. */
function ev_schaubild_preise(array $roh)
{
    $raten = isset($roh['lox']['preis']['raten']) && is_array($roh['lox']['preis']['raten']) ? $roh['lox']['preis']['raten'] : array();
    $jetzt = time() - time() % 3600;
    $std = array();
    foreach ($raten as $r) {
        if (!is_array($r) || !isset($r[0], $r[1], $r[2]) || !is_numeric($r[0]) || !is_numeric($r[1]) || !is_numeric($r[2]) || $r[1] <= $jetzt) { continue; }
        for ($h = max($jetzt, $r[0] - $r[0] % 3600); $h < $r[1] && $h < $jetzt + 48 * 3600; $h += 3600) {
            $s = min($r[1], $h + 3600) - max($r[0], $h);
            if ($s > 0) { $std += array($h => array(0, 0)); $std[$h][0] += $s * $r[2]; $std[$h][1] += $s; }
        }
    }
    ksort($std);
    $aus = array();
    foreach ($std as $h => $x) { $aus[$h] = round($x[0] / $x[1], 4); }
    return $aus;
}

function ev_schaubild()
{
    $c = ev_config(false);
    $st = ev_state_gespeichert();
    $roh = isset($st['roh']) && is_array($st['roh']) ? $st['roh'] : array();
    $ok = !empty($st['ok']);
    $lps = ev_schaubild_ladepunkte($roh, $c);
    $preise = empty($c['tarife_ein']) ? array() : ev_schaubild_preise($roh);
    $karten = $ringe = $regler = $linien = $spuren = array();
    $ende = 0;
    foreach ($lps as $i => $x) {
        $r = ev_schaubild_regler($i, $x, $preise, $c);
        $karten[] = ev_schaubild_karte($x, $ok, array_column($r, 'id'));
        $regler = array_merge($regler, $r);
        if ($x['soc'] !== null && $x['da'] === 1 && $x['soc'] > 0) {
            $ringe[] = array('name' => $x['auto'] !== '' ? $x['auto'] : $x['name'], 'wert' => $x['soc'], 'einheit' => '%', 'unter' => $x['km'] === null ? '' : sprintf(ev_t('BILD.REICHWEITE'), ev_schaubild_mit($x['km'], 'km')),
                'art' => $x['soc'] < 10 ? 'schlecht' : ($x['soc'] < 20 ? 'warn' : 'gut'), 'marken' => $x['grenze'] === null ? array() : array(array('name' => ev_t('BILD.GRENZE'), 'wert' => $x['grenze'])));
        }
        if ($x['preis'] !== null) { $linien[sprintf('%.4F', $x['preis'])][] = $i; }
        if ($x['plan'] !== null) {
            $ende = max($ende, $x['plan'][1]);
            $spuren[] = array('name' => $x['name'], 'unter' => $x['auto'], 'strecken' => array(array('von' => $x['plan'][2], 'bis' => $x['plan'][1], 'art' => $i - 1, 'text' => sprintf(ev_t('BILD.PLAN_BIS'), $x['plan'][0], ev_schaubild_uhr($x['plan'][1])))));
        }
    }
    $soc = ev_schaubild_wert($roh, array('batterySoc', 'battery.soc'));
    if ($soc !== null && ev_schaubild_wert($roh, array('batteryPower', 'battery.power'), 'kw') !== null) {
        $vor = ev_schaubild_wert($roh, 'prioritySoc');
        $ab = ev_schaubild_wert($roh, 'bufferSoc');
        $m = array();
        if ($vor > 0) { $m[] = array('name' => ev_t('BILD.R_PRIO'), 'wert' => $vor); }
        if ($ab > 0) { $m[] = array('name' => ev_t('BILD.R_PUFFER'), 'wert' => $ab); }
        array_unshift($ringe, array('name' => ev_t('BILD.SPEICHER'), 'wert' => $soc, 'einheit' => '%', 'art' => $soc < 10 ? 'warn' : 'gut', 'marken' => $m));
        $regler[] = array('id' => 'prioritaetssoc', 'name' => ev_t('BILD.R_PRIO'), 'befehl' => 'prioritaetssoc', 'wert' => $vor, 'einheit' => '%', 'schritt' => 5, 'hilfe' => ev_t('BILD.H_PRIO'), 'http' => ev_schaubild_adresse('prioritaetssoc', 0, $c));
        $regler[] = array('id' => 'puffersoc', 'name' => ev_t('BILD.R_PUFFER'), 'befehl' => 'puffersoc', 'wert' => $ab, 'einheit' => '%', 'schritt' => 5, 'hilfe' => ev_t('BILD.H_PUFFER'), 'http' => ev_schaubild_adresse('puffersoc', 0, $c));
    }
    list($knoten, $kanten) = ev_schaubild_fluss($roh, $lps);
    $teile = array(
        array('art' => 'karten', 'id' => 'ladepunkte', 'titel' => ev_t('BILD.T_LP'), 'karten' => $karten, 'leer' => ev_t('BILD.L_LP')),
        array('art' => 'ring', 'id' => 'ladestand', 'titel' => ev_t('BILD.T_RING'), 'ringe' => $ringe, 'leer' => ev_t('BILD.L_RING')),
        ev_schaubild_preisbild($preise, $linien, $c),
        array('art' => 'zeitleiste', 'id' => 'plan', 'titel' => ev_t('BILD.T_PLAN'), 'text' => $spuren ? ev_t('BILD.X_PLAN') : '', 'von' => time() - 3600, 'bis' => max($ende, time() + 43200) + 3600, 'jetzt' => time(), 'spuren' => $spuren, 'leer' => ev_t('BILD.L_PLAN')),
        array('art' => 'fluss', 'id' => 'fluss', 'titel' => ev_t('BILD.T_FLUSS'), 'schwelle' => 0.05, 'knoten' => $knoten, 'kanten' => $kanten, 'leer' => ev_t('BILD.L_FLUSS')),
    );
    $s = ev_schaubild_statistik();
    if ($s) { $teile[] = array('art' => 'karten', 'id' => 'statistik', 'titel' => ev_t('STAT.H'), 'karten' => $s); }
    $f = !$ok && isset($st['fehler']) && is_string($st['fehler']) ? $st['fehler'] : '';
    $fatal = ev_einrichtung($st)['fatal'];
    return array('stand' => !empty($st['stand']) ? (int) $st['stand'] : null, 'alt_ab' => 3 * max(20, (int) $c['takt']),
                 'hinweis' => $f !== '' ? sprintf(ev_t('BILD.HINWEIS'), $f) : ($fatal !== '' ? 'EVCC: ' . $fatal : ''), 'teile' => $teile, 'regler' => $regler);
}

function ev_schaubild_preisbild(array $preise, array $linien, array $c)
{
    $b = array();
    $jetzt = time() - time() % 3600;
    foreach ($preise as $h => $p) {
        $tag = schaubild_wochentag($h, array('t' => 'ev_t'));
        $b[] = array('name' => date('G', $h) === '0' ? $tag : date('G', $h), 'text' => $tag . ' ' . date('H:i', $h), 'wert' => $p, 'jetzt' => $h === $jetzt);
    }
    $g = array();
    foreach ($linien as $wert => $wer) {
        $x = array('name' => sprintf(ev_t('BILD.PREIS_LP'), implode(', ', $wer)), 'wert' => (float) $wert, 'art' => 'gut');
        if (count($wer) === 1) { $x['regler'] = 'lp' . $wer[0] . '_smartcostlimit'; }
        if (!$g) { $x['zaehlen'] = 'unter'; }
        $g[] = $x;
    }
    return array('art' => 'balken', 'id' => 'preise', 'titel' => ev_t('BILD.T_PREISE'), 'text' => $b ? ev_t('BILD.X_PREISE') : '', 'einheit' => ev_t('BILD.JE_KWH'), 'stellen' => 3, 'balken' => $b, 'linien' => $g,
                 'leer' => ev_t(empty($c['tarife_ein']) ? 'BILD.L_PREISE_AUS' : 'BILD.L_PREISE'));
}

function ev_schaubild_statistik()
{
    $k = array();
    $s = ev_statistik();
    foreach (array('30d' => 'STAT.Z_30', '365d' => 'STAT.Z_365', 'thisYear' => 'STAT.Z_JAHR', 'total' => 'STAT.Z_GESAMT') as $n => $t) {
        $r = isset($s[$n]) && is_array($s[$n]) ? $s[$n] : array();
        $z = function ($x) use ($r) { return isset($r[$x]) && is_numeric($r[$x]) ? (float) $r[$x] : null; };
        if ($z('chargedKWh') === null) { continue; }
        $x = array('name' => ev_t($t), 'text' => ev_schaubild_mit($z('chargedKWh'), 'kWh', 1), 'werte' => array());
        if ($z('solarPercentage') !== null) { $x['anteil'] = $z('solarPercentage'); $x['anteil_text'] = sprintf(ev_t('BILD.SOLAR'), ev_schaubild_mit($z('solarPercentage'), '%')); }
        if ($z('avgPrice') !== null) { $x['werte'][] = array(ev_t('STAT.T_PREIS'), ev_schaubild_mit($z('avgPrice'), '', 3)); }
        if ($z('avgCo2') !== null) { $x['werte'][] = array(ev_t('STAT.T_CO2'), ev_schaubild_mit($z('avgCo2'), 'g/kWh')); }
        $k[] = $x;
    }
    return $k;
}

function ev_schaubild_regler($i, array $x, array $preise, array $c)
{
    $neu = function ($befehl, $name, array $mehr = array()) use ($i, $c) {
        return $mehr + array('id' => 'lp' . $i . '_' . $befehl, 'name' => $name, 'befehl' => '{lp}/' . $befehl, 'teile' => array('lp' => 'lp' . $i), 'http' => ev_schaubild_adresse($befehl, $i, $c));
    };
    $r = array(
        $neu('modus', ev_t('BILD.R_MODUS'), array('wert' => $x['modus'], 'werte' => ev_schaubild_modi())),
        $neu('limitsoc', ev_t('BILD.GRENZE'), array('wert' => $x['grenze'], 'anfang' => 80, 'einheit' => '%', 'schritt' => 5)),
    );
    if ($preise) {
        $alle = array_merge($preise, $x['preis'] === null ? array() : array($x['preis']));
        $r[] = $neu('smartcostlimit', ev_t('BILD.R_PREIS'), array('wert' => $x['preis'], 'anfang' => round(array_sum($preise) / count($preise), 2), 'einheit' => ev_t('BILD.JE_KWH'), 'stellen' => 3, 'schritt' => 0.005,
            'min' => min(0, floor(10 * min($alle)) / 10), 'max' => max(0.5, ceil(12 * max($alle)) / 10), 'hilfe' => ev_t('BILD.H_PREIS')));
    }
    $r[] = $neu('plansoc_ziel', ev_t('BILD.R_PLANZIEL'), array('wert' => $x['plan'] !== null ? $x['plan'][0] : $x['planziel'], 'anfang' => 80, 'einheit' => '%', 'schritt' => 5, 'rueckmeldung' => false));
    $r[] = $neu('plansoc_stunden', ev_t('BILD.R_PLANSTD'), array('wert' => null, 'anfang' => 8, 'einheit' => 'h', 'stellen' => 1, 'min' => 0.5, 'max' => 48, 'schritt' => 0.5, 'rueckmeldung' => false, 'hilfe' => ev_t('BILD.H_PLANSTD')));
    if ($x['plan'] !== null || $x['planziel'] !== null) { $r[] = $neu('planaus', ev_t('BILD.R_PLANAUS'), array('rueckmeldung' => false, 'frage' => sprintf(ev_t('BILD.F_PLANAUS'), $x['name']))); }
    return $r;
}

/** Der offene Aufruf desselben Befehls; '' ohne Aktionstoken. */
function ev_schaubild_adresse($aktion, $lp, array $c)
{
    if (!is_string($c['aktionstoken']) || $c['aktionstoken'] === '') { return ''; }
    $host = isset($_SERVER['HTTP_HOST']) && is_string($_SERVER['HTTP_HOST']) ? preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST']) : '';
    return 'http://' . ($host !== '' ? $host : (gethostname() ?: 'loxberry')) . '/plugins/' . ev_paths()['plugin'] . '/index.php?token=' . rawurlencode($c['aktionstoken']) . '&aktion=' . $aktion
         . ($lp > 0 ? '&lp=' . $lp : '') . ($aktion === 'planaus' ? '' : '&wert={w}');
}

/** Derselbe Weg wie Endpunkt und Bruecke, Kennung "schaubild" fuer die Schreiber-Wache; danach den Zustand gleich neu holen. */
function ev_schaubild_senden($aktion, $wert, $lp)
{
    $datei = ev_tmpdir() . '/state.json';
    $vor = ev_state_gespeichert();
    $e = ev_befehl_bruecke(ev_befehl_ausfuehren($aktion, array('lp' => $lp, 'wert' => (string) $wert, 'stunden' => null, 'von' => 'schaubild', 'ip' => '', 'probe' => false, 'anrufer' => 'Schaubild'), 'http'));
    clearstatcache(true, $datei);
    if (!empty($e[0]) && !empty($vor['roh']) && !is_file($datei)) {
        ev_datei_schreiben($datei, (string) json_encode($vor), 0664);
        usleep(300000);
        ev_state(true, null, 4);
    }
    return $e;
}

function ev_schaubild_befehle()
{
    $f = ev_bruecke_datei();
    if ($f === '') { return array(); }
    $z = require dirname($f) . '/befehle_zuordnung.php';
    foreach (array_keys($z['befehle']) as $n) {
        $aktion = preg_replace('#^.*/#', '', $n);
        $z['befehle'][$n]['tun'] = function ($w, $t) use ($aktion) { return ev_schaubild_senden($aktion, $w, isset($t['lp']) ? substr($t['lp'], 2) : null); };
    }
    $z['befehle']['{lp}/modus'] = array('art' => 'auswahl', 'werte' => array('0', '1', '2', '3')) + $z['befehle']['{lp}/modus'];
    return $z;
}

function ev_schaubild_sperre($befehl, $wert)
{
    $c = ev_config(false);
    if (empty($c['steuerung_ein'])) { return sprintf(ev_t('BILD.S_HAKEN'), ev_t('EINST.L_STEUERUNG')); }
    list($aktiv, $erlaubt) = ev_wache_sperre_urteil(ev_wache_einstellungen($c), 'schaubild', '');
    return $aktiv && !$erlaubt && !ev_wache_ruecknahme(preg_replace('#^.*/#', '', $befehl), $wert) ? ev_t('BILD.S_WACHE') : '';
}

function ev_schaubild_speichern($block)
{
    $c = ev_config();
    $c['schaubild'] = $block;
    return ev_config_write($c) ? true : ev_t('BILD.F_SPEICHERN');
}

function ev_schaubild_linie()
{
    return array('t' => 'ev_t', 'titel' => 'EVCC', 'bild' => 'ev_schaubild', 'cfg' => function () { return ev_config(false); },
                 'speichern' => 'ev_schaubild_speichern', 'befehle' => 'ev_schaubild_befehle', 'sperre' => 'ev_schaubild_sperre');
}
}
return ev_schaubild_linie();
