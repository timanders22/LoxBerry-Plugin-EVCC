<?php
/**
 * EVCC fuer LoxBerry - Bedienoberflaeche
 *
 * NUR Oberflaeche. Der Datenabruf laeuft in bin/ev_abruf.php, der Endpunkt
 * fuer Loxone in webfrontend/html/index.php. Drei Aufgaben, drei Dateien.
 */

require_once __DIR__ . '/eingaben.php';
eingaben_pruefen(array('tts_ziel_art' => 1, 'tts_ziel_ein' => 1, 'tts_ziel_laut' => 1, 'tts_ziel_loeschen' => 1,
    'tts_ziel_sprache' => 1, 'tts_ziel_wo' => 1));
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
require_once __DIR__ . '/ev_lib.php';
require_once __DIR__ . '/ev_test.php';

/* JEDE Variable im Hauptteil traegt das Plugin-Kuerzel - niemals nur $p.
 *
 * loxberry_system.php setzt beim Einbinden ein eigenes $p in den Bereich des
 * Aufrufers: array("", "libs", "phplib", "loxberry_system.php"). Bis 0.9.10
 * stand hier $p, und Zeile 16 las danach $p['home'] aus genau diesem Feld -
 * also nichts. Gesucht wurde daraufhin /libs/phplib/loxberry_web.php, das es
 * nirgends gibt: die GESAMTE Oberflaeche brach mit einem fatalen Fehler ab,
 * auf dem Geraet als HTTP 500 mit leerem Rumpf. Gemessen unter PHP 7.4 und
 * 8.4, beide Male 0 Zeichen Ausgabe.
 *
 * REGELN_2 nennt EVCC dafuer beim Namen ("genau drei hiessen $p: EVCC,
 * SignalBot und WaermepumpeCloud"); die beiden anderen waren berichtigt.
 *
 * Deshalb: eigener Name, Wert VOR dem Einbinden retten, und danach neu holen. */
$ev_p = ev_paths();
$ev_home = (string) $ev_p['home'];
if ($ev_home !== '' && file_exists($ev_home . '/libs/phplib/loxberry_system.php')) {
    require_once $ev_home . '/libs/phplib/loxberry_system.php';
    if (file_exists($ev_home . '/libs/phplib/loxberry_web.php')) {
        require_once $ev_home . '/libs/phplib/loxberry_web.php';
    }
    $ev_p = ev_paths();   // nach dem Einbinden neu holen
}

/* Wie stand die Konfiguration da, BEVOR ev_config() sie heilen konnte? (O6)
 * Der Reiter Test zeigt das in der Zeile "Ist die Konfiguration heil?"; nach
 * dem ersten ev_config() waere die Frage schon beantwortet und die Antwort
 * immer "ok". */
$GLOBALS['ev_konfig_lage_vorher'] = ev_konfig_lage();

/* Wer einen Reiter hinzufuegt, muss DREI Stellen mitziehen: die Reiterleiste,
   den Bereich (sm-seite mit gleicher id) und diese Positivliste. Fehlt der
   Name hier, springt die Seite nach jedem Absenden zurueck auf Einstellungen.

   Die Leiste bleibt bewusst AUSGESCHRIEBEN und wird nicht aus ev_reiter()
   erzeugt: eine PHP-Schleife macht hausstandard_pruefen.py blind, und genau
   dieser Fehler steht zweimal in REGELN_1. Die Aufloesung ist nicht
   "Schleife oder Hand", sondern ausschreiben UND die Uebereinstimmung im
   Reiter Test nachpruefen lassen - das tut ev_reiter_abgleich(). */
$ev_muster = '/^tab-(settings|schaubild|mqtt|loxone|test|log)\z/';
$ev_tab = preg_match($ev_muster, (string) (isset($_POST['activetab']) ? $_POST['activetab'] : ''))
    ? (string) $_POST['activetab'] : 'tab-settings';
if (isset($_GET['form']) && preg_match($ev_muster, 'tab-' . $_GET['form'])) {
    $ev_tab = 'tab-' . $_GET['form'];
}

$ev_post = (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') === 'POST';
$ev_meldungen = array();
$ev_fehler = array();
/* X-2 (Regeln/04): die Eingaben eines abgewiesenen Formulars und die Namen
 * der beanstandeten Felder - sie reisen mit der Einmalmeldung. */
$ev_eingaben = array();
$ev_bean = array();

/* ---------------------------------------------------------------- *
 * Der Wachposten - EIN Posten, vor allen Handlern.
 * Abgewiesen heisst gemeldet, und es wird NICHTS ausgefuehrt: $_POST
 * wird geleert, nur der aktive Reiter bleibt stehen, damit der Bediener
 * nach der Abweisung dort steht, wo er war.
 * ---------------------------------------------------------------- */
$ev_wache = ev_wachposten();
if ($ev_wache !== '') {
    $ev_reiter_merk = isset($_POST['activetab']) && is_string($_POST['activetab'])
        ? (string) $_POST['activetab'] : null;
    $_POST = array();
    if ($ev_reiter_merk !== null) {
        $_POST['activetab'] = $ev_reiter_merk;
    }
    $ev_fehler[] = $ev_wache;
}

/* ==================================================================
 * DIE HANDLER STEHEN VOR lbheader() - DAS IST BAUVORSCHRIFT
 * ==================================================================
 *
 * Stand der Kopf davor, war er beim Aufruf von header() schon
 * geschrieben - "Cannot modify header information", und der Knopf
 * "Einstellungen sichern" lieferte eine Seite mit angehaengtem JSON
 * statt einer Datei.
 *
 * Am PHP-CLI ist das unsichtbar: header() ist dort wirkungslos und
 * headers_sent() immer falsch. Und wer OHNE gueltiges Formularmerkmal
 * misst, wird vom Wachposten abgewiesen, bevor der Handler anlaeuft.
 * Beides hat den Fehler lange verdeckt.
 *
 * Reihenfolge: Bibliothek, Konfiguration, Wachposten, Reiterwahl,
 * ALLE Handler samt Downloads, dann erst lbheader(), dann HTML.
 * ================================================================== */
/* ================= Vorlage herunterladen =================
   Vor jeder Ausgabe, sonst stehen HTML-Reste in der XML-Datei. */
if ($ev_post && isset($_POST['vorlage'])) {
    list($ev_vname, $ev_vinhalt) = ($_POST['vorlage'] === 'aus') ? ev_vorlage_aus() : ev_vorlage_ein();
    while (ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/x-download');
    header('Content-Disposition: attachment; filename="' . $ev_vname . '"');
    echo $ev_vinhalt;
    exit;
}

/* ================= Vorlage der MQTT-Befehle (Gruppe 4 / MQTT, 0.9.45) =================
   Eigener Ausgang "EVCC MQTT-Befehle" aus der Tabelle der Befehlsbruecke (bb_vorlage(), ev_befehle_vorlage()).
   Liest nur. */
if ($ev_post && isset($_POST['vorlage_bb'])) {
    $ev_bv = ev_befehle_vorlage();
    if (is_array($ev_bv)) {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/x-download');
        header('Content-Disposition: attachment; filename="' . $ev_bv[0] . '"');
        echo $ev_bv[1];
        exit;
    }
    $ev_fehler[] = ev_t('BEFEHL.FEHLER_VORLAGE');
    $ev_tab = 'tab-loxone';
}

/* ================= Protokoll leeren =================
   Nur mit Haken, und die Meldung haengt am Rueckgabewert (O11, seit 0.9.34).
   Bis 0.9.33 leerte der Knopf ohne Rueckfrage und sagte nichts - auch nicht,
   wenn das Schreiben scheiterte (Pruefbericht oberflaeche, Befund 17). */
if ($ev_post && isset($_POST['clearlog'])) {
    if (empty($_POST['clearlog_ok'])) {
        $ev_fehler[] = ev_t('LOG.LEEREN_HAKEN');
    } else {
        $ev_lf = ev_paths()['log'];
        @mkdir(dirname($ev_lf), 0775, true);
        $ev_lz = '[' . date('Y-m-d H:i:s') . "] Protokoll geleert (Oberflaeche)\n";
        if (@file_put_contents($ev_lf, $ev_lz) === strlen($ev_lz)) {
            $ev_meldungen[] = ev_t('LOG.GELEERT');
        } else {
            $ev_fehler[] = sprintf(ev_t('LOG.LEEREN_FEHL'), ev_e($ev_lf));
        }
    }
    $ev_tab = 'tab-log';
}

/* ================= Test-Aktionen ================= */
if ($ev_post && isset($_POST['testaktion'])) {
    list($ev_ok, $ev_text) = ev_test_aktion((string) $_POST['testaktion']);
    if ($ev_ok) { $ev_meldungen[] = $ev_text; } else { $ev_fehler[] = $ev_text; }
    $ev_tab = 'tab-test';
}

/* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): die Knoepfe "Testansage an Ziel n" schicken ansage_test_ziel=n - es spricht
 * nur dieses Ziel; der bisherige Knopf spricht an alle Ziele gleichzeitig. Eine unbrauchbare Nummer spricht nichts. */
/* 0.9.66: Testmeldung an SignalBot (Knopf unter den Ansage-Regeln). */
if ($ev_post && isset($_POST['meld_test'])) {
    list($meld_ok, $meld_satz) = ev_meld_test();
    if ($meld_ok) { $ev_meldungen[] = ev_e($meld_satz); } else { $ev_fehler[] = ev_e($meld_satz); }
    $ev_tab = 'tab-test';
}
if ($ev_post && (isset($_POST['ansage_test']) || isset($_POST['ansage_test_ziel']))) {
    $ev_tk = ev_ansage_k();
    $ev_tnur = (isset($_POST['ansage_test_ziel']) && ev_mit_zielen()) ? ansage_test_ziel($_POST) : 0;
    if (isset($_POST['ansage_test_ziel']) && $ev_tnur === 0) {
        $ev_tr = array('stand' => 0, 'kennung' => 'ZIEL_UNBEKANNT|-', 'art' => '-', 'http' => 0, 'zeile' => '', 'zeichen' => 0);
    } elseif ($ev_tnur >= 1) {
        $ev_tr = ansage_testansage(ev_ansage_vor_ort(), $ev_tk, $ev_tnur);
    } else {
        $ev_tr = ansage_testansage(ev_ansage_vor_ort(), $ev_tk);
    }
    ev_log('Testansage' . ($ev_tnur >= 1 ? ' an Ziel ' . $ev_tnur : '') . ': ' . ansage_kurz($ev_tr));
    if ($ev_tr['stand'] === 1) {
        $ev_meldungen[] = ev_e(ev_t('DURCHSAGE.M_TEST_OK'));
    } elseif ($ev_tr['stand'] === -1) {
        $ev_meldungen[] = sprintf(ev_e(ev_t('DURCHSAGE.M_TEST_NICHTS')), ev_e(ansage_kennung_text($ev_tr['kennung'], $ev_tk)));
    } else {
        $ev_fehler[] = sprintf(ev_e(ev_t('DURCHSAGE.M_TEST_FEHL')), ev_e(ansage_kennung_text($ev_tr['kennung'], $ev_tk)));
    }
    $ev_tab = 'tab-test';
}

/* ================= Einstellungen speichern =================
   Beanstandungen werden GESAMMELT, nicht ueberschrieben: eine einzelne
   Zuweisung verschluckt die vorherigen, und der Benutzer korrigiert dann
   einen Fehler nach dem anderen. */
if ($ev_post && isset($_POST['speichern']) && !isset($_POST['meld_test'])) {     // 0.9.66: der Knopf Testmeldung (im selben Formular) speichert nicht
    $ev_cfg = ev_config();

    $ev_url = trim((string) (isset($_POST['url']) ? $_POST['url'] : ''));
    if ($ev_url === '' || !preg_match('#^https?://[A-Za-z0-9\.\-]+(:[0-9]{1,5})?(/\S*)?$#', $ev_url)) {
        $ev_fehler[] = ev_t('EINST.FEHLER_URL');
        $ev_bean[] = 'url';
    } else {
        $ev_cfg['url'] = rtrim($ev_url, '/');
    }

    /* Das Passwort wird NICHT auf einen Zeichenvorrat eingeschraenkt - es
     * darf Sonderzeichen enthalten. Aber Steuerzeichen kommen heraus.
     *
     * Es geht als 'Authorization: Bearer ...' in eine HTTP-Kopfzeile, und
     * der Ersatzweg ohne php-curl setzt die Kopfzeilen mit "\r\n"
     * zusammen. Gemessen an 0.9.26: ein Passwort mit CRLF erzeugte dort
     * eine VIERTE Kopfzeile. Das ist die Hausform - nichts hart filtern,
     * aber Steuerzeichen und Leerraum an den Raendern entfernen.
     *
     * Ein leeres Feld loescht nichts: sonst waere das Passwort nach jedem
     * Speichern weg, weil es aus Sicherheitsgruenden nicht angezeigt wird. */
    /* Das Passwort: Steuerzeichen und Leerzeichen am Rand werden ABGEWIESEN,
     * mit dem Satz, der zum Fehler passt (O2, seit 0.9.34). Bis 0.9.33 hiess
     * es auch bei " geheim" (Leerzeichen am Rand), es enthalte Steuerzeichen
     * (Pruefbericht oberflaeche, Befund 3). Am Rand ginge ein Leerzeichen in
     * der Kopfzeile 'Authorization: Bearer ...' verloren. */
    if (isset($_POST['passwort']) && is_string($_POST['passwort']) && (string) $_POST['passwort'] !== '') {
        $ev_pw = (string) $_POST['passwort'];
        if (preg_match('/[\x00-\x1F\x7F]/', $ev_pw)) {
            $ev_fehler[] = ev_t('EINST.FEHLER_PASSWORT_ZEICHEN');
            $ev_bean[] = 'passwort';
        } elseif ($ev_pw !== trim($ev_pw)) {
            $ev_fehler[] = ev_t('EINST.FEHLER_PASSWORT_RAND');
            $ev_bean[] = 'passwort';
        } elseif (!ev_wert_pruefen('passwort', $ev_pw)) {
            $ev_fehler[] = ev_t('EINST.FEHLER_PASSWORT_LANG');
            $ev_bean[] = 'passwort';
        } else {
            $ev_cfg['passwort'] = $ev_pw;
        }
    }
    if (!empty($_POST['passwort_loeschen'])) { $ev_cfg['passwort'] = ''; }

    /* Takt, Ladepunkte, Fahrzeuge: ABGEWIESEN statt gerundet (O2, seit
     * 0.9.34). Bis 0.9.33 wurde aus 15.7 still 15, aus 20abc 20 und aus 1.9
     * ein Ladepunkt - gemeldet als "Einstellungen gespeichert" (Pruefbericht
     * oberflaeche, Befund 2). Dieselbe Regel wie beim Zurueckspielen. */
    $ev_lp_alt = (int) $ev_cfg['ladepunkte'];
    $ev_fz_alt = (int) $ev_cfg['fahrzeuge'];
    foreach (array('takt' => array('EINST.L_TAKT', 5, 60),
                   'ladepunkte' => array('EINST.L_LADEPUNKTE', 0, EV_LADEPUNKTE),
                   'fahrzeuge' => array('EINST.L_FAHRZEUGE', 0, EV_FAHRZEUGE)) as $ev_k => $ev_r) {
        $ev_roh = (isset($_POST[$ev_k]) && is_string($_POST[$ev_k])) ? (string) $_POST[$ev_k] : '';
        if (!ev_wert_pruefen($ev_k, $ev_roh)) {
            $ev_fehler[] = sprintf(ev_t('EINST.FEHLER_GANZZAHL'), ev_t($ev_r[0]), $ev_r[1], $ev_r[2]);
            $ev_bean[] = $ev_k;
        } else {
            $ev_cfg[$ev_k] = (int) $ev_roh;
        }
    }

    /* mqtt_ein und mqtt_topic werden hier NICHT mehr angefasst: sie
     * wohnen im Reiter MQTT und haben dort ein eigenes Formular. Die
     * Konfiguration kommt aus ev_config(), die Werte ueberleben also
     * unveraendert. */

    $ev_cfg['tarife_ein'] = isset($_POST['tarife_ein']) ? 1 : 0;
    $ev_cfg['steuerung_ein'] = isset($_POST['steuerung_ein']) ? 1 : 0;
    $ev_cfg['update_ein'] = isset($_POST['update_ein']) ? 1 : 0;

    /* Schreiber-Wache (Energie-1 C1, Entscheidung Nr. 25). Abgewiesen statt
     * zurechtgebogen (Nr. 16/19): nichts wird gespeichert, das Feld ist markiert,
     * die Eingabe kommt zurueck (X-2). Still bleibt nur Leerraum am Rand.
     * Dieselbe Regel wie beim Zurueckspielen (ev_wert_pruefen, ev_wache_kreuz). */
    $ev_cfg['wache_ein'] = isset($_POST['wache_ein']) ? 1 : 0;
    $ev_cfg['wache_lb_melden'] = isset($_POST['wache_lb_melden']) ? 1 : 0;
    $ev_cfg['wache_sperren_ein'] = isset($_POST['wache_sperren_ein']) ? 1 : 0;
    $ev_wfr = (isset($_POST['wache_fenster_min']) && is_string($_POST['wache_fenster_min']))
        ? trim((string) $_POST['wache_fenster_min']) : '';
    if (!ev_wert_pruefen('wache_fenster_min', $ev_wfr)) {
        $ev_fehler[] = sprintf(ev_t('EINST.FEHLER_GANZZAHL'), ev_t('EINST.L_WACHE_FENSTER'), 1, 120);
        $ev_bean[] = 'wache_fenster_min';
    } else {
        $ev_cfg['wache_fenster_min'] = (int) $ev_wfr;
    }
    $ev_wer = (isset($_POST['wache_erlaubt']) && is_string($_POST['wache_erlaubt']))
        ? trim((string) $_POST['wache_erlaubt']) : '';
    list(, $ev_wef) = ev_wache_liste($ev_wer);
    if (strlen($ev_wer) > 512) {
        $ev_fehler[] = ev_t('EINST.FEHLER_WACHE_LANG');
        $ev_bean[] = 'wache_erlaubt';
    } elseif ($ev_wef || !ev_wert_pruefen('wache_erlaubt', $ev_wer)) {
        $ev_fehler[] = sprintf(ev_t('EINST.FEHLER_WACHE_LISTE'),
            ev_e(implode(', ', array_slice($ev_wef ? $ev_wef : array('?'), 0, 4))));
        $ev_bean[] = 'wache_erlaubt';
    } elseif (ev_wache_kreuz(array('wache_sperren_ein' => $ev_cfg['wache_sperren_ein'], 'wache_erlaubt' => $ev_wer))) {
        $ev_fehler[] = ev_t('EINST.FEHLER_WACHE_LEER');
        $ev_bean[] = 'wache_sperren_ein';
        $ev_bean[] = 'wache_erlaubt';
    } else {
        $ev_cfg['wache_erlaubt'] = $ev_wer;
    }

    /* Nr. 36 b (Stufe 2): die Ansage. Jede Beanstandung verhindert das Speichern (Nr. 16); kein
     * Sprechtoken steht in einer Meldung, ein leeres Tokenfeld heisst "behalten". */
    $ev_tmangel = array();
    $ev_tbean = array();
    $ev_thl = array();     // Welle Mehrfach-Ziele (0.9.48): Hinweise des Moduls, nach dem Speichern (escaped) in die Meldungen
    $ev_thinw = array();     // Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Hinweise des Moduls, die das Speichern nicht verhindern
    $ev_tneu = ansage_formular_lesen($_POST, ev_tts($ev_cfg), $ev_tmangel, $ev_tbean,
                                     array('modi' => ev_ansage_modi(), 'ziele' => ev_mit_zielen(), 'token_vor_ort' => true, 'aus_gewinnt' => true), ev_ansage_k(), $ev_thinw);
    list($ev_cfg['ansage_regeln']) = ansage_regeln_formular($_POST, ev_ansage_regeln($ev_cfg), array(), $ev_tmangel, $ev_tbean, ev_ansage_k());
    // 0.9.66: der Block 'Meldungen an SignalBot' (eine Beanstandung haelt das Speichern an, wie die Ansage)
    $ev_cfg['meldung'] = meld_formular_lesen($_POST, isset($ev_cfg['meldung']) ? $ev_cfg['meldung'] : null, ev_meld_anlaesse(), $ev_tmangel, $ev_tbean, ev_meld_k(), ev_meld_haken_vorgabe());     // S2: Wann gesprochen wird (Stamm)
    // 0.9.53: ein eingetipptes oder geloeschtes Sprechtoken ist nicht mehr vom Nachbarn; bis 0.9.52 ueberschrieb es der naechste Abgleich.
    $ev_cfg['ansage_token_herkunft'] = ansage_token_herkunft_formular($_POST, isset($ev_cfg['ansage_token_herkunft']) ? $ev_cfg['ansage_token_herkunft'] : array());
    foreach ($ev_tmangel as $ev_tm) { $ev_fehler[] = ev_e($ev_tm['text']); }
    foreach ($ev_tbean as $ev_tb) { $ev_bean[] = ev_ziele_x2_name($ev_tb); }     // 0.9.48: name[N] -> name.N
    if (!$ev_tmangel) { $ev_cfg['tts'] = $ev_tneu; }
    foreach (ev_ansage_anlaesse() as $ev_ak) { $ev_cfg[$ev_ak] = isset($_POST[$ev_ak]) ? 1 : 0; }

    /* Abgewiesen: die Eingaben reisen zurueck ins Formular (X-2). */
    if ($ev_fehler) {
        $ev_eingaben = ev_eingaben_sammeln('speichern', $ev_bean);
    }
    if (!$ev_fehler) {
        if (ev_config_write($ev_cfg)) {
            $ev_meldungen[] = ev_t('EINST.GESPEICHERT');
            foreach ($ev_thinw as $ev_th) { $ev_thl[] = $ev_th['text']; }     // Welle Mehrfach-Ziele: erst nach dem Speichern
            foreach ($ev_thl as $ev_th1) { $ev_meldungen[] = ev_e($ev_th1); }
            ev_log('Einstellungen gespeichert');
            /* Gruppe 4 / MQTT (0.9.45): die Befehlsbruecke sofort schalten (Entwurf ev 3.3). */
            $ev_bruecke_melden = true;
            /* Weniger Ladepunkte oder Fahrzeuge: deren retained Themen raeumen
             * (M3, seit 0.9.34) - sonst stuenden sie fuer immer im Broker. */
            foreach (ev_mqtt_abraeumen_nach(array('mqtt_topic' => $ev_cfg['mqtt_topic'],
                         'mqtt_ein' => $ev_cfg['mqtt_ein'], 'ladepunkte' => $ev_lp_alt,
                         'fahrzeuge' => $ev_fz_alt), $ev_cfg) as $ev_a) {
                if ($ev_a[1] === '') { continue; }
                if ($ev_a[0] === 0) { $ev_meldungen[] = $ev_a[1]; } else { $ev_fehler[] = $ev_a[1]; }
            }
        } else {
            $ev_fehler[] = sprintf(ev_t('EINST.FEHLER_SPEICHERN'), ev_e(ev_paths()['config']));
            // Nicht gespeichert: auch dann bleiben die Eingaben stehen (X-2).
            $ev_eingaben = ev_eingaben_sammeln('speichern', array());
        }
    }
    $ev_tab = 'tab-settings';
}

/* ---------------- MQTT (eigener Reiter, eigenes Formular) ----------------
 *
 * Eigenes Formular UND eigener Handler gehoeren zusammen. Loesten beide
 * Formulare denselben Handler aus, setzte dieser die Haken des jeweils
 * nicht abgeschickten Formulars per isset() auf 0 - der Benutzer verloere
 * Werte, die er nie gesehen hat. */
if ($ev_post && isset($_POST['save_mqtt'])) {
    $ev_mcfg = ev_config();
    $ev_m_alt_ein = !empty($ev_mcfg['mqtt_ein']);
    $ev_m_alt_topic = (string) $ev_mcfg['mqtt_topic'];
    $ev_mcfg['mqtt_ein'] = isset($_POST['mqtt_ein']) ? 1 : 0;
    /* Gruppe 4 / MQTT (0.9.45): Befehle ueber MQTT annehmen (Befehlsbruecke), ab Werk aus. */
    $ev_mcfg['befehle_mqtt_ein'] = isset($_POST['befehle_mqtt_ein']) ? 1 : 0;
    /* ABGEWIESEN statt verbogen (O2, seit 0.9.34): bis 0.9.33 wurden
     * Anfuehrungszeichen still entfernt (evcc"2lox wurde evcc2lox) und
     * Schraegstriche am Rand abgeschnitten (Pruefbericht oberflaeche,
     * Befund 2). Dieselbe Regel wie beim Zurueckspielen (ev_wert_pruefen). */
    $ev_mtopic = (isset($_POST['mqtt_topic']) && is_string($_POST['mqtt_topic'])) ? (string) $_POST['mqtt_topic'] : '';
    if (!ev_wert_pruefen('mqtt_topic', $ev_mtopic)) {
        $ev_fehler[] = ev_t('EINST.FEHLER_TOPIC');
        $ev_bean[] = 'mqtt_topic';
    } elseif (hb_bereich($ev_mtopic) !== '' && $ev_mtopic !== (string) $ev_mcfg['mqtt_topic']) {   // nur NEUE Eingaben: ein schon gespeichertes Praefix sperrt das Speichern
        // des Reiters nicht (Regeln/07; Bauart Einspeisebremse 0.9.25)
        /* 0.9.66 (Entscheidung des Hausherrn 23.11.2026 "Nur gemeinsame Bereiche", Regeln/07): kein Praefix auf einem
         * gemeinsamen Bereich unter haus/ - nur hier und beim Zurueckspielen, nicht in der Pruefung beim Lesen der
         * Konfiguration: ein schon gespeichertes bleibt in Betrieb, der Reiter Test meldet es. */
        $ev_fehler[] = sprintf(ev_t('HAUSBEREICH.FEHLER'), ev_e($ev_mtopic), ev_e(hb_bereich($ev_mtopic)));
        $ev_bean[] = 'mqtt_topic';
    } else {
        $ev_mcfg['mqtt_topic'] = $ev_mtopic;
    }
    $ev_mvoll = (isset($_POST['mqtt_vollsend_min']) && is_string($_POST['mqtt_vollsend_min'])) ? (string) $_POST['mqtt_vollsend_min'] : '';
    if (!ev_wert_pruefen('mqtt_vollsend_min', $ev_mvoll)) {
        $ev_fehler[] = ev_t('EINST.FEHLER_VOLLSEND');
        $ev_bean[] = 'mqtt_vollsend_min';
    } else {
        $ev_mcfg['mqtt_vollsend_min'] = (int) $ev_mvoll;
    }
    /* Abgewiesen: die Eingaben reisen zurueck ins Formular (X-2). */
    if ($ev_fehler) {
        $ev_eingaben = ev_eingaben_sammeln('save_mqtt', $ev_bean);
    }
    if (!$ev_fehler) {
        if (ev_config_write($ev_mcfg)) {
            $ev_meldungen[] = ev_t('EINST.GESPEICHERT');
            /* Gruppe 4 / MQTT (0.9.45): Gateway-Abo auf das Praefix nachfuehren (E6), Bruecke schalten. */
            ev_abo_datei($ev_mcfg['mqtt_topic'], true);
            $ev_bruecke_melden = true;
            /* Abraeumen (M3, seit 0.9.34): beim Praefixwechsel das ALTE
             * Praefix, beim Abschalten das eingestellte - mit Ruecklesen am
             * Broker und einem Satz hier. ERST schreiben, dann raeumen: ein
             * Abruf, der gerade laeuft, nimmt ab seinem naechsten Durchlauf
             * die neue Einstellung; was er noch unter dem alten Praefix
             * sendet, fangen die Runden mit Ruecklesen ab. Bis 0.9.33 blieben
             * die Zustaende unter dem alten Praefix fuer immer stehen
             * (Pruefbericht mqtt, B3). */
            foreach (ev_mqtt_abraeumen_nach(array('mqtt_topic' => $ev_m_alt_topic,
                         'mqtt_ein' => $ev_m_alt_ein ? 1 : 0, 'ladepunkte' => $ev_mcfg['ladepunkte'],
                         'fahrzeuge' => $ev_mcfg['fahrzeuge']), $ev_mcfg) as $ev_a) {
                if ($ev_a[1] === '') { continue; }
                if ($ev_a[0] === 0) { $ev_meldungen[] = $ev_a[1]; } else { $ev_fehler[] = $ev_a[1]; }
            }
        } else {
            // Bis 0.9.26 fehlte dieser Zweig: schlug das Schreiben fehl
            // (Rechte, volle Karte), kam weder Erfolgs- noch Fehlermeldung
            // zurueck, die Seite lud neu und zeigte den alten Wert. Der
            // Bediener haelt das fuer einen Bedienfehler und versucht es
            // wieder. Die beiden Schwesterhandler haben den Zweig laengst.
            $ev_fehler[] = sprintf(ev_t('EINST.FEHLER_SPEICHERN'), ev_e(ev_paths()['config']));
            $ev_eingaben = ev_eingaben_sammeln('save_mqtt', array());
        }
    }
    $ev_tab = 'tab-mqtt';
}

$ev_cfg = ev_config();
$ev_p = ev_paths();
$ev_plugin = $ev_p['plugin'];


/* ---------------- Einstellungen sichern ----------------
 *
 * Ausgegeben wird die VOLLE Konfiguration - samt Aktionstoken. Ohne ihn
 * stuenden nach dem Zurueckspielen alle Felder richtig, und das Plugin
 * kaeme trotzdem nicht an die Anlage; die Datei waere wertlos. Damit
 * traegt sie ein Geheimnis, und der Hinweis am Knopf sagt das. */
if ($ev_post && isset($_POST['ev_sichern'])) {
    /* 0.9.59: Kopf (_hinweis, _plugin, _fassung, _stand) und Inhalt baut das gemeinsame
     * Sicherungsmodul (ev_sicherung_daten() -> sicherung_bauen()); nur die bekannten
     * Schluessel (O3, seit 0.9.34), nie ein Sprechtoken. */
    $ev_js = sicherung_json(ev_sicherung_daten());
    if ($ev_js !== '') {
        while (ob_get_level() > 0) { @ob_end_clean(); }
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="evcc_einstellungen_'
               . date('Ymd_His') . '.json"');
        echo $ev_js;
        exit;
    }
    $ev_fehler[] = ev_t('EINST.SICH_SCHREIBFEHLER');
}

/* ---------------- Einstellungen zurueckspielen ----------------
 *
 * 0.9.59: den Eingang prueft das gemeinsame Sicherungsmodul (sicherung_eingang(), Modul 1.1.0,
 * Entscheidung des Hausherrn 12.11.2026) - in jeder Linie gleich: zuerst der Haken zurueck_ok (ohne
 * ihn wird nichts gelesen und nichts geaendert), dann is_uploaded_file() (sonst liesse sich jede
 * Datei des Servers unterschieben) und die Groessengrenze des Moduls (256 KB; bis 0.9.58 waren es
 * hier 64 KB). Erst danach wird die Datei gelesen. */
if ($ev_post && isset($_POST['ev_zurueck'])) {
    list($ev_roh, $ev_ab) = sicherung_eingang(ev_sicherung_beschreibung(), $_POST, $_FILES, 'ev_sicherung');
    if ($ev_ab !== null) {
        $ev_m = sicherung_meldungen(ev_sicherung_beschreibung(), $ev_ab);
        foreach ($ev_m['fehler'] as $ev_x) { $ev_fehler[] = $ev_x; }
    } else {
        /* 0.9.59: das gemeinsame Sicherungsmodul (sicherung_zurueckspielen(), Beschreibung
         * ev_sicherung_beschreibung()) liest, prueft, verwirft Unbekanntes mit Namen, laesst leere
         * Werte den bisherigen stehen und aendert bei einer Beanstandung GAR NICHTS (alle
         * Beanstandungen, nicht nur die erste). ev_config_write() schreibt Konfiguration und
         * Zweitschrift; das Modul misst danach, ob die Zweitschrift inhaltsgleich ist. */
        $ev_b = ev_sicherung_beschreibung();
        // 0.9.66: die Werte einer Sicherung sind ausdruecklich - kein "Dateiwert behalten" (Regeln/05)
        $ev_b['speichern'] = function ($neu) { return ev_config_write($neu, false); };
        $ev_b['zweitschrift'] = function () { $p = ev_paths(); return array($p['config'], $p['sicherung']); };
        $ev_b['nachziehen'] = function ($neu, $jetzt, $r) use (&$ev_fehler, &$ev_bruecke_melden) {
            list($h, $f) = ev_sicherung_nachziehen($neu, $jetzt, $r);
            foreach ($f as $x) { $ev_fehler[] = $x; }
            $ev_bruecke_melden = true;     // Gruppe 4 / MQTT (0.9.45, E6)
            return $h;
        };
        $ev_b['log'] = 'ev_log';
        $ev_r = sicherung_zurueckspielen($ev_b, $ev_roh);
        $ev_m = sicherung_meldungen($ev_b, $ev_r);
        foreach ($ev_m['fehler'] as $ev_x) { $ev_fehler[] = $ev_x; }
        foreach ($ev_m['hinweise'] as $ev_x) { $ev_meldungen[] = $ev_x; }
    }
}

/* Gruppe 4 / MQTT (0.9.45): nach dem Speichern (Einstellungen, MQTT, Zurueckspielen) die Befehlsbruecke sofort
 * schalten - der Waechter im Minutentakt startet nach einem Start hoechstens alle 600 s neu (Stammfassung). */
if (!empty($ev_bruecke_melden)) {
    list($ev_bart, $ev_baus) = ev_bruecke_schalten();
    if ($ev_bart === 'ein') { $ev_meldungen[] = ev_t('BEFEHL.M_EIN'); }
    elseif ($ev_bart === 'aus') { $ev_meldungen[] = ev_t('BEFEHL.M_AUS'); }
    elseif ($ev_bart === 'start_fehl') { $ev_fehler[] = sprintf(ev_t('BEFEHL.M_START_FEHL'), ev_e($ev_baus)); }
    elseif ($ev_bart === 'stop_fehl') { $ev_fehler[] = sprintf(ev_t('BEFEHL.M_STOP_FEHL'), ev_e($ev_baus)); }
}

/* ================= Lade-Beanstandungen: angezeigte Werte uebernehmen (0.9.66) =================
 * Nur mit gesetztem Haken (Entscheidung des Hausherrn 24.11.2026, "Haken im gelben Kasten"); ohne ihn bleibt die Datei
 * byte-gleich. Geschrieben ohne "Dateiwert behalten". Der Wachposten oben hat $_POST bei fremdem Merkmal schon
 * geleert. Die Meldungen dieser Seite werden unmaskiert ausgegeben - hier vormaskiert. Nachzuziehen ist nichts: der
 * Abruf arbeitete schon mit den verwendeten Werten (Abo-Datei und Bruecke folgen ev_config() im Minutentakt). */
if ($ev_post && sicherung_lade_eingang($_POST) !== '') {
    $ev_lb = ev_lade_b(true);
    if (sicherung_lade_eingang($_POST) !== 'ja') {
        $ev_fehler[] = ev_e(sicherung_t('K_LADE_HAKEN_FEHLT', $ev_lb));
    } else {
        $ev_ld = ev_lade_roh();
        $ev_lv = ev_lade_verwendet();
        $ev_un = array();
        if ($ev_ld !== null) {
            list($ev_lneu, $ev_un) = sicherung_lade_uebernehmen_stand($ev_ld, $ev_lv, sicherung_lade_beanstandungen($ev_lb, $ev_ld, $ev_lv));
            if ($ev_un && !ev_config_write($ev_lneu, false)) {
                $ev_fehler[] = sprintf(ev_t('EINST.FEHLER_SPEICHERN'), ev_e(ev_paths()['config']));
                $ev_un = array();
            }
        }
        if ($ev_un) {
            ev_log('Lade-Beanstandungen: angezeigte Werte uebernommen: ' . implode(', ', array_map('sicherung_name', $ev_un)));
            $ev_meldungen[] = sprintf(ev_e(sicherung_t('K_LADE_UEBERNOMMEN', $ev_lb)), ev_e(implode(', ', $ev_un)));
        }
    }
}

$ev_sb = require __DIR__ . '/schaubild_linie.php';
$ev_sb_felder = ev_fmt() . '<input data-role="none" type="hidden" name="activetab" value="tab-schaubild">';
if ($ev_post && isset($_POST['action']) && $_POST['action'] === 'schaubild') {
    list($ev_sb_ok, $ev_sb_satz) = schaubild_absenden($ev_sb, $_POST);
    if ($ev_sb_ok) { $ev_meldungen[] = ev_e($ev_sb_satz); } else { $ev_fehler[] = ev_e($ev_sb_satz); }
    $ev_tab = 'tab-schaubild';
}

/* ================= JEDER POST ENDET MIT EINER UMLEITUNG (O1, seit 0.9.34) =================
 *
 * Regeln/04: header('Location: index.php?form=...', true, 303) und exit; das
 * Ergebnis reist als Einmalmeldung (data/plugins/<ordner>/einmalmeldung.json,
 * 0600, 120 s gueltig, nur beim GET gelesen und dabei geloescht). Bis 0.9.33
 * lieferte jeder POST die Seite direkt: F5 nach "Token neu erzeugen" wuerfelte
 * neu, F5 nach "EVCC neu starten" startete erneut, F5 nach "EVCC jetzt
 * aktualisieren" lief ohne die Rueckfrage noch einmal (Pruefbericht
 * oberflaeche, Befund 1). Downloads (Vorlage, Sicherung) sind oben schon mit
 * exit fertig. Auch die Abweisung durch den Wachposten geht diesen Weg. */
if ($ev_post) {
    if (!ev_meldung_ablegen(array('meldungen' => $ev_meldungen, 'fehler' => $ev_fehler,
                                  'eingaben' => $ev_eingaben))) {
        ev_log('Die Einmalmeldung liess sich nicht schreiben - das Ergebnis des letzten '
            . 'Knopfdrucks ist nach der Umleitung nicht zu sehen.');
    }
    header('Location: index.php?form=' . substr($ev_tab, 4), true, 303);
    exit;
}
schaubild_abruf($ev_sb, $ev_sb_felder);
$ev_einmal = ev_meldung_abholen();
if ($ev_einmal !== null) {
    $ev_meldungen = array_merge($ev_meldungen, $ev_einmal['meldungen']);
    $ev_fehler = array_merge($ev_fehler, $ev_einmal['fehler']);
    // X-2: ev_eingabe() und ev_markierung() lesen sie von hier.
    $ev_eingaben = $ev_einmal['eingaben'];
}

if (class_exists('LBWeb', false)) {
    require_once __DIR__ . '/fassung.php';   // Fassung im Titel: gemeinsames Stueck fassung.php (21.11.2026)
    LBWeb::lbheader(plugin_kopftitel(ev_t('ALLG.TITEL'), __DIR__), 'https://docs.evcc.io/', 'help.html');
}

?>
<style>
/* Hausstandard: eigener Behaelter, kein Schattenwurf, Reiter im Fluss */
.sm-wrap { max-width: 980px; margin: 0 auto; font-family: -apple-system, 'Segoe UI', Roboto, sans-serif; color: #333; }
.sm-wrap, .sm-wrap *, .sm-tabs, .sm-tabs * { text-shadow: none !important; }
.sm-wrap h2 { color: #6dac20; margin: 24px 0 10px; font-size: 1.15em; border-bottom: 2px solid #e0e0e0; padding-bottom: 6px; }
.sm-wrap h3 { color: #4f7d17; font-size: 1.0em; font-weight: 700; margin: 16px 0 2px; }
.sm-tabs { display: flex; gap: 4px; margin: 14px 0 0; border-bottom: 2px solid #6dac20; flex-wrap: wrap; }
.sm-tab { background: #eee; border: 1px solid #ccc; border-bottom: 0; border-radius: 8px 8px 0 0;
          padding: 9px 18px; font-size: 0.95em; color: #444 !important; text-decoration: none; display: inline-block; }
.sm-tab.sm-active { background: #6dac20; color: #fff !important; border-color: #6dac20; font-weight: 600; }
.sm-feld { margin: 14px 0; }
.sm-feld > label { display: block; font-weight: 600; font-size: 0.9em; color: #555; margin: 0 0 4px; }
/* Bedienelemente werden von jQuery Mobile umgebaut und bekommen einen eigenen
   Behaelter. Begrenzt man das Feld selbst, bleibt der Behaelter breit - man
   sieht ein schmales Feld in einem breiten weissen Kasten. Deshalb wird
   ausschliesslich der Behaelter begrenzt. */
.sm-feld .ui-input-text, .sm-feld .ui-select, .sm-feld .ui-textinput { max-width: 520px; }
.sm-feld .ui-input-text input, .sm-feld .ui-input-text textarea { font-size: 0.95em; }
/* Nr. 36 b: Ein Auswahlfeld muss man als Auswahlfeld erkennen. Mit data-role="none" nimmt jQuery Mobile
   den Pfeil weg (Hausform, wie Pumpenwacht). Die Raute im SVG steht als %23. */
.sm-wrap select {
    appearance: none; -webkit-appearance: none; -moz-appearance: none;
    background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='9' viewBox='0 0 14 9'%3E%3Cpath d='M1 1l6 6 6-6' fill='none' stroke='%234f7d17' stroke-width='2'/%3E%3C/svg%3E");
    background-repeat: no-repeat; background-position: right 10px center;
    padding-right: 32px; cursor: pointer; }
.sm-hilfe { font-size: 0.85em; color: #555; margin: 4px 0 0; max-width: 640px; }
.sm-step { border: 1px solid #ddd; border-left: 4px solid #6dac20; background: #fafafa;
    border-radius: 6px; padding: 12px 14px; margin: 12px 0; font-size: 0.92em; line-height: 1.5; }
.sm-tbl { border-collapse: collapse; width: 100%; margin: 8px 0; font-size: 0.9em; }
.sm-tbl th, .sm-tbl td { border: 1px solid #ccc; padding: 5px 7px; text-align: left; vertical-align: top; }
.sm-tbl th { background: #eef3e6; font-weight: 600; }
.sm-mono { font-family: Consolas, "Courier New", monospace; background: #f0f0f0;
    padding: 1px 4px; border-radius: 3px; font-size: 0.94em; word-break: break-all; }
.sm-pre { background: #f4f4f4; border: 1px solid #ccc; padding: 10px; font-size: 0.85em;
    overflow: auto; margin: 8px 0; }
.sm-knopfreihe { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0 4px; align-items: stretch; }
.sm-knopfreihe form { margin: 0; display: flex; flex-wrap: wrap; gap: 10px; max-width: 100%; }
.sm-knopfreihe form > label, .sm-knopfreihe form > input { align-self: center; }
@media (max-width: 640px) {
    .sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn { min-width: 0; max-width: 100%; box-sizing: border-box; white-space: normal; flex-shrink: 1; }
    .sm-wrap select[data-role], .sm-wrap textarea[data-role], .sm-wrap input[data-role] { max-width: 100%; box-sizing: border-box; }
    .sm-wrap label { white-space: normal; }
    .sm-wrap code, .sm-wrap .sm-mono { overflow-wrap: anywhere; }
}
/* LoxBerry bringt jQuery Mobile mit. Das formatiert JEDES <button> mit eigenem
   Hintergrund UND eigenen Hover-Regeln. Ohne !important steht weisse Schrift
   auf hellgrauem Grund - und beim Ueberfahren weiss auf weiss. Die
   Hover-Farben unten sind kein Feinschliff, sondern Pflicht. */
.sm-wrap .sm-knopfreihe .sm-btn, .sm-wrap a.sm-btn, .sm-wrap button.sm-btn {
    flex: 0 0 auto; min-width: 250px; text-align: center; display: inline-flex;
    align-items: center; justify-content: center; line-height: 1.25;
    padding: 10px 14px !important; border-radius: 6px !important;
    color: #fff !important; text-decoration: none !important; font-size: 0.92em;
    border: 0 !important; cursor: pointer; font-weight: 600 !important;
    text-shadow: none !important; box-shadow: none !important;
    opacity: 1 !important; margin: 0 !important; width: auto !important; }
/* Statuskacheln - bewusst ein anderer Name als sm-knopfreihe. */
.sm-kacheln { display: flex; flex-wrap: wrap; gap: 10px; margin: 10px 0; }
.sm-kachel { border: 1px solid #ddd; border-radius: 10px; padding: 10px 14px; min-width: 130px; }
.sm-kachel b { display: block; font-size: 1.35em; color: #33691e; }
.sm-legende { display: flex; flex-wrap: wrap; gap: 14px; margin: 10px 0 2px; font-size: 0.86em; color: #555; }
.sm-legende span { display: inline-flex; align-items: center; gap: 6px; }
.sm-punkt { width: 13px; height: 13px; border-radius: 3px; display: inline-block; }
.sm-wrap .sm-btn.sm-b-lesen   { background: #6dac20 !important; }
.sm-wrap .sm-btn.sm-b-technik { background: #546e7a !important; }
.sm-wrap .sm-btn.sm-b-aktion  { background: #e0620d !important; }
.sm-wrap .sm-btn.sm-b-lesen:hover,   .sm-wrap .sm-btn.sm-b-lesen:focus   { background: #5c9219 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-technik:hover, .sm-wrap .sm-btn.sm-b-technik:focus { background: #435962 !important; color: #fff !important; }
.sm-wrap .sm-btn.sm-b-aktion:hover,  .sm-wrap .sm-btn.sm-b-aktion:focus  { background: #b84f0a !important; color: #fff !important; }
.sm-punkt.sm-b-lesen   { background: #6dac20; }
.sm-punkt.sm-b-technik { background: #546e7a; }
.sm-punkt.sm-b-aktion  { background: #e0620d; }
/* Reiterinhalte: nur der aktive ist sichtbar. Ohne diese zwei Zeilen stehen
   alle fuenf Reiter untereinander, sobald das Skript nicht laeuft. */
.sm-seite { display: none; padding-top: 4px; }
.sm-seite.sm-active { display: block; }
.sm-hinweis { border: 1px solid #cfe3b0; background: #f2f8ea; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-warnung { border: 1px solid #f0c9a0; background: #fdf4ec; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
.sm-fehler { border: 1px solid #ef9a9a; background: #ffebee; border-radius: 6px;
    padding: 10px 12px; margin: 12px 0; font-size: 0.9em; }
/* Ein beanstandetes Feld nach der Umleitung (X-2, Regeln/04). */
.sm-wrap input.sm-beanstandet { border: 2px solid #c62828 !important; background: #fff5f5 !important; }
.sm-an  { color: #1a7f1a; font-weight: 700; }
.sm-aus { color: #b00000; font-weight: 700; }
.sm-row { display: flex; gap: 12px; flex-wrap: wrap; }
.sm-row > div { flex: 1; min-width: 200px; }

/* Nachgetragen im CSS-Luecken-Durchgang 13.08.2026, weil sie damals
   benutzt, aber nicht definiert waren. Gemessen am 04.09.2026: benutzt
   werden sie inzwischen nirgends mehr - die Warnkaesten dieser Oberflaeche
   heissen durchgehend sm-warnung. Zwei Regeln, die niemand anwendet, mit
   einer Begruendung, die das Gegenteil behauptet, kosten bei der naechsten
   Durchsicht Zeit; deshalb sind sie fort. */
/* Ergaenzung (Welle Bild, Entscheidung 45): Bild der Bausteine aus dem gemeinsamen Musterprojekt. */
.sm-bild { margin: 12px 0; }
.sm-bild img { max-width: 100%; height: auto; border: 1px solid #ccc; border-radius: 4px; background: #fff; }
.sm-bild figcaption { font-size: .9em; color: #555; margin-top: 4px; }
/* Welle Bild 12 VOLL (0.9.43): Abschnitte, Schritte und Hinweise je Baustein-Liste. */
.sm-wrap h4.sm-h4 { color: #4f7d17; font-size: 0.98em; font-weight: 700; margin: 22px 0 4px;
    padding-top: 10px; border-top: 1px solid #e0e0e0; }
.sm-schritte { margin: 6px 0 0 18px; padding: 0; }
.sm-schritte li { margin: 3px 0; }
/* Gruppe 4 / MQTT (0.9.45): Kopierknopf der Namenstabelle, zugeklappte Abschnitte. */
.sm-wrap button.sm-kopie { font-size: 0.8em; padding: 1px 6px; margin-left: 4px; border: 1px solid #ccc; border-radius: 4px; background: #f5f5f5; color: #333; cursor: pointer; }
.sm-wrap details > summary { cursor: pointer; font-weight: 600; color: #4f7d17; margin: 8px 0 6px; }
</style>

<div class="sm-wrap">

<?php if ($ev_meldungen) { ?>
<div class="sm-hinweis"><ul style="margin:0;padding-left:18px;">
<?php foreach ($ev_meldungen as $ev_m) { ?><li><?= $ev_m ?></li><?php } ?>
</ul></div>
<?php } ?>
<?php if ($ev_fehler) { ?>
<div class="sm-fehler"><ul style="margin:0;padding-left:18px;">
<?php foreach ($ev_fehler as $ev_f) { ?><li><?= $ev_f ?></li><?php } ?>
</ul></div>
<?php } ?>
<?php /* 0.9.66: Lade-Beanstandungen (Regeln/05) - gelber Kasten im Reiter Einstellungen; einmal je Aenderung ins Protokoll. */
$ev_lade = ev_lade_beanstandungen();
ev_lade_melden($ev_lade); ?>

<?php
/* Kopf (Entscheidung Nr. 43, seit 0.9.40): Statusuebersicht ueber den
 * Reitern, immer sichtbar. Hierher gewandert aus dem Reiter Einstellungen,
 * wo bis 0.9.39 drei Kacheln standen.
 * Nur der Zwischenspeicher des Abrufdienstes, keine eigene Anfrage an EVCC
 * (O4, seit 0.9.34). Bis 0.9.33 fragte JEDER Seitenaufruf EVCC mit bis zu
 * 8 s Zeitgrenze - bei haengendem EVCC wartete man auf jedem Reiter
 * (Pruefbericht oberflaeche, Befund 7). */
$ev_da = ev_dienst_vorhanden();
$ev_laeuft = ev_dienst_laeuft();
$ev_stand = ev_state_gespeichert();
$ev_tokneu = ev_token_neu();
$ev_ein = ev_einrichtung($ev_stand);
$ev_abruf = !empty($ev_stand['stand']) ? (int) $ev_stand['stand'] : 0;
$ev_lp_da = isset($ev_stand['roh']['loadpoints']) && is_array($ev_stand['roh']['loadpoints']);
?>
<table class="sm-tbl" style="max-width:620px">
<tr><th><?= ev_e(ev_t('KACHEL.EIGENSCHAFT')) ?></th><th><?= ev_e(ev_t('KACHEL.WERT')) ?></th></tr>
<tr><td><?= ev_e(ev_t('KACHEL.EVCC')) ?></td>
    <td class="<?= $ev_laeuft ? 'sm-an' : 'sm-aus' ?>"><?= ev_e($ev_laeuft ? ev_t('ALLG.LAEUFT')
        : ($ev_da ? ev_t('ALLG.GESTOPPT') : ev_t('KACHEL.NICHT_INSTALLIERT'))) ?></td></tr>
<tr><td><?= ev_e(ev_t('KACHEL.VERBINDUNG')) ?></td>
    <?= (empty($ev_stand['stand']) && empty($ev_stand['fehler']))
        ? '<td>' . ev_e(ev_t('ALLG.UNBEKANNT')) . '</td>'
        : '<td class="' . (!empty($ev_stand['ok']) ? 'sm-an' : 'sm-aus') . '">'
          . ev_e(!empty($ev_stand['ok']) ? ev_t('ALLG.OK') : ev_t('ALLG.FEHLER')) . '</td>' ?></tr>
<tr><td><?= ev_e(ev_t('KACHEL.ABRUF')) ?></td>
    <td><?= $ev_abruf > 0
        ? ev_e(date('d.m.Y H:i:s', $ev_abruf))
          . (time() - $ev_abruf < 3600 ? ' (' . sprintf(ev_e(ev_t('KACHEL.VOR_S')), max(0, time() - $ev_abruf)) . ')' : '')
        : ev_e(ev_t('ALLG.UNBEKANNT')) ?></td></tr>
<tr><td><?= ev_e(ev_t('KACHEL.LADEPUNKTE')) ?></td>
    <td><?= $ev_lp_da ? (int) $ev_ein['ladepunkte'] : '&ndash;' ?></td></tr>
<tr><td><?= ev_e(ev_t('KACHEL.VERSION')) ?></td>
    <td><?= ev_e($ev_da ? ev_dienst_version() : '-') ?></td></tr>
</table>

<!-- Reiterleiste: echte Links, JavaScript faengt den Klick ab. Warum beides:
     Der Link traegt die Adresse - jeder Reiter ist damit verlinkbar, und die
     Zurueck-Taste tut das Erwartete.

     WELCHER REITER OFFEN IST, ENTSCHEIDET DER SERVER. sm-active steht schon
     im ausgelieferten HTML, an der Leiste UND am Bereich; das Skript schaltet
     danach nur noch ohne Neuladen um. Bis 0.9.10 war das nicht so: gemessen
     kam sm-active im ausgelieferten HTML viermal vor, alle vier Male in CSS
     und JavaScript, kein einziges Mal im Markup. Zusammen mit
     .sm-seite{display:none} war die Seite ohne JavaScript LEER - und der
     Kommentar an dieser Stelle behauptete das Gegenteil. -->
<div class="sm-tabs">
	<a class="sm-tab<?= $ev_tab === 'tab-settings' ? ' sm-active' : '' ?>" data-ziel="tab-settings" href="index.php?form=settings"><?= ev_e(ev_t('REITER.EINSTELLUNGEN')) ?></a>
	<a class="sm-tab<?= $ev_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" data-ziel="tab-schaubild" href="index.php?form=schaubild"><?= ev_e(ev_t('SCHAUBILD.REITER')) ?></a>
	<a class="sm-tab<?= $ev_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" data-ziel="tab-mqtt"     href="index.php?form=mqtt"><?= ev_e(ev_t('REITER.MQTT')) ?></a>
	<a class="sm-tab<?= $ev_tab === 'tab-loxone' ? ' sm-active' : '' ?>" data-ziel="tab-loxone"   href="index.php?form=loxone"><?= ev_e(ev_t('REITER.LOXONE')) ?></a>
	<a class="sm-tab<?= $ev_tab === 'tab-test' ? ' sm-active' : '' ?>" data-ziel="tab-test"     href="index.php?form=test"><?= ev_e(ev_t('REITER.TEST')) ?></a>
	<a class="sm-tab<?= $ev_tab === 'tab-log' ? ' sm-active' : '' ?>" data-ziel="tab-log"      href="index.php?form=log"><?= ev_e(ev_t('REITER.LOG')) ?></a>
</div>

<!-- ================= Reiter: Einstellungen ================= -->
<div class="sm-seite<?= $ev_tab === 'tab-settings' ? ' sm-active' : '' ?>" id="tab-settings">

<div class="sm-hinweis"><?= ev_t('EINST.WAS_IST_DAS') ?></div>
<?= sicherung_lade_kasten(ev_lade_b(true), isset($ev_lade) ? $ev_lade : ev_lade_beanstandungen(),
        ev_fmt() . '<input data-role="none" type="hidden" name="activetab" value="tab-settings">') ?>

<?php if ($ev_tokneu !== null) { ?>
<div class="sm-warnung"><?= sprintf(ev_t('EINST.TOKEN_NEU'), ev_e(date('d.m.Y H:i', $ev_tokneu[0])), ev_e($ev_tokneu[1])) ?></div>
<?php } ?>

<?php if (!$ev_da) { ?>
<div class="sm-warnung"><?= ev_t('EINST.NICHT_INSTALLIERT') ?></div>
<?php } ?>

<?php
/* Die wichtigste Meldung dieser Seite, wenn sie zutrifft.
   EVCC kann laufen, antworten - und trotzdem nichts liefern, weil es mit
   einem Startfehler abgebrochen hat. Bis 0.9.12 stand hier nur die Kachel
   "Verbindung: in Ordnung", und die war sogar richtig. Nur eben nicht die
   ganze Wahrheit. */
/* $ev_ein kommt seit 0.9.40 aus dem Kopf ueber der Reiterleiste. */
if ($ev_ein['fatal'] !== '') { ?>
<div class="sm-fehler"><?= sprintf(ev_t('EINST.EVCC_FATAL'), ev_e($ev_ein['fatal']), ev_e(ev_evcc_link())) ?></div>
<?php } elseif ($ev_ein['einrichtung'] === 0) { ?>
<div class="sm-fehler"><?= sprintf(ev_t('EINST.SETUP_NOETIG'), ev_e(ev_evcc_link())) ?></div>
<?php } elseif ($ev_ein['einrichtung'] === 1 && $ev_ein['ladepunkte'] === 0) { ?>
<div class="sm-warnung"><?= sprintf(ev_t('EINST.KEIN_LADEPUNKT'), ev_e(ev_evcc_link())) ?></div>
<?php } ?>
<?php if ($ev_ein['neuer'] !== '') { ?>
<div class="sm-hinweis"><?= sprintf(ev_t('EINST.EVCC_NEU' . ev_update_weg()), ev_e($ev_ein['version']), ev_e($ev_ein['neuer'])) ?></div>
<?php } ?>

<?php
/* ---- Statistik (Vorschlag E15) ----
   Kommt aus dem Zwischenspeicher, den der Abrufdienst fuellt - diese Seite
   stellt dafuer keine eigene Anfrage. Steht dort nichts, wird auch nichts
   behauptet: dann fehlt der Abschnitt, statt Nullen zu zeigen. */
$ev_stat = ev_statistik();
if ($ev_stat) { ?>
<h2><?= ev_e(ev_t('STAT.H')) ?></h2>
<p class="sm-hilfe"><?= ev_t('STAT.TEXT') ?></p>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('STAT.T_ZEITRAUM')) ?></th><th><?= ev_e(ev_t('STAT.T_ENERGIE')) ?></th>
    <th><?= ev_e(ev_t('STAT.T_SOLAR')) ?></th><th><?= ev_e(ev_t('STAT.T_PREIS')) ?></th>
    <th><?= ev_e(ev_t('STAT.T_CO2')) ?></th></tr>
<?php
$ev_zeitraum = array('30d' => 'STAT.Z_30', '365d' => 'STAT.Z_365', 'total' => 'STAT.Z_GESAMT',
                     'thisYear' => 'STAT.Z_JAHR');
foreach ($ev_zeitraum as $ev_k => $ev_s) {
    if (!isset($ev_stat[$ev_k]) || !is_array($ev_stat[$ev_k])) { continue; }
    $ev_r = $ev_stat[$ev_k];
    $ev_z = function ($n, $k, $nach = 1) use ($ev_r) {
        return isset($ev_r[$k]) && is_numeric($ev_r[$k])
            ? number_format((float) $ev_r[$k], $nach, ',', '.') : '-';
    };
?>
<tr><td><?= ev_e(ev_t($ev_s)) ?></td>
    <td><?= $ev_z('e', 'chargedKWh', 1) ?> kWh</td>
    <td><?= $ev_z('s', 'solarPercentage', 1) ?> %</td>
    <td><?= $ev_z('p', 'avgPrice', 3) ?></td>
    <td><?= $ev_z('c', 'avgCo2', 0) ?> g/kWh</td></tr>
<?php } ?>
</table>
<?php } ?>

<form action="index.php" method="post" autocomplete="off">
  <?php echo ev_fmt(); ?>
<input data-role="none" type="hidden" name="speichern" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-settings">
<?php if (ev_eingaben_aktiv('speichern')) { ?>
<div class="sm-warnung"><?= ev_e(ev_t('EINST.EINGABEN_ZURUECK')) ?></div>
<?php } ?>

<h2><?= ev_e(ev_t('EINST.H_VERBINDUNG')) ?></h2>
<div class="sm-feld">
  <label for="url"><?= ev_e(ev_t('EINST.L_URL')) ?></label>
  <input data-role="none" type="text" id="url" name="url" value="<?= ev_e(ev_eingabe('speichern', 'url', $ev_cfg['url'])) ?>"<?= ev_markierung('speichern', 'url') ?> placeholder="http://127.0.0.1:7070">
  <div class="sm-hilfe"><?= ev_t('EINST.H_URL') ?></div>
<?php
/* "Es steht hier immer noch 127.0.0.1" - die haeufigste Rueckfrage zu diesem
   Feld, und der Wert ist richtig: das Plugin laeuft AUF dem LoxBerry und
   erreicht EVCC ueber die Rueckschleife. Nur anklicken kann man ihn von einem
   anderen Rechner aus nicht. Deshalb steht der Verweis, der im Browser
   wirklich traegt, gleich daneben - statt dass man ihn sich zusammensucht. */
$ev_link = ev_evcc_link();
if ($ev_link !== $ev_cfg['url']) { ?>
  <div class="sm-hilfe"><?= sprintf(ev_t('EINST.H_URL_LINK'), ev_e($ev_link)) ?></div>
<?php } ?>
</div>
<div class="sm-feld">
  <label for="passwort"><?= ev_e(ev_t('EINST.L_PASSWORT')) ?></label>
  <input data-role="none" type="password" id="passwort" name="passwort" value=""<?= ev_markierung('speichern', 'passwort') ?> placeholder="<?= ev_e($ev_cfg['passwort'] !== '' ? ev_t('EINST.P_GESETZT') : ev_t('EINST.P_LEER')) ?>">
  <div class="sm-hilfe"><?= ev_t('EINST.H_PASSWORT') ?></div>
  <label style="display:inline-flex;align-items:center;gap:8px;margin-top:6px;font-weight:400;">
    <input data-role="none" type="checkbox" name="passwort_loeschen" value="1" <?= ev_eingabe('speichern', 'passwort_loeschen', 0) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_PASSWORT_LOESCHEN')) ?>
  </label>
</div>
<div class="sm-row">
  <div class="sm-feld">
    <label for="takt"><?= ev_e(ev_t('EINST.L_TAKT')) ?></label>
    <input data-role="none" type="number" id="takt" name="takt" value="<?= ev_e(ev_eingabe('speichern', 'takt', (int) $ev_cfg['takt'])) ?>"<?= ev_markierung('speichern', 'takt') ?> min="5" max="60">
    <div class="sm-hilfe"><?= ev_t('EINST.H_TAKT') ?></div>
  </div>
  <div class="sm-feld">
    <label for="ladepunkte"><?= ev_e(ev_t('EINST.L_LADEPUNKTE')) ?></label>
    <input data-role="none" type="number" id="ladepunkte" name="ladepunkte" value="<?= ev_e(ev_eingabe('speichern', 'ladepunkte', (int) $ev_cfg['ladepunkte'])) ?>"<?= ev_markierung('speichern', 'ladepunkte') ?> min="0" max="<?= EV_LADEPUNKTE ?>">
  </div>
  <div class="sm-feld">
    <label for="fahrzeuge"><?= ev_e(ev_t('EINST.L_FAHRZEUGE')) ?></label>
    <input data-role="none" type="number" id="fahrzeuge" name="fahrzeuge" value="<?= ev_e(ev_eingabe('speichern', 'fahrzeuge', (int) $ev_cfg['fahrzeuge'])) ?>"<?= ev_markierung('speichern', 'fahrzeuge') ?> min="0" max="<?= EV_FAHRZEUGE ?>">
    <div class="sm-hilfe"><?= ev_t('EINST.H_FAHRZEUGE') ?></div>
  </div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;">
    <input data-role="none" type="checkbox" name="tarife_ein" value="1" <?= !empty(ev_eingabe('speichern', 'tarife_ein', $ev_cfg['tarife_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_TARIFE')) ?>
  </label>
</div>

<h2><?= ev_e(ev_t('EINST.H_STEUERUNG')) ?></h2>
<div class="sm-warnung"><?= ev_t('EINST.H_STEUERUNG_TEXT') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;">
    <input data-role="none" type="checkbox" name="steuerung_ein" value="1" <?= !empty(ev_eingabe('speichern', 'steuerung_ein', $ev_cfg['steuerung_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_STEUERUNG')) ?>
  </label>
</div>

<?php /* Schreiber-Wache (Energie-1 C1, Entscheidung Nr. 25): melden ab Werk an,
         sperren ab Werk aus. Steht immer da - gemerkt wird nur, was der Endpunkt
         annimmt, und das setzt "Steuerung aus Loxone zulassen" voraus. */ ?>
<h3><?= ev_e(ev_t('EINST.H_WACHE')) ?></h3>
<div class="sm-hilfe"><?= ev_t('EINST.H_WACHE_TEXT') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;">
    <input data-role="none" type="checkbox" name="wache_ein" value="1"<?= ev_markierung('speichern', 'wache_ein') ?> <?= !empty(ev_eingabe('speichern', 'wache_ein', $ev_cfg['wache_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_WACHE_EIN')) ?>
  </label>
</div>
<div class="sm-feld">
  <label for="wache_fenster_min"><?= ev_e(ev_t('EINST.L_WACHE_FENSTER')) ?></label>
  <input data-role="none" type="number" id="wache_fenster_min" name="wache_fenster_min" value="<?= ev_e(ev_eingabe('speichern', 'wache_fenster_min', (string) $ev_cfg['wache_fenster_min'])) ?>"<?= ev_markierung('speichern', 'wache_fenster_min') ?> min="1" max="120">
  <div class="sm-hilfe"><?= ev_t('EINST.H_WACHE_FENSTER') ?></div>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;">
    <input data-role="none" type="checkbox" name="wache_lb_melden" value="1"<?= ev_markierung('speichern', 'wache_lb_melden') ?> <?= !empty(ev_eingabe('speichern', 'wache_lb_melden', $ev_cfg['wache_lb_melden'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_WACHE_LB')) ?>
  </label>
</div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;">
    <input data-role="none" type="checkbox" name="wache_sperren_ein" value="1"<?= ev_markierung('speichern', 'wache_sperren_ein') ?> <?= !empty(ev_eingabe('speichern', 'wache_sperren_ein', $ev_cfg['wache_sperren_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_WACHE_SPERREN')) ?>
  </label>
  <div class="sm-hilfe"><?= ev_t('EINST.H_WACHE_SPERREN') ?></div>
</div>
<div class="sm-feld">
  <label for="wache_erlaubt"><?= ev_e(ev_t('EINST.L_WACHE_ERLAUBT')) ?></label>
  <input data-role="none" type="text" id="wache_erlaubt" name="wache_erlaubt" value="<?= ev_e(ev_eingabe('speichern', 'wache_erlaubt', (string) $ev_cfg['wache_erlaubt'])) ?>"<?= ev_markierung('speichern', 'wache_erlaubt') ?> placeholder="loxone">
  <div class="sm-hilfe"><?= ev_t('EINST.H_WACHE_ERLAUBT') ?></div>
</div>

<?php /* Nr. 36 b (Stufe 2): Ansage ueber die gemeinsame Sprachausgabe, ab Werk aus. */ ?>
<h2><?= ev_e(ev_t('DURCHSAGE.H')) ?></h2>
<div class="sm-hinweis"><?= ev_e(ev_t('DURCHSAGE.TEXT_HILFE')) ?></div>
<div class="sm-feld">
  <label><?= ev_e(ev_t('DURCHSAGE.L_ANLAESSE')) ?></label>
<?php foreach (ev_ansage_anlaesse() as $ev_ab => $ev_ak) { ?>
  <label style="display:inline-flex;align-items:center;gap:8px;margin-right:14px;">
    <input data-role="none" type="checkbox" name="<?= ev_e($ev_ak) ?>" value="1"<?= ev_markierung('speichern', $ev_ak) ?> <?= !empty(ev_eingabe('speichern', $ev_ak, $ev_cfg[$ev_ak])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('DURCHSAGE.A_' . strtoupper($ev_ab))) ?>
  </label>
<?php } ?>
  <div class="sm-hilfe"><?= ev_e(ev_t('DURCHSAGE.H_ANLAESSE')) ?></div>
</div>
<?= ansage_formular_html(ev_tts($ev_cfg), array(
    'w' => function ($n, $g) { return ev_eingabe('speichern', $n, $g); },
    'm' => function ($n) { return ev_markierung('speichern', ev_ziele_x2_name($n)); },     // 0.9.48: name[N] -> name.N
    'c' => function ($n, $g) { return !empty(ev_eingabe('speichern', $n, $g)); },
    'modi' => ev_ansage_modi(),
    /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): Tabelle der weiteren Ausgabeziele; nach einer Beanstandung traegt sie das Eingetippte. */
    'ziele' => ev_mit_zielen(),
    'ziele_post' => ev_eingaben_aktiv('speichern') ? ev_ziele_x2_post($ev_eingaben['werte']) : null), ev_ansage_k()); ?>
<?= ansage_regeln_html(ev_ansage_regeln($ev_cfg), array(), array(), array(
    'w' => function ($n, $g) { return ev_eingabe('speichern', $n, $g); },
    'm' => function ($n) { return ev_markierung('speichern', ev_ziele_x2_name($n)); },
    'c' => function ($n, $g) { return !empty(ev_eingabe('speichern', $n, $g)); },
    'token_vor_ort' => true), ev_ansage_k()) ?>
<?= ev_meld_form_html($ev_cfg) ?>

<h2><?= ev_e(ev_t('EINST.H_UPDATE')) ?></h2>
<div class="sm-warnung"><?= ev_t('EINST.H_UPDATE_TEXT') ?></div>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:600;">
    <input data-role="none" type="checkbox" name="update_ein" value="1" <?= !empty(ev_eingabe('speichern', 'update_ein', $ev_cfg['update_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_UPDATE')) ?>
  </label>
  <div class="sm-hilfe"><?= ev_t('EINST.H_UPDATE_HILFE') ?></div>
</div>

<?php /* MQTT stand hier bis zu dieser Fassung. Es wohnt jetzt
         vollstaendig im Reiter MQTT - eine Sache, eine Stelle. */ ?>

<?php /* Die Legende nennt genau die Farben, die in DIESER Knopfreihe
         vorkommen. Bis 0.9.26 stand hier Orange und Gruen ueber einer Reihe
         mit einem einzigen orangen Knopf; der gruene Knopf stand zwoelf
         Zeilen tiefer unter eigener Ueberschrift ganz ohne Legende. */ ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-aktion"></i> <?= ev_t('LEGENDE.AKTION') ?></span>
</div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>

<h2><?= ev_t('EINST.H_SICHERUNG') ?></h2>
<div class="sm-hinweis"><?= ev_t('EINST.SICH_ERKLAERUNG') ?></div>
<div class="sm-warnung"><?= ev_t('EINST.SICH_WARNUNG') ?></div>
<?php
/* X-3 (Verbesserungsbau 30.09.2026): Wuerde ein gespeicherter Wert das
   Zurueckspielen der eigenen Sicherung nicht bestehen, steht es HIER - am
   Knopf, denn der Download selbst kann keine Seitenmeldung tragen. Gelb: die
   Sicherung wird trotzdem geliefert. Dieselbe Pruefung wie beim
   Zurueckspielen (ev_sicherung_wert_mangel). */
$ev_altwerte = ev_sicherung_altwerte($ev_cfg);
if ($ev_altwerte) { ?>
<div class="sm-warnung"><?= sprintf(ev_t('EINST.SICH_ALTWERT'), ev_e(implode(', ', $ev_altwerte))) ?></div>
<?php } ?>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= ev_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-aktion"></i> <?= ev_t('LEGENDE.AKTION') ?></span>
</div>
<div class="sm-knopfreihe">
  <!-- ZWEI GETRENNTE Formulare. Das Sichern schickt einen Download und ruft
       exit auf; das Zurueckspielen braucht enctype="multipart/form-data".
       Wer beides in ein Formular legt, bekommt entweder keinen Upload oder
       einen Download, der das Speichern verschluckt. -->
  <form action="index.php" method="post">
    <?php echo ev_fmt(); ?>
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <button data-role="none" class="sm-btn sm-b-lesen" type="submit" name="ev_sichern" value="1"><?= ev_t('EINST.K_SICHERN') ?></button>
  </form>
  <form action="index.php" method="post" enctype="multipart/form-data">
    <?php echo ev_fmt(); ?>
    <input data-role="none" type="hidden" name="activetab" value="tab-settings">
    <input data-role="none" type="file" name="ev_sicherung" accept=".json">
    <?= sicherung_haken_zeile(ev_sicherung_beschreibung()) ?>
    <button data-role="none" class="sm-btn sm-b-aktion" type="submit" name="ev_zurueck" value="1"><?= ev_t('EINST.K_ZURUECK') ?></button>
  </form>
</div>
</div>

<!-- ================= Reiter: Schaubild ================= -->
<div class="sm-seite<?= $ev_tab === 'tab-schaubild' ? ' sm-active' : '' ?>" id="tab-schaubild">
<h2><?= ev_e(ev_t('SCHAUBILD.REITER')) ?></h2>
<?= schaubild_reiter_html($ev_sb, $ev_sb_felder) ?>
</div>

<!-- ================= Reiter: MQTT ================= -->
<div class="sm-seite<?= $ev_tab === 'tab-mqtt' ? ' sm-active' : '' ?>" id="tab-mqtt">

<?php /* Hier stand bis 0.9.11 ein fest eingetragenes <h2>MQTT</h2> - und
         vier Zeilen darunter EINST.H_MQTT, das ebenfalls "MQTT" lautete, und
         weiter unten MQTT.H_TITEL, das auch "MQTT" lautete. Drei
         Ueberschriften, dreimal dasselbe Wort. Am Geraet aufgefallen. */ ?>
<form action="index.php" method="post">
  <?php echo ev_fmt(); ?>
<input data-role="none" type="hidden" name="save_mqtt" value="1">
<input data-role="none" type="hidden" name="activetab" value="tab-mqtt">
<h2><?= ev_e(ev_t('EINST.H_MQTT')) ?></h2>
<?php if (ev_eingaben_aktiv('save_mqtt')) { ?>
<div class="sm-warnung"><?= ev_e(ev_t('EINST.EINGABEN_ZURUECK')) ?></div>
<?php } ?>
<?php /* Hier stand bis 0.9.10 eine zweite, eingebettete Autostart-Pruefung
         mit hart verdrahteter LoxBerry-Wurzel. Sie las den RICHTIGEN Schluessel
         (Gatewayautostart), waehrend ev_mqtt_zustand() 21 Zeilen weiter unten
         den falschen las - zwei Wege fuer dieselbe Frage, einer davon falsch.
         Jetzt gibt es nur noch ev_mqtt_zustand(), und der stimmt. */ ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;">
    <input data-role="none" type="checkbox" name="mqtt_ein" value="1" <?= !empty(ev_eingabe('save_mqtt', 'mqtt_ein', $ev_cfg['mqtt_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('EINST.L_MQTT_EIN')) ?>
  </label>
</div>
<?php /* Gruppe 4 / MQTT (0.9.45, Entwurf ev 3.3): Befehle ueber MQTT annehmen, ab Werk aus. Der zweite Haken
         ist das vorhandene "Steuerung aus Loxone zulassen" (Reiter Einstellungen, E2). */ ?>
<div class="sm-feld">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;">
    <input data-role="none" type="checkbox" name="befehle_mqtt_ein" value="1" <?= !empty(ev_eingabe('save_mqtt', 'befehle_mqtt_ein', $ev_cfg['befehle_mqtt_ein'])) ? 'checked' : '' ?>>
    <?= ev_e(ev_t('BEFEHL.HAKEN_EIN')) ?>
  </label>
  <div class="sm-hilfe"><?= ev_t('BEFEHL.HAKEN_HILFE') ?></div>
<?php if (empty($ev_cfg['mqtt_ein'])) { ?>
  <div class="sm-hilfe"><?= ev_t('BEFEHL.HAKEN_MQTT_AUS') ?></div>
<?php } ?>
<?php if (empty($ev_cfg['steuerung_ein'])) { ?>
  <div class="sm-hilfe"><?= ev_t('BEFEHL.HAKEN_STEUERUNG_AUS') ?></div>
<?php } ?>
</div>
<div class="sm-feld">
  <label for="mqtt_topic"><?= ev_e(ev_t('EINST.L_MQTT_TOPIC')) ?></label>
  <input data-role="none" type="text" id="mqtt_topic" name="mqtt_topic" value="<?= ev_e(ev_eingabe('save_mqtt', 'mqtt_topic', $ev_cfg['mqtt_topic'])) ?>"<?= ev_markierung('save_mqtt', 'mqtt_topic') ?> placeholder="evcc2lox">
  <div class="sm-hilfe"><?= ev_t('EINST.H_MQTT_TOPIC') ?></div>
</div>
<div class="sm-feld">
  <label for="mqtt_vollsend_min"><?= ev_e(ev_t('EINST.L_MQTT_VOLLSEND')) ?></label>
  <input data-role="none" type="number" id="mqtt_vollsend_min" name="mqtt_vollsend_min" value="<?= ev_e(ev_eingabe('save_mqtt', 'mqtt_vollsend_min', (int) $ev_cfg['mqtt_vollsend_min'])) ?>"<?= ev_markierung('save_mqtt', 'mqtt_vollsend_min') ?> min="0" max="1440">
  <div class="sm-hilfe"><?= ev_t(ev_gateway_schluessel('EINST.H_MQTT_VOLLSEND')) ?></div>
</div>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= ev_t('LEGENDE.AKTION') ?></span></div>
<div class="sm-knopfreihe">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('ALLG.SPEICHERN')) ?></button>
</div>
</form>
<h2><?= ev_e(ev_t('MQTT.H_TITEL')) ?></h2>
<?php $ev_m = ev_mqtt_zustand(); ?>
<?php if (!$ev_m['gefunden']) { ?>
<div class="sm-fehler"><?= ev_t('MQTT.KEIN_ABSCHNITT') ?></div>
<?php } elseif (!$ev_m['autostart']) { ?>
<div class="sm-warnung"><?= ev_t('MQTT.KEIN_AUTOSTART') ?></div>
<?php } else { ?>
<div class="sm-hinweis"><?= sprintf(ev_t('MQTT.OK'), (int) $ev_m['udpport']) ?></div>
<?php } ?>

<div class="sm-step"><b><?= ev_e(ev_t('MQTT.H_ABO')) ?></b><br>
<?= ev_t('MQTT.ABO_TEXT') ?>
<div class="sm-pre"><?= ev_e($ev_cfg['mqtt_topic']) ?>/#</div>
<?= ev_abo_text() ?>
</div>

<h3><?= ev_e(ev_t('MQTT.H_THEMEN')) ?></h3>
<p class="sm-hilfe"><?= ev_t('MQTT.THEMEN_TEXT') ?></p>
<p class="sm-hilfe"><?= ev_t(ev_gateway_schluessel('MQTT.RETAIN_TEXT')) ?></p>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('MQTT.T_THEMA')) ?></th><th><?= ev_e(ev_t('MQTT.T_BEDEUTUNG')) ?></th><th><?= ev_e(ev_t('MQTT.T_RETAIN')) ?></th><th><?= ev_e(ev_t('MQTT.T_EVCC')) ?></th></tr>
<?php foreach (ev_felder() as $ev_name => $ev_d) {
    if (in_array($ev_name, ev_mqtt_nicht_senden(), true)) { continue; }
    $ev_txt = ev_t($ev_d['text']);
    if (isset($ev_d['nr'])) { $ev_txt = sprintf($ev_txt, (int) $ev_d['nr']); } ?>
<tr>
  <td><span class="sm-mono"><?= ev_e($ev_cfg['mqtt_topic']) ?>/<?= ev_e($ev_name) ?></span></td>
  <td><?= $ev_txt ?><?= $ev_d['einheit'] !== '' ? ' <span class="sm-mono">' . ev_e($ev_d['einheit']) . '</span>' : '' ?></td>
  <td><?= ev_e(ev_t(ev_retain_fuer($ev_name) ? 'MQTT.RETAIN_JA' : 'MQTT.RETAIN_NEIN')) ?></td>
  <td><span class="sm-mono"><?= ev_e($ev_d['mqtt'] !== '' ? $ev_d['mqtt'] : '-') ?></span></td>
</tr>
<?php } ?>
<tr>
  <td><span class="sm-mono"><?= ev_e($ev_cfg['mqtt_topic']) ?>/ts</span></td>
  <td><?= ev_t('MQTT.TS_TEXT') ?> <span class="sm-mono">s</span></td>
  <td><?= ev_e(ev_t('MQTT.RETAIN_NEIN')) ?></td>
  <td><span class="sm-mono">-</span></td>
</tr>
<?php /* Gruppe 4 / MQTT (0.9.45): Lebenszeichen im 30-s-Abstand und das der Befehlsbruecke (nie retained). */
foreach (array('status/ok' => 'BEFEHL.TH_STATUS_OK', 'status/ts' => 'BEFEHL.TH_STATUS_TS',
               'status/zaehler' => 'BEFEHL.TH_STATUS_ZAEHLER', 'status/befehle' => 'BEFEHL.TH_STATUS') as $ev_lt => $ev_lk) { ?>
<tr>
  <td><span class="sm-mono"><?= ev_e($ev_cfg['mqtt_topic']) ?>/<?= ev_e($ev_lt) ?></span></td>
  <td><?= ev_e(ev_t($ev_lk)) ?></td>
  <td><?= ev_e(ev_t('MQTT.RETAIN_NEIN')) ?></td>
  <td><span class="sm-mono">-</span></td>
</tr>
<?php } ?>
</table>
</div>

<!-- ================= Reiter: Einbindung in Loxone ================= -->
<div class="sm-seite<?= $ev_tab === 'tab-loxone' ? ' sm-active' : '' ?>" id="tab-loxone">
<?php /* Gruppe 4 / MQTT (0.9.45; Entwurf ev 2.5, Bauvorschrift Gruppe 1 Nachtrag 2): MQTT ist der Weg des
   LoxBerry-Plugins Musterprojekts. Schritt 1 MQTT einschalten, Schritt 2 das Gateway nach seiner Fassung (V1: das
   Plugin bringt sein Abo selbst mit; V2 und "nicht feststellbar": Hakenliste aus ev_mqtt_hakenliste()), Schritt 3 die
   Namenstabelle (KEINE Importvorlage fuer Werte), Schritt 4 die Ausfallerkennung am Lebenszeichen status/zaehler,
   Schritt 5 die Befehle aus der Befehlsbruecke (ev_bb_liste(), EINE Quelle mit der Vorlage "EVCC MQTT-Befehle"),
   Schritt 6 die vier Musterseiten, Schritt 7 "Warum laedt es nicht", Schritt 8 die Gegenprobe. Der Weg ueber HTTP
   (bis 0.9.44 die Schritte 1 bis 3 und 8 dieses Reiters) steht darunter, zugeklappt. Alle Namen aus
   ev_mqtt_gateway_name(). */
$ev_gpraefix = ev_mqtt_praefix();
$ev_gmq = ev_mqtt_zustand();
$ev_gwf2 = (int) $ev_gmq['fassung'];
$ev_namen = ev_mqtt_namen();
$ev_haken = ev_mqtt_hakenliste();
$ev_bliste = ev_bb_liste(1);
list(, $ev_abo_da2) = ev_abo_datei($ev_cfg['mqtt_topic']);
$ev_gn = function ($t) { return '<span class="sm-mono">' . ev_e(ev_mqtt_gateway_name($t)) . '</span>'; };
?>

<h2><?= ev_e(ev_t('LOX.H_EM')) ?></h2>
<div class="sm-hinweis"><?= ev_t('LOX.EM_EINLEITUNG') ?></div>

<div class="sm-step"><b><?= ev_e(ev_t('LOX.H_EM_TABELLE')) ?></b><br>
<?= ev_t('LOX.EM_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('LOX.T_VONHIER')) ?></th><th><?= ev_e(ev_t('LOX.T_ANSCHLUSS')) ?></th><th><?= ev_e(ev_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<tr><td><?= $ev_gn('netz_kw') ?></td><td><span class="sm-mono">Gpwr</span></td><td><?= ev_t('LOX.Z_GPWR') ?></td></tr>
<tr><td><?= $ev_gn('pv_kw') ?></td><td><span class="sm-mono">Ppwr</span></td><td><?= ev_t('LOX.Z_PPWR') ?></td></tr>
<tr><td><?= $ev_gn('speicher_kw') ?></td><td><span class="sm-mono">Spwr</span></td><td><?= ev_t('LOX.Z_SPWR') ?></td></tr>
<tr><td><?= $ev_gn('speicher_soc') ?></td><td><span class="sm-mono">Soc</span></td><td><?= ev_t('LOX.Z_SOC') ?></td></tr>
<tr><td><?= $ev_gn('lp1_leistung_kw') ?></td><td><span class="sm-mono">L1 &hellip; L12</span></td><td><?= ev_t('LOX.Z_LAST') ?></td></tr>
</table>
<div class="sm-warnung"><?= ev_t('LOX.EM_WARNUNG') ?></div>
</div>

<h2><?= ev_e(ev_t('LOX.H_SCHRITTE')) ?></h2>
<div class="sm-step"><?= ev_t('LOX.M_S1') ?>
<?php if (empty($ev_cfg['mqtt_ein'])) { ?>
<div class="sm-warnung"><?= ev_t('LOX.M_S1_AUS') ?></div>
<?php } ?>
</div>

<div class="sm-step"><?= ev_t('LOX.M_S2') ?>
<p><span class="sm-mono"><?= ev_e($ev_gpraefix) ?>/#</span></p>
<?php if ($ev_gwf2 <= 1) { /* V1 oder nicht feststellbar: das Abo (ev_abo_datei()) */ ?>
<?php if ($ev_abo_da2) { ?>
<div class="sm-hinweis"><?= ev_t('MQTT.ABO_MITGELIEFERT') ?></div>
<?php } else { ?>
<div class="sm-warnung"><?= ev_t('MQTT.ABO_WARNUNG') ?></div>
<?php } ?>
<?php } ?>
<?php if ($ev_gwf2 !== 1) { /* V2 oder nicht feststellbar: die Hakenliste, aufgeklappt */ ?>
<div class="sm-hinweis"><?= sprintf(ev_t('LOX.M_S2_V2'), '<span class="sm-mono">' . ev_e($ev_gpraefix) . '</span>') ?></div>
<details open><summary><?= ev_e(sprintf(ev_t('LOX.M_HAKEN_AUF'), count($ev_haken))) ?></summary>
<table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?= ev_e(ev_t('LOX.M_T_THEMA')) ?></th><th><?= ev_e(ev_t('LOX.M_T_NAME')) ?></th><th><?= ev_e(ev_t('LOX.M_T_BEDEUTUNG')) ?></th><th><?= ev_e(ev_t('LOX.M_T_ART')) ?></th><th><?= ev_e(ev_t('LOX.M_T_NONCACHED')) ?></th></tr>
<?php foreach ($ev_haken as $ev_hi => $ev_hz) { ?>
<tr><td><?= (int) $ev_hi + 1 ?></td><td><span class="sm-mono"><?= ev_e($ev_hz[0]) ?></span></td><td><span class="sm-mono"><?= ev_e($ev_hz[1]) ?></span></td><td><?= ev_e($ev_hz[2]) ?></td><td><?= ev_e(ev_t($ev_hz[3] === 'text' ? 'LOX.M_ART_TEXT' : 'LOX.M_ART_ZAHL')) ?></td><td><?= ev_e(ev_t($ev_hz[4] ? 'LOX.M_NC_JA' : 'LOX.M_NC_NEIN')) ?></td></tr>
<?php } ?>
</table>
</details>
<p class="sm-hilfe"><?= ev_t('LOX.M_NONCACHED') ?></p>
<?php if ($ev_gwf2 === 0) { ?>
<p class="sm-hilfe"><?= ev_t('MQTT.ABO_UNBEKANNT') ?></p>
<?php } ?>
<?php } ?>
<p class="sm-hilfe"><?= ev_t('LOX.M_RECONNECT') ?></p>
</div>

<div class="sm-step"><?= ev_t('LOX.M_S3') ?>
<?php foreach (array(true, false) as $ev_nteil) {
    $ev_nz = array_values(array_filter($ev_namen, function ($z) use ($ev_nteil) { return $z['haken'] === $ev_nteil; }));
    if (!$ev_nteil) { ?>
<details><summary><?= ev_e(sprintf(ev_t('LOX.M_WEITERE'), count($ev_nz))) ?></summary>
<?php } ?>
<table class="sm-tbl">
<tr><th style="width:34px;">#</th><th><?= ev_e(ev_t('LOX.M_T_NAME')) ?></th><th><?= ev_e(ev_t('LOX.M_T_BEDEUTUNG')) ?></th><th><?= ev_e(ev_t('LOX.M_T_BEREICH')) ?></th><th><?= ev_e(ev_t('LOX.M_T_ART')) ?></th><th><?= ev_e(ev_t('LOX.M_T_OHNE')) ?></th><th><?= ev_e(ev_t('LOX.M_T_MUSTER')) ?></th></tr>
<?php foreach ($ev_nz as $ev_ni => $ev_nn) { ?>
<tr><td><?= (int) $ev_ni + 1 ?></td><td><span class="sm-mono"><?= ev_e($ev_nn['name']) ?></span> <button data-role="none" type="button" class="sm-kopie" data-kopie="<?= ev_e($ev_nn['name']) ?>"><?= ev_e(ev_t('LOX.M_KOPIEREN')) ?></button></td><td><?= ev_e($ev_nn['bedeutung']) ?></td><td><?= $ev_nn['art'] === 'text' ? '&ndash;' : ev_e($ev_nn['bereich']) ?></td><td><?= ev_e(ev_t($ev_nn['art'] === 'text' ? 'LOX.M_ART_TEXT' : 'LOX.M_ART_ZAHL')) ?></td><td><span class="sm-mono"><?= ev_e($ev_nn['ohne']) ?></span></td><td><?= ev_e(ev_t($ev_nn['im_muster'] ? 'MQTT.RETAIN_JA' : 'MQTT.RETAIN_NEIN')) ?></td></tr>
<?php } ?>
</table>
<?php if (!$ev_nteil) { ?>
</details>
<?php } ?>
<?php } ?>
<p class="sm-hilfe"><?= ev_t('LOX.M_S3_DIGITAL') ?></p>
<p class="sm-hilfe"><?= ev_t('LOX.M_S3_RECHTE') ?></p>
<p class="sm-hilfe"><?= ev_t('LOX.M_S3_MUSTER') ?></p>
<p class="sm-hilfe"><?= ev_t('LOX.M_S3_PRAEFIX') ?></p>
<p class="sm-hilfe"><?= ev_t('LOX.M_S3_OHNE') ?></p>
<script>
(function () {
    document.querySelectorAll('.sm-kopie').forEach(function (k) {
        k.addEventListener('click', function () {
            var n = k.getAttribute('data-kopie');
            var fertig = function () { k.textContent = <?= json_encode(ev_t('LOX.M_KOPIERT')) ?>; };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(n).then(fertig);
            } else {
                var f = document.createElement('textarea');
                f.value = n; document.body.appendChild(f); f.select();
                try { document.execCommand('copy'); fertig(); } catch (e) {}
                document.body.removeChild(f);
            }
        });
    });
})();
</script>
</div>

<div class="sm-step"><?= sprintf(ev_t('LOX.M_S4'), $ev_gn('status/zaehler'), $ev_gn('ok'), $ev_gn('fehler_nr')) ?>
<p class="sm-hilfe"><?= ev_t('LOX.S_AUSFALL') ?></p>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('LOX.T_ABLESEN')) ?></th><th><?= ev_e(ev_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<tr><td><?= $ev_gn('ok') ?></td><td><?= ev_t('LOX.A_OK') ?></td></tr>
<?php foreach (array(0, 1, 2, 3, 4, 5) as $ev_fnr) { ?>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('fehler_nr')) ?> = <?= (int) $ev_fnr ?></span></td><td><?= ev_t('LOX.A_NR' . $ev_fnr) ?></td></tr>
<?php } ?>
<tr><td><?= $ev_gn('betriebsbereit') ?></td><td><?= ev_t('LOX.A_BETRIEBSBEREIT') ?></td></tr>
<tr><td><?= $ev_gn('dienst') ?></td><td><?= ev_t('LOX.A_DIENST') ?></td></tr>
</table>
<div class="sm-warnung"><?= ev_t('LOX.A_WARNUNG') ?></div>
</div>

<div class="sm-step"><?= ev_t('LOX.M_S5') ?>
<?php if ($ev_bliste === null) { ?>
<div class="sm-warnung"><?= ev_t('LOX.M_S5_KEINE') ?></div>
<?php } else { ?>
<?php if (empty($ev_cfg['steuerung_ein'])) { ?>
<div class="sm-warnung"><?= ev_t('BEFEHL.HAKEN_STEUERUNG_AUS') ?></div>
<?php } ?>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('BEFEHL.T_BEDEUTUNG')) ?></th><th><?= ev_e(ev_t('BEFEHL.T_TITEL')) ?></th><th><?= ev_e(ev_t('BEFEHL.T_LOXONE')) ?></th><th><?= ev_e(ev_t('BEFEHL.T_EINGREIFEND')) ?></th><th><?= ev_e(ev_t('BEFEHL.T_SPERRE')) ?></th></tr>
<?php foreach ($ev_bliste['befehle'] as $ev_bb) { ?>
<tr><td><?= ev_e(ev_t($ev_bb['kachel'])) ?></td><td><?= ev_e($ev_bb['titel']) ?></td><td><span class="sm-mono"><?= ev_e($ev_bb['loxone']['ein']) ?></span><?= $ev_bb['loxone']['aus'] !== '' ? '<br><span class="sm-mono">' . ev_e($ev_bb['loxone']['aus']) . '</span>' : '' ?></td><td><?= ev_e(ev_t($ev_bb['eingreifend'] ? 'MQTT.RETAIN_JA' : 'MQTT.RETAIN_NEIN')) ?></td><td><?= (int) $ev_bb['sperre_s'] ?> s</td></tr>
<?php } ?>
</table>
<p class="sm-hilfe"><?= ev_t('LOX.M_S5_LP') ?></p>
<p class="sm-hilfe"><?= ev_e(ev_t('BEFEHL.T_QUITTUNG')) ?>: <span class="sm-mono"><?= ev_e($ev_gpraefix) ?>/befehl/…/quittung</span> – <?= ev_t('BEFEHL.Q_AUSGEFUEHRT') ?></p>
<p class="sm-hilfe"><?= ev_t('LOX.M_S5_SPERRE') ?></p>
<p class="sm-hilfe"><?= ev_t('LOX.M_S5_NICHTS') ?></p>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= ev_t('LEGENDE.TECHNIK') ?></span>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit" name="vorlage_bb" value="1"><?= ev_e(ev_t('BEFEHL.K_VORLAGE')) ?></button>
</form>
</div>
<p class="sm-hilfe"><?= ev_t('LOX.M_S5_VORLAGE') ?></p>
<?php } ?>
<p class="sm-hilfe"><?= ev_t('LOX.M_S5_FACHLEUTE') ?></p>
</div>

<div class="sm-step"><b><?= ev_e(ev_t('LOX.S4_T')) ?></b><br>
<?= ev_t('LOX.S4') ?>
<?php
/* Welle Bild 12 VOLL (0.9.43): vier Seiten aus dem LoxBerry-Plugins Musterprojekt, je Seite Ueberschrift, Kasten,
 * Tabelle, Hinweise, Bild, Link. Gruppe 4 / MQTT (0.9.45): die Zeilen aus Musterprojekt/baustein_listen.txt (Stand
 * 21.10.2026, "EVCC" 54, "EVCC Ladepunkt 1" 32, "EVCC Steuerung" 27, "EVCC Hausspeicher und Tarif" 33 Zeilen):
 * Virtuelle Eingaenge mit dem Namen, den das MQTT-Gateway vergibt (ev_mqtt_gateway_name()), Befehle am gemeinsamen
 * Ausgang "LoxBerry MQTT-Gateway" - der Befehl aus ev_befehl_loxone() (eingestelltes Praefix, <v.3> fuer Preisgrenze,
 * Energieziel und Netzladegrenze). Texte aus [BAUSTEIN]; jede Zelle ist fertiges, maskiertes HTML.
 * Zeile: array(Nr, Typ, Name, Parameter, Eingaenge). */
$ev_bs_k = function ($schluessel, $argumente = array()) {
    $s = (string) ev_t('BAUSTEIN.' . $schluessel);
    return ev_e($argumente ? vsprintf($s, $argumente) : $s);
};
$ev_bs_m = '&mdash;';
$ev_bs_mono = function ($s) { return '<span class="sm-mono">' . ev_e($s) . '</span>'; };
$ev_bs_vq_t = 'LoxBerry MQTT-Gateway';
$ev_bs_gw = function ($thema) { return ev_mqtt_gateway_name($thema); };
$ev_bs_ein = function ($nr) use ($ev_bs_k) { return $ev_bs_k('E_EIN', array($nr)); };
$ev_bs_aus = function ($pin, $nr) use ($ev_bs_k) { return $ev_bs_k('E_AUSGANG', array($pin, $nr)); };
$ev_bs_par = function ($param) use ($ev_bs_k, $ev_bs_m) { return $param === '' ? $ev_bs_m : $ev_bs_k($param); };
/* Virtueller Eingang: Name = Gateway-Name des Themas. */
$ev_bs_ve = function ($nr, $thema, $param) use ($ev_bs_k, $ev_bs_mono, $ev_bs_par, $ev_bs_gw, $ev_bs_m) {
    return array($nr, $ev_bs_k('B_VIMQTT', array('EVCC')), $ev_bs_mono($ev_bs_gw($thema)), $ev_bs_par($param), $ev_bs_m);
};
/* Befehl am Ausgang "LoxBerry MQTT-Gateway": Name <S>_NAME, Parameter <S>_PARAM mit dem Befehl (%1$s, AUS %2$s). */
$ev_bs_va = function ($nr, $aktion, $s, $verb) use ($ev_bs_k, $ev_bs_vq_t) {
    return array($nr, $ev_bs_k('B_VQMQTT', array($ev_bs_vq_t)), $ev_bs_k($s . '_NAME'),
                 $ev_bs_k($s . '_PARAM', ev_befehl_loxone($aktion)), $verb);
};
/* Virtueller Texteingang: Name = Gateway-Name des Themas. */
$ev_bs_tx_z = function ($nr, $thema, $param) use ($ev_bs_k, $ev_bs_mono, $ev_bs_par, $ev_bs_gw, $ev_bs_m) {
    return array($nr, $ev_bs_k('T_TEXTEIN'), $ev_bs_mono($ev_bs_gw($thema)), $ev_bs_par($param), $ev_bs_m);
};
/* Uebriger Baustein: Typ-Schluessel, Name <S>_NAME, Parameter <S>_PARAM. */
$ev_bs_zl = function ($nr, $typ, $s, $param, $verb) use ($ev_bs_k, $ev_bs_par) {
    return array($nr, $ev_bs_k($typ), $ev_bs_k($s . '_NAME'), $ev_bs_par($param), $verb);
};
$ev_bs_seiten = array(
    array('kopf' => 'BL_EVCC', 'seite' => 'EVCC', 'bild' => 'einbindung_loxone.png', 'zeilen' => array(
        $ev_bs_ve(1, 'status/zaehler', 'S1_01_PARAM'),
        $ev_bs_zl(2, 'T_EM', 'S1_02', 'S1_02_PARAM', 'Gpwr = #44, Ppwr = #45, Spwr = #46, Soc = #47, IL1 = #48'),
        $ev_bs_zl(3, 'T_STATUS', 'S1_03', 'S1_03_PARAM', 'V1 = #49, V2 = #48, V3 = #50, V4 = #28, V5 = #29, V6 = #31, V7 = #32, V8 = #33'),
        $ev_bs_zl(4, 'T_FLANKE', 'S1_04', 'S1_04_PARAM', $ev_bs_ein(49)),
        $ev_bs_zl(5, 'T_BENACHR', 'S1_05', 'S1_05_PARAM', $ev_bs_ein(34)),
        $ev_bs_zl(6, 'T_NICHT', 'S1_06', 'S1_06_PARAM', 'I = #17'),
        $ev_bs_zl(7, 'T_UNGLEICH', 'S1_07', 'S1_07_PARAM', 'I1 = #51'),
        $ev_bs_zl(8, 'T_ODER', 'S1_08', '', 'I1 = #7, I2 = #6'),
        $ev_bs_zl(9, 'T_BENACHR', 'S1_09', 'S1_09_PARAM', $ev_bs_ein(25)),
        $ev_bs_zl(10, 'T_KLEINERGLEICH', 'S1_10', 'S1_10_PARAM', 'I1 = #52'),
        $ev_bs_zl(11, 'T_UND', 'S1_11', 'S1_11_PARAM', 'I1 = #10, I2 = #53'),
        $ev_bs_va(12, 'modus', 'S1_12', $ev_bs_ein(35)),
        $ev_bs_zl(13, 'T_SCHWELLE', 'S1_13', 'S1_13_PARAM', $ev_bs_ein(54)),
        $ev_bs_ve(14, 'haus_kw', 'S1_14_PARAM'),
        $ev_bs_ve(15, 'gruen_haus', 'S1_15_PARAM'),
        $ev_bs_zl(16, 'T_STATUS', 'S1_16', 'S1_16_PARAM', 'V1 = #45, V2 = #14, V3 = #44, V4 = #46, V5 = #47, V6 = #15'),
        $ev_bs_ve(17, 'ok', 'S1_17_PARAM'),
        $ev_bs_ve(18, 'betriebsbereit', 'S1_18_PARAM'),
        $ev_bs_ve(19, 'dienst', 'S1_19_PARAM'),
        $ev_bs_zl(20, 'T_KONSTANTE', 'S1_20', 'S1_20_PARAM', $ev_bs_m),
        $ev_bs_zl(21, 'T_VALID', 'S1_21', 'S1_21_PARAM', 'V = #1, En = #20'),
        $ev_bs_zl(22, 'T_NICHT', 'S1_22', '', 'I = #18'),
        $ev_bs_zl(23, 'T_ODER', 'S1_23', '', 'I1 = ' . $ev_bs_aus('E', 21) . ', I2 = #22'),
        $ev_bs_zl(24, 'T_ODER', 'S1_24', 'S1_24_PARAM', 'I1 = #8, I2 = #23'),
        $ev_bs_zl(25, 'T_EVZ', 'S1_25', 'S1_25_PARAM', $ev_bs_ein(24)),
        $ev_bs_tx_z(26, 'letzter_fehler', 'S1_26_PARAM'),
        $ev_bs_zl(27, 'T_STATUS', 'S1_27', 'S1_27_PARAM', 'V1 = ' . $ev_bs_aus('E', 21) . ', V2 = #19, V3 = #51, V4 = #26, V5 = #17'),
        $ev_bs_ve(28, 'lp1_verbunden', 'S1_28_PARAM'),
        $ev_bs_ve(29, 'lp1_modus_nr', 'S1_29_PARAM'),
        $ev_bs_ve(30, 'lp1_limit_soc', 'S1_30_PARAM'),
        $ev_bs_ve(31, 'lp1_pv_warten_min', 'S1_31_PARAM'),
        $ev_bs_ve(32, 'lp1_phasen_warten_min', 'S1_32_PARAM'),
        $ev_bs_zl(33, 'T_GROESSERGLEICH', 'S1_33', 'S1_33_PARAM', 'V1 = #50, V2 = #30'),
        $ev_bs_zl(34, 'T_UND', 'S1_34', 'S1_34_PARAM', 'I1 = ' . $ev_bs_aus('Off', 4) . ', I2 = #33'),
        $ev_bs_zl(35, 'T_RADIO', 'S1_35', 'S1_35_PARAM', $ev_bs_m),
        $ev_bs_ve(36, 'tarif_netz', 'S1_36_PARAM'),
        $ev_bs_ve(37, 'preis_stunden', 'S1_37_PARAM'),
        $ev_bs_ve(38, 'preis_guenstigste_stunde', 'S1_38_PARAM'),
        $ev_bs_ve(39, 'lp1_smartcost_aktiv', 'S1_39_PARAM'),
        $ev_bs_zl(40, 'T_STATUS', 'S1_40', 'S1_40_PARAM', 'V1 = #36, V2 = #52, V3 = #37, V4 = #11, V5 = #53, V6 = #38, V7 = #39'),
        $ev_bs_ve(41, 'prognose_heute', 'S1_41_PARAM'),
        $ev_bs_ve(42, 'prognose_uebermorgen', 'S1_42_PARAM'),
        $ev_bs_zl(43, 'T_STATUS', 'S1_43', 'S1_43_PARAM', 'V1 = #13, V2 = #41, V3 = #54, V4 = #42'),
        $ev_bs_ve(44, 'netz_kw', 'S1_44_PARAM'),
        $ev_bs_ve(45, 'pv_kw', 'S1_45_PARAM'),
        $ev_bs_ve(46, 'speicher_kw', 'S1_46_PARAM'),
        $ev_bs_ve(47, 'speicher_soc', 'S1_47_PARAM'),
        $ev_bs_ve(48, 'lp1_leistung_kw', 'S1_48_PARAM'),
        $ev_bs_ve(49, 'lp1_laedt', 'S1_49_PARAM'),
        $ev_bs_ve(50, 'lp1_fahrzeug_soc', 'S1_50_PARAM'),
        $ev_bs_ve(51, 'fehler_nr', 'S1_51_PARAM'),
        $ev_bs_ve(52, 'preis_rang', 'S1_52_PARAM'),
        $ev_bs_ve(53, 'preis_ok', 'S1_53_PARAM'),
        $ev_bs_ve(54, 'prognose_morgen', 'S1_54_PARAM'),
        ),
        'schritte' => array(
            array('S1_SCHRITT1', array()),
            array('S1_SCHRITT2', array(ev_t('REITER.EINSTELLUNGEN'), ev_t('EINST.L_URL'), ev_t('EINST.L_LADEPUNKTE'), ev_t('EINST.L_FAHRZEUGE'), ev_t('EINST.L_TARIFE'), ev_t('EINST.L_STEUERUNG'))),
            array('S1_SCHRITT3', array(ev_t('REITER.MQTT'), ev_t('EINST.L_MQTT_EIN'), $ev_cfg['mqtt_topic'], ev_t('BEFEHL.HAKEN_EIN'))),
            array('S1_SCHRITT4', array()),
            array('S1_SCHRITT5', array($ev_bs_vq_t, ev_t('BEFEHL.K_VORLAGE'))),
            array('S1_SCHRITT6', array($ev_bs_vq_t, $ev_bs_k('S1_12_NAME'))),
            array('S1_SCHRITT7', array($ev_bs_gw('letzter_fehler'))),
            array('S1_SCHRITT8', array()),
            array('S1_SCHRITT9', array(ev_t('LOX.T_VERBINDEN'))),
            array('S1_SCHRITT10', array(ev_t('LOX.T_PARAMETER'))),
            array('S1_SCHRITT11', array()),
            array('S1_SCHRITT12', array($ev_bs_gw('lp1_leistung_kw'))),
            array('S1_SCHRITT13', array(ev_t('REITER.TEST'))),
        ),
        'hinweise' => array(
            array('S1_H1', array()),
            array('S1_H2', array()),
            array('S1_H3', array()),
            array('S1_H4', array($ev_bs_gw('dienst'))),
            array('S1_H5', array(ev_t('BEFEHL.HAKEN_EIN'), ev_t('EINST.L_STEUERUNG'))),
            array('S1_H6', array()),
            array('S1_H7', array(ev_befehl_titel('modus', 1))),
        )),
    array('kopf' => 'BL_LP1', 'seite' => 'EVCC Ladepunkt 1', 'bild' => 'einbindung_loxone_ladepunkt_1.png', 'zeilen' => array(
        $ev_bs_ve(1, 'lp1_geladen_kwh', 'S2_01_PARAM'),
        $ev_bs_ve(2, 'lp1_ladedauer_min', 'S2_02_PARAM'),
        $ev_bs_ve(3, 'lp1_solaranteil', 'S2_03_PARAM'),
        $ev_bs_ve(4, 'lp1_sitzung_preis', 'S2_04_PARAM'),
        $ev_bs_ve(5, 'lp1_sitzung_preis_kwh', 'S2_05_PARAM'),
        $ev_bs_ve(6, 'lp1_sitzung_co2', 'S2_06_PARAM'),
        $ev_bs_ve(7, 'lp1_rest_kwh', 'S2_07_PARAM'),
        $ev_bs_ve(8, 'lp1_restzeit_min', 'S2_08_PARAM'),
        $ev_bs_zl(9, 'T_STATUS', 'S2_09', 'S2_09_PARAM', 'V1 = #1, V2 = #2, V3 = #3, V4 = #4, V5 = #5, V6 = #6, V7 = #7, V8 = #8'),
        $ev_bs_ve(10, 'lp1_gesamt_kwh', 'S2_10_PARAM'),
        $ev_bs_ve(11, 'lp1_phasen', 'S2_11_PARAM'),
        $ev_bs_ve(12, 'lp1_strom_a', 'S2_12_PARAM'),
        $ev_bs_ve(13, 'lp1_freigegeben', 'S2_13_PARAM'),
        $ev_bs_ve(14, 'lp1_fahrzeug_km', 'S2_14_PARAM'),
        $ev_bs_tx_z(15, 'lp1_fahrzeug_name', 'S2_15_PARAM'),
        $ev_bs_zl(16, 'T_STATUS', 'S2_16', 'S2_16_PARAM', 'V1 = #11, V2 = #12, V3 = #13, V4 = #14, V5 = #15, V6 = #10'),
        $ev_bs_ve(17, 'lp1_min_soc', 'S2_17_PARAM'),
        $ev_bs_ve(18, 'lp1_minstrom_a', 'S2_18_PARAM'),
        $ev_bs_ve(19, 'lp1_maxstrom_a', 'S2_19_PARAM'),
        $ev_bs_ve(20, 'lp1_phasen_soll', 'S2_20_PARAM'),
        $ev_bs_ve(21, 'lp1_prioritaet', 'S2_21_PARAM'),
        $ev_bs_ve(22, 'lp1_smartcost_grenze', 'S2_22_PARAM'),
        $ev_bs_ve(23, 'lp1_batterieboost', 'S2_23_PARAM'),
        $ev_bs_zl(24, 'T_STATUS', 'S2_24', 'S2_24_PARAM', 'V1 = #17, V2 = #18, V3 = #19, V4 = #20, V5 = #21, V6 = #22, V7 = #23'),
        $ev_bs_ve(25, 'lp1_plan_aktiv', 'S2_25_PARAM'),
        $ev_bs_ve(26, 'lp1_plan_soc', 'S2_26_PARAM'),
        $ev_bs_ve(27, 'lp1_plan_kwh', 'S2_27_PARAM'),
        $ev_bs_zl(28, 'T_STATUS', 'S2_28', 'S2_28_PARAM', 'V1 = #25, V2 = #26, V3 = #27'),
        $ev_bs_ve(29, 'fz1_soc', 'S2_29_PARAM'),
        $ev_bs_ve(30, 'fz1_km', 'S2_30_PARAM'),
        $ev_bs_ve(31, 'fz1_limit_soc', 'S2_31_PARAM'),
        $ev_bs_zl(32, 'T_STATUS', 'S2_32', 'S2_32_PARAM', 'V1 = #29, V2 = #30, V3 = #31'),
        ),
        'schritte' => array(
            array('S2_SCHRITT1', array()),
            array('S2_SCHRITT2', array($ev_bs_gw('lp1_gesamt_kwh'))),
            array('S2_SCHRITT3', array($ev_bs_gw('lp1_fahrzeug_name'))),
            array('S2_SCHRITT4', array(ev_t('LOX.T_PARAMETER'))),
        ),
        'hinweise' => array(
            array('S2_H1', array()),
            array('S2_H2', array()),
            array('S2_H3', array($ev_bs_gw('lp2_fahrzeug_name'))),
        )),
    array('kopf' => 'BL_STEUERUNG', 'seite' => 'EVCC Steuerung', 'bild' => 'einbindung_loxone_steuerung.png', 'zeilen' => array(
        $ev_bs_zl(1, 'T_VSCHIEBER', 'S3_01', 'S3_01_PARAM', $ev_bs_m),
        $ev_bs_va(2, 'limitsoc', 'S3_02', $ev_bs_ein(1)),
        $ev_bs_zl(3, 'T_VSCHIEBER', 'S3_03', 'S3_03_PARAM', $ev_bs_m),
        $ev_bs_va(4, 'minsoc', 'S3_04', $ev_bs_ein(3)),
        $ev_bs_zl(5, 'T_RADIO', 'S3_05', 'S3_05_PARAM', $ev_bs_m),
        $ev_bs_zl(6, 'T_FORMEL', 'S3_06', 'S3_06_PARAM', 'I1 = #5'),
        $ev_bs_va(7, 'phasen', 'S3_07', $ev_bs_ein(6)),
        $ev_bs_zl(8, 'T_VSCHIEBER', 'S3_08', 'S3_08_PARAM', $ev_bs_m),
        $ev_bs_va(9, 'minstrom', 'S3_09', $ev_bs_ein(8)),
        $ev_bs_zl(10, 'T_VSCHIEBER', 'S3_10', 'S3_10_PARAM', $ev_bs_m),
        $ev_bs_va(11, 'maxstrom', 'S3_11', $ev_bs_ein(10)),
        $ev_bs_zl(12, 'T_VSCHIEBER', 'S3_12', 'S3_12_PARAM', $ev_bs_m),
        $ev_bs_va(13, 'prioritaet', 'S3_13', $ev_bs_ein(12)),
        $ev_bs_zl(14, 'T_VSCHIEBER', 'S3_14', 'S3_14_PARAM', $ev_bs_m),
        $ev_bs_va(15, 'smartcostlimit', 'S3_15', $ev_bs_ein(14)),
        $ev_bs_zl(16, 'T_VSCHALTER', 'S3_16', 'S3_16_PARAM', $ev_bs_m),
        $ev_bs_va(17, 'batterieboost', 'S3_17', $ev_bs_ein(16)),
        $ev_bs_zl(18, 'T_VSCHIEBER', 'S3_18', 'S3_18_PARAM', $ev_bs_m),
        $ev_bs_va(19, 'plansoc_ziel', 'S3_19', $ev_bs_ein(18)),
        $ev_bs_zl(20, 'T_VSCHIEBER', 'S3_20', 'S3_20_PARAM', $ev_bs_m),
        $ev_bs_va(21, 'plansoc_stunden', 'S3_21', $ev_bs_ein(20)),
        $ev_bs_zl(22, 'T_VTASTE', 'S3_22', 'S3_22_PARAM', $ev_bs_m),
        $ev_bs_va(23, 'planaus', 'S3_23', $ev_bs_ein(22)),
        $ev_bs_zl(24, 'T_VSCHIEBER', 'S3_24', 'S3_24_PARAM', $ev_bs_m),
        $ev_bs_va(25, 'limitenergie', 'S3_25', $ev_bs_ein(24)),
        $ev_bs_zl(26, 'T_VTASTE', 'S3_26', 'S3_26_PARAM', $ev_bs_m),
        $ev_bs_va(27, 'fahrzeugaus', 'S3_27', $ev_bs_ein(26)),
        ),
        'schritte' => array(
            array('S3_SCHRITT1', array(ev_t('BEFEHL.HAKEN_EIN'), ev_t('EINST.L_STEUERUNG'))),
            array('S3_SCHRITT2', array($ev_bs_vq_t)),
            array('S3_SCHRITT3', array()),
            array('S3_SCHRITT4', array()),
            array('S3_SCHRITT5', array()),
            array('S3_SCHRITT6', array($ev_bs_gw('lp1_limit_soc'))),
        ),
        'hinweise' => array(
            array('S3_H1', array()),
            array('S3_H2', array()),
            array('S3_H3', array()),
            array('S3_H4', array()),
            array('S3_H5', array(ev_befehl_titel('fahrzeug', 1, 1))),
            array('S3_H6', array()),
        )),
    array('kopf' => 'BL_SPEICHER', 'seite' => 'EVCC Hausspeicher und Tarif', 'bild' => 'einbindung_loxone_hausspeicher_tarif.png', 'zeilen' => array(
        $ev_bs_zl(1, 'T_RADIO', 'S4_01', 'S4_01_PARAM', $ev_bs_m),
        $ev_bs_va(2, 'batteriemodus', 'S4_02', $ev_bs_ein(1)),
        $ev_bs_zl(3, 'T_VSCHIEBER', 'S4_03', 'S4_03_PARAM', $ev_bs_m),
        $ev_bs_va(4, 'prioritaetssoc', 'S4_04', $ev_bs_ein(3)),
        $ev_bs_zl(5, 'T_VSCHIEBER', 'S4_05', 'S4_05_PARAM', $ev_bs_m),
        $ev_bs_va(6, 'puffersoc', 'S4_06', $ev_bs_ein(5)),
        $ev_bs_zl(7, 'T_VSCHIEBER', 'S4_07', 'S4_07_PARAM', $ev_bs_m),
        $ev_bs_va(8, 'residualleistung', 'S4_08', $ev_bs_ein(7)),
        $ev_bs_zl(9, 'T_VSCHALTER', 'S4_09', 'S4_09_PARAM', $ev_bs_m),
        $ev_bs_va(10, 'entladeregelung', 'S4_10', $ev_bs_ein(9)),
        $ev_bs_zl(11, 'T_VSCHIEBER', 'S4_11', 'S4_11_PARAM', $ev_bs_m),
        $ev_bs_va(12, 'netzladegrenze', 'S4_12', $ev_bs_ein(11)),
        $ev_bs_zl(13, 'T_VTASTE', 'S4_13', 'S4_13_PARAM', $ev_bs_m),
        $ev_bs_va(14, 'netzladenaus', 'S4_14', $ev_bs_ein(13)),
        $ev_bs_ve(15, 'batteriemodus_nr', 'S4_15_PARAM'),
        $ev_bs_ve(16, 'prioritaets_soc', 'S4_16_PARAM'),
        $ev_bs_ve(17, 'puffer_soc', 'S4_17_PARAM'),
        $ev_bs_ve(18, 'residualleistung_w', 'S4_18_PARAM'),
        $ev_bs_ve(19, 'entladeregelung', 'S4_19_PARAM'),
        $ev_bs_ve(20, 'netzladen_aktiv', 'S4_20_PARAM'),
        $ev_bs_ve(21, 'speicher_kapazitaet_kwh', 'S4_21_PARAM'),
        $ev_bs_ve(22, 'speicher_soc', 'S4_22_PARAM'),
        $ev_bs_zl(23, 'T_STATUS', 'S4_23', 'S4_23_PARAM', 'V1 = #15, V2 = #16, V3 = #17, V4 = #18, V5 = #19, V6 = #20, V7 = #21, V8 = #22'),
        $ev_bs_ve(24, 'tarif_einspeisung', 'S4_24_PARAM'),
        $ev_bs_ve(25, 'tarif_co2', 'S4_25_PARAM'),
        $ev_bs_ve(26, 'preis_min_24h', 'S4_26_PARAM'),
        $ev_bs_ve(27, 'preis_max_24h', 'S4_27_PARAM'),
        $ev_bs_ve(28, 'preis_schnitt_24h', 'S4_28_PARAM'),
        $ev_bs_ve(29, 'preis_ok', 'S4_29_PARAM'),
        $ev_bs_zl(30, 'T_STATUS', 'S4_30', 'S4_30_PARAM', 'V1 = #29, V2 = #26, V3 = #27, V4 = #28, V5 = #24, V6 = #25'),
        $ev_bs_ve(31, 'gruen_laden', 'S4_31_PARAM'),
        $ev_bs_ve(32, 'zusatz_kw', 'S4_32_PARAM'),
        $ev_bs_zl(33, 'T_STATUS', 'S4_33', 'S4_33_PARAM', 'V1 = #31, V2 = #32'),
        ),
        'schritte' => array(
            array('S4_SCHRITT1', array()),
            array('S4_SCHRITT2', array($ev_bs_vq_t)),
            array('S4_SCHRITT3', array()),
            array('S4_SCHRITT4', array(ev_t('LOX.T_PARAMETER'))),
            array('S4_SCHRITT5', array()),
        ),
        'hinweise' => array(
            array('S4_H1', array()),
            array('S4_H2', array()),
            array('S4_H3', array()),
            array('S4_H4', array()),
        )),
);
?>
<?php foreach ($ev_bs_seiten as $ev_bs_s) { ?>
<h4 class="sm-h4"><?= ev_e(ev_t('LOX.' . $ev_bs_s['kopf'])) ?></h4>
<div class="sm-hinweis"><b><?= $ev_bs_k('SCHRITTE_TITEL') ?></b>
<ol class="sm-schritte">
<?php foreach ($ev_bs_s['schritte'] as $ev_bs_x) { ?>
<li><?= $ev_bs_k($ev_bs_x[0], $ev_bs_x[1]) ?></li>
<?php } ?>
</ol></div>
<table class="sm-tbl">
<tr><th>#</th><th><?= ev_e(ev_t('LOX.T_BAUSTEIN')) ?></th><th><?= ev_e(ev_t('LOX.T_NAME')) ?></th><th><?= ev_e(ev_t('LOX.T_PARAMETER')) ?></th><th><?= ev_e(ev_t('LOX.T_VERBINDEN')) ?></th></tr>
<?php foreach ($ev_bs_s['zeilen'] as $ev_bs_z) { ?>
<tr><td><?= (int) $ev_bs_z[0] ?></td><td><?= $ev_bs_z[1] ?></td><td><?= $ev_bs_z[2] ?></td><td><?= $ev_bs_z[3] ?></td><td><?= $ev_bs_z[4] ?></td></tr>
<?php } ?>
</table>
<div class="sm-warnung"><b><?= $ev_bs_k('HINWEISE_TITEL') ?></b>
<ul class="sm-schritte">
<?php foreach ($ev_bs_s['hinweise'] as $ev_bs_x) { ?>
<li><?= $ev_bs_k($ev_bs_x[0], $ev_bs_x[1]) ?></li>
<?php } ?>
</ul></div>
<figure class="sm-bild">
<img src="<?= ev_e($ev_bs_s['bild']) ?>" alt="<?= ev_e(sprintf(ev_t('LOX.BILD_ALT'), $ev_bs_s['seite'])) ?>" loading="lazy">
<figcaption><?= ev_e(sprintf(ev_t('LOX.BILD_UNTERSCHRIFT'), $ev_bs_s['seite'])) ?></figcaption>
</figure>
<p class="sm-hilfe"><?= ev_t('LOX.MUSTERPROJEKT') ?></p>
<?php } ?>
</div>

<div class="sm-step"><b><?= ev_e(ev_t('LOX.S_GRUND_T')) ?></b><br>
<?= ev_t('LOX.S_GRUND') ?>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('LOX.T_ABLESEN')) ?></th><th><?= ev_e(ev_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('lp1_laedt')) ?> = 1</span></td><td><?= ev_t('LOX.G_LAEDT') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('lp1_verbunden')) ?> = 0</span></td><td><?= ev_t('LOX.G_KEIN_FZ') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('lp1_modus_nr')) ?> = 0</span></td><td><?= ev_t('LOX.G_AUS') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('lp1_pv_warten_min')) ?> &gt; 0</span></td><td><?= ev_t('LOX.G_PV') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('lp1_phasen_warten_min')) ?> &gt; 0</span></td><td><?= ev_t('LOX.G_PHASEN') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e(ev_mqtt_gateway_name('lp1_fahrzeug_soc')) ?> &ge; <?= ev_e(ev_mqtt_gateway_name('lp1_limit_soc')) ?></span></td><td><?= ev_t('LOX.G_VOLL') ?></td></tr>
</table>
<?= ev_t('LOX.S_GRUND_HINWEIS') ?>
</div>

<div class="sm-step"><?= sprintf(ev_t('LOX.M_S8'), $ev_gn('status/zaehler'), $ev_gn('ok')) ?></div>

<h2><?= ev_e(ev_t('SPOT.H')) ?></h2>
<div class="sm-hinweis"><?= ev_t('SPOT.EINLEITUNG') ?></div>
<?php if (empty($ev_cfg['tarife_ein'])) { ?>
<div class="sm-hilfe"><?= ev_t('SPOT.GESPERRT') ?></div>
<?php } else { ?>
<div class="sm-step"><b><?= ev_e(ev_t('SPOT.H_WERTE')) ?></b><br>
<?= ev_t('SPOT.WERTE_TEXT') ?>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('LOX.T_VONHIER')) ?></th><th><?= ev_e(ev_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<?php foreach (array('tarif_netz' => 'Z_NETZ', 'tarif_einspeisung' => 'Z_EINSPEISUNG', 'tarif_co2' => 'Z_CO2',
                     'lp1_smartcost_aktiv' => 'Z_AKTIV', 'preis_min_24h' => 'Z_MIN', 'preis_max_24h' => 'Z_MAX',
                     'preis_schnitt_24h' => 'Z_SCHNITT', 'preis_rang' => 'Z_RANG', 'preis_stunden' => 'Z_ANZAHL',
                     'preis_guenstigste_stunde' => 'Z_BESTE', 'preis_ok' => 'Z_OK') as $ev_sf => $ev_sk) { ?>
<tr><td><?= $ev_gn($ev_sf) ?></td><td><?= ev_t('SPOT.' . $ev_sk) ?></td></tr>
<?php } ?>
</table>
<div class="sm-hinweis"><?= sprintf(ev_t('SPOT.RANG_REZEPT'), $ev_gn('preis_ok'), $ev_gn('preis_rang'),
    $ev_gn('preis_ok')) ?></div>
</div>

<div class="sm-step"><b><?= ev_e(ev_t('SPOT.H_GRENZE')) ?></b><br>
<?= ev_t('SPOT.GRENZE_TEXT') ?>
<?php list($ev_sgr) = ev_befehl_loxone('smartcostlimit'); ?>
<div class="sm-pre"><?= ev_e($ev_sgr) ?></div>
<?= ev_t('SPOT.GRENZE_EINHEIT') ?>
<?php if (empty($ev_cfg['steuerung_ein'])) { ?>
<div class="sm-hilfe"><?= ev_t('SPOT.GRENZE_GESPERRT') ?></div>
<?php } ?>
</div>

<div class="sm-step"><b><?= ev_e(ev_t('SPOT.H_REZEPT')) ?></b><br>
<?= sprintf(ev_t('SPOT.REZEPT'), $ev_gn('tarif_netz'), $ev_gn('lp1_smartcost_aktiv')) ?>
<div class="sm-warnung"><?= ev_t('SPOT.WARNUNG') ?></div>
</div>
<?php } ?>

<h2><?= ev_e(ev_t('DIREKT.H')) ?></h2>
<div class="sm-hinweis"><?= ev_t('DIREKT.EINLEITUNG') ?></div>
<div class="sm-step"><b><?= ev_e(ev_t('DIREKT.H_BEDINGUNG')) ?></b><br>
<?php if ((string) $ev_cfg['passwort'] !== '') { ?>
<div class="sm-warnung"><?= ev_t('DIREKT.PASSWORT_GESETZT') ?></div>
<?php } else { ?>
<div class="sm-hilfe"><?= ev_t('DIREKT.PASSWORT_LEER') ?></div>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('LOX.T_BEFEHL')) ?></th><th><?= ev_e(ev_t('LOX.T_BEDEUTUNG')) ?></th></tr>
<tr><td><span class="sm-mono"><?= ev_e($ev_cfg['url']) ?>/api/loadpoints/1/mode/pv</span></td><td><?= ev_t('DIREKT.Z_MODUS') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e($ev_cfg['url']) ?>/api/loadpoints/1/limitsoc/&lt;v.0&gt;</span></td><td><?= ev_t('DIREKT.Z_LIMITSOC') ?></td></tr>
<tr><td><span class="sm-mono"><?= ev_e($ev_cfg['url']) ?>/api/batterymode/hold</span></td><td><?= ev_t('DIREKT.Z_BATTERIE') ?></td></tr>
</table>
<?= ev_t('DIREKT.METHODE') ?>
<?php } ?>
</div>
<div class="sm-step"><b><?= ev_e(ev_t('DIREKT.H_ABWAEGUNG')) ?></b><br>
<?= ev_t('DIREKT.ABWAEGUNG') ?>
</div>

<?php /* Gruppe 4 / MQTT (0.9.45): der Weg ueber HTTP (bis 0.9.44 der Weg dieses Plugins) fuer bestehende
         Anlagen, zugeklappt; Inhalt wie bis 0.9.44 (Vorlagen, Schritte 1 bis 3, Gegenprobe im Browser). */ ?>
<details class="sm-step"><summary><b><?= ev_e(ev_t('LOX.H_HTTP')) ?></b></summary>
<p class="sm-hilfe"><?= ev_t('LOX.HTTP_ERKLAERUNG') ?></p>
<h2><?= ev_e(ev_t('LOX.H_VORLAGE')) ?></h2>
<div class="sm-hinweis"><?= ev_t('LOX.VORLAGE_TEXT') ?></div>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-technik"></i> <?= ev_t('LEGENDE.TECHNIK') ?></span>
</div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
  <input data-role="none" type="hidden" name="vorlage" value="ein">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= ev_e(ev_t('LOX.K_VORLAGE_EIN')) ?></button>
</form>
<?php if (!empty($ev_cfg['steuerung_ein'])) { ?>
<form action="index.php" method="post">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-loxone">
  <input data-role="none" type="hidden" name="vorlage" value="aus">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= ev_e(ev_t('LOX.K_VORLAGE_AUS')) ?></button>
</form>
<?php } ?>
</div>
<?php if (empty($ev_cfg['steuerung_ein'])) { ?>
<div class="sm-hilfe"><?= ev_t('LOX.VORLAGE_AUS_GESPERRT') ?></div>
<?php } ?>

<div class="sm-step"><b><?= ev_e(ev_t('LOX.S1_T')) ?></b><br>
<?= ev_t('LOX.S1') ?>
<div class="sm-pre"><?= ev_e(ev_endpunkt('status')) ?></div>
<?= ev_t('LOX.S1_ABFRAGE') ?>
</div>

<div class="sm-step"><b><?= ev_e(ev_t('LOX.S2_T')) ?></b><br>
<?= ev_t('LOX.S2') ?>
</div>

<?php if (!empty($ev_cfg['steuerung_ein'])) { ?>
<div class="sm-step"><b><?= ev_e(ev_t('LOX.S3_T')) ?></b><br>
<?= ev_t('LOX.S3') ?>
<?php /* Die Adresse gehoert hierher, nicht in Schritt 1. Bis 0.9.26 sagte
         der Satz "ein virtueller Ausgang mit DIESER Adresse", und es folgte
         unmittelbar die Tabelle mit den blossen &aktion=-Anhaengseln - das
         Bezugsobjekt fehlte, und der Anwender musste sich Basis und Token
         aus Schritt 1 zusammenklauben. */ ?>
<div class="sm-pre"><?= ev_e(ev_endpunkt('', true)) ?></div>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('LOX.T_BEFEHL')) ?></th><th><?= ev_e(ev_t('LOX.T_BEDEUTUNG')) ?></th><th><?= ev_e(ev_t('LOX.T_HERKUNFT')) ?></th></tr>
<?php
/* Erzeugt aus ev_befehle() - derselben Quelle, aus der der Endpunkt seine
   Pruefung und die Vorlage ihre Ausgaenge nimmt. Bis 0.9.10 stand die Liste
   hier ein drittes Mal von Hand. */
foreach (ev_befehle() as $ev_a => $ev_b) {
    // Energie-1 C1: wie die Vorlage mit von=loxone (Schreiber-Wache).
    $ev_adr = '&amp;aktion=' . $ev_a . ($ev_b['ebene'] === 'lp' ? '&amp;lp=1' : '') . '&amp;von=loxone';
    if ($ev_b['pruef'] === 'ohne')          { $ev_adr .= ''; }
    elseif ($ev_b['pruef'] === 'schalter')  { $ev_adr .= '&amp;wert=1|0'; }
    elseif ($ev_b['pruef'] === 'plan')      { $ev_adr .= '&amp;wert=&lt;ziel&gt;&amp;stunden=&lt;vorlauf&gt;'; }
    elseif ($ev_b['pruef'] === 'planziel' || $ev_b['pruef'] === 'planstunden') { $ev_adr .= '&amp;wert=&lt;v&gt;'; }
    // Seit 0.9.43: Fahrzeugwahl je Fahrzeug mit festem Namen, Analogwerte aus ev_vorlage_platzhalter().
    elseif ($ev_b['pruef'] === 'name')      { $ev_adr .= '&amp;wert=&lt;' . ev_e(ev_t('LOX.FAHRZEUG_PLATZ')) . '&gt;'; }
    else                                    { $ev_adr .= '&amp;wert=' . ev_e(ev_vorlage_platzhalter($ev_b)); }
    $ev_bed = ev_t($ev_b['text']);
    if ($ev_b['pruef'] === 'name') { $ev_bed .= ' ' . sprintf(ev_t('LOX.FAHRZEUG_JE'), ev_e(ev_befehl_titel($ev_a, 1, 1))); }
    // Ein Befehl, der nicht in die Vorlage geht, sagt warum (C11).
    if (isset($ev_b['vorlage']) && empty($ev_b['vorlage'])) { $ev_bed .= ' ' . ev_t('LOX.NICHT_IN_VORLAGE'); }
    if ($ev_a === 'modus')        { $ev_bed .= ' (0=off, 1=now, 2=minpv, 3=pv)'; }
    if ($ev_a === 'batteriemodus'){ $ev_bed .= ' (0=normal, 1=hold, 2=charge)'; }
?>
<tr>
  <td><span class="sm-mono"><?= $ev_adr ?></span><?= $ev_b['methode'] === 'DELETE' ? ' <b>(DELETE)</b>' : '' ?></td>
  <td><?= $ev_bed ?></td>
  <?php /* Eine Zuordnung, kein zweiwertiger Ausdruck: kaeme eine dritte
           Herkunft dazu, behauptete "sonst gemessen" etwas Falsches - genau
           das ist bei den Auto-Plugins am 20.08.2026 passiert. Was die
           Zuordnung nicht kennt, wird beim Namen genannt. */
     $ev_q = array('doku'    => '<b>' . ev_e(ev_t('LOX.Q_DOKU')) . '</b>',
                   'bestand' => ev_e(ev_t('LOX.Q_GEMESSEN')));
     ?>
  <td><?= isset($ev_q[$ev_b['quelle']]) ? $ev_q[$ev_b['quelle']]
          : ev_e((string) $ev_b['quelle']) ?></td>
</tr>
<?php } ?>
</table>
<div class="sm-warnung"><?= ev_t('LOX.BEFEHLE_DOKU_WARNUNG') ?></div>
<div class="sm-hilfe"><?= ev_t('LOX.VON_HINWEIS') ?></div>
</div>
<?php } ?>

<div class="sm-step"><b><span class="sm-mono">ALTER_S</span></b><br>
<?= ev_t('LOX.A_ALTER') ?>
</div>

<div class="sm-step"><b><?= ev_e(ev_t('LOX.S_GEGENPROBE_T')) ?></b><br>
<?= ev_t('LOX.S_GEGENPROBE') ?>
<div class="sm-pre"><?= ev_e(ev_endpunkt('status')) ?></div>
<?= ev_t('LOX.S_GEGENPROBE_2') ?>
</div>
</details>
</div>

<!-- ================= Reiter: Test ================= -->
<?php /* Die Selbstpruefung laeuft NUR, wenn der Reiter Test serverseitig der
         offene ist (O4, seit 0.9.34; Regeln/04 "Selbstpruefungen, die das
         Netz befragen ... laufen nur, wenn der Reiter Test serverseitig der
         offene ist"). Bis 0.9.33 lief sie bei jedem Seitenaufruf, mit zwei
         Anfragen an EVCC, einem Aufruf des eigenen Endpunkts und zwei
         sudo-Aufrufen (Pruefbericht oberflaeche, Befund 7). Sonst steht hier
         ein Verweis; das Skript unten laesst den Reiter dann neu laden. */ ?>
<div class="sm-seite<?= $ev_tab === 'tab-test' ? ' sm-active' : '' ?>" id="tab-test"<?= $ev_tab === 'tab-test' ? '' : ' data-laden="1"' ?>>
<h2><?= ev_e(ev_t('TEST.H_SELBSTTEST')) ?></h2>
<?php if ($ev_tab !== 'tab-test') { ?>
<div class="sm-hinweis"><?= sprintf(ev_t('TEST.NUR_IM_REITER'), 'index.php?form=test') ?></div>
<?php } else { ?>
<p class="sm-hilfe"><?= ev_t('TEST.SELBSTTEST_TEXT') ?></p>
<?php
/* Drei Zaehler, nicht zwei.
 *
 * Bis 0.9.26 stand hier "count - schlecht" als Zahl der bestandenen
 * Pruefungen; "nicht feststellbar" zaehlte damit als bestanden. Gemessen am
 * 04.09.2026: 24 Zeilen, davon 12 Haken, 8 Hinweise und 4 Kreuze - ausgegeben
 * wurde "20 von 24 bestanden". Faellt das letzte Kreuz weg, stuende dort
 * "24 von 24", obwohl ein Drittel nichts gemessen hat. Das ist wortwoertlich
 * der Vorfall vom 17.08.2026 ("22 von 22"), aus dem die Hausregel entstanden
 * ist: eine Zusammenfassung darf nicht besser aussehen als ihr schlechtester
 * Punkt. */
$ev_pr = ev_pruefungen();
$ev_gut = 0;
$ev_hinweis = 0;
$ev_schlecht = 0;
foreach ($ev_pr as $ev_z) {
    if ($ev_z[0] === 1)      { $ev_gut++; }
    elseif ($ev_z[0] === 0)  { $ev_schlecht++; }
    else                     { $ev_hinweis++; }
}
?>
<div class="<?= $ev_schlecht ? 'sm-warnung' : 'sm-hinweis' ?>">
<?= sprintf(ev_t($ev_schlecht ? 'TEST.SELBSTTEST_FEHL' : 'TEST.SELBSTTEST_OK'),
            $ev_gut, $ev_hinweis, $ev_schlecht, count($ev_pr)) ?>
</div>
<table class="sm-tbl">
<tr><th style="width:34px;">&nbsp;</th><th><?= ev_e(ev_t('TEST.T_FRAGE')) ?></th><th><?= ev_e(ev_t('TEST.T_ANTWORT')) ?></th></tr>
<?php foreach ($ev_pr as $ev_z) { ?>
<tr><td style="text-align:center;"><?= $ev_z[0] === 1 ? '<span class="sm-an">&#10003;</span>' : ($ev_z[0] === 0 ? '<span class="sm-aus">&#10007;</span>' : '<span style="color:#888;">i</span>') ?></td>
    <td><?= $ev_z[1] ?></td><td><?= $ev_z[2] ?></td></tr>
<?php } ?>
</table>
<?php
/* Schreiber der letzten 24 Stunden (Energie-1 C1). Frisch aus dem Merker gelesen
   (LOCK_SH), die Einstellungen aus der Datei - nicht aus der X-2-Rueckfuellung. */
$ev_wtw = ev_wache_einstellungen(ev_config());
list($ev_wtz, $ev_wtl) = ev_wache_lesen(); ?>
<h3><?= ev_e(ev_t('TEST.H_WACHE_TABELLE')) ?></h3>
<?php if ($ev_wtz === 'merker') { ?>
<div class="sm-fehler"><?= sprintf(ev_t('TEST.A_WACHE_MERKER'), ev_e(ev_wache_datei())) ?></div>
<?php } elseif (!$ev_wtl) { ?>
<div class="sm-hilfe"><?= ev_t('TEST.A_WACHE_TABELLE_LEER') ?></div>
<?php } else { ?>
<table class="sm-tbl">
<tr><th><?= ev_e(ev_t('TEST.T_W_KENNUNG')) ?></th><th><?= ev_e(ev_t('TEST.T_W_ABSENDER')) ?></th><th><?= ev_e(ev_t('TEST.T_W_BEFEHL')) ?></th><th><?= ev_e(ev_t('TEST.T_W_ZUERST')) ?></th><th><?= ev_e(ev_t('TEST.T_W_ZULETZT')) ?></th><th><?= ev_e(ev_t('TEST.T_W_ANZAHL')) ?></th><th><?= ev_e(ev_t('TEST.T_W_ABGEWIESEN')) ?></th><th><?= ev_e(ev_t('TEST.T_W_FENSTER')) ?></th></tr>
<?php foreach ($ev_wtl as $ev_wx) { ?>
<tr><td><?= $ev_wx['von'] !== '' ? '<span class="sm-mono">' . ev_e($ev_wx['von']) . '</span>' : ev_e(ev_t('TEST.W_OHNE_KENNUNG')) ?></td>
    <td><span class="sm-mono"><?= ev_e($ev_wx['ip'] !== '' ? $ev_wx['ip'] : '?') ?></span></td>
    <td><span class="sm-mono"><?= ev_e($ev_wx['art']) ?></span></td>
    <td><?= ev_e(date('d.m. H:i:s', $ev_wx['erst'])) ?></td>
    <td><?= ev_e(date('d.m. H:i:s', $ev_wx['zuletzt'])) ?></td>
    <td><?= (int) $ev_wx['n'] ?></td>
    <td><?= (int) $ev_wx['abgewiesen'] ?></td>
    <td><?= ev_e(ev_t(abs(time() - $ev_wx['zuletzt']) < 60 * $ev_wtw['wache_fenster_min'] ? 'TEST.W_JA' : 'TEST.W_NEIN')) ?></td></tr>
<?php } ?>
</table>
<?php } ?>
<?php } ?>

<?php /* Gruppe 4 / MQTT (0.9.45): die Einrichtungspruefung der Befehlsbruecke (befehlsbruecke.php --pruefen). */
if ($ev_tab === 'tab-test') {
    $ev_bpz = ev_bruecke_pruefzeilen();
    if ($ev_bpz) { ?>
<h3><?= ev_e(ev_t('BEFEHL.H_PRUEFEN')) ?></h3>
<div class="sm-pre"><?= nl2br(ev_e(implode("\n", $ev_bpz))) ?></div>
<?php }
} ?>
<h3><?= ev_e(ev_t('TEST.H_KNOEPFE')) ?></h3>
<div class="sm-legende">
<span><i class="sm-punkt sm-b-lesen"></i> <?= ev_t('LEGENDE.LESEN') ?></span>
<span><i class="sm-punkt sm-b-technik"></i> <?= ev_t('LEGENDE.TECHNIK') ?></span>
</div>

<div class="sm-knopfreihe">
<a class="sm-btn sm-b-lesen" href="/plugins/<?= ev_e($ev_plugin) ?>/index.php?token=<?= ev_e($ev_cfg['aktionstoken']) ?>&amp;aktion=status" target="_blank"><?= ev_e(ev_t('TEST.K_ZEILE')) ?></a>
<a class="sm-btn sm-b-lesen" href="/plugins/<?= ev_e($ev_plugin) ?>/index.php?token=<?= ev_e($ev_cfg['aktionstoken']) ?>&amp;aktion=json" target="_blank"><?= ev_e(ev_t('TEST.K_JSON')) ?></a>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="abruf">
  <button data-role="none" class="sm-btn sm-b-lesen" type="submit"><?= ev_e(ev_t('TEST.K_ABRUF')) ?></button></form>
</div>

<div class="sm-knopfreihe">
<a class="sm-btn sm-b-technik" href="/plugins/<?= ev_e($ev_plugin) ?>/index.php?token=<?= ev_e($ev_cfg['aktionstoken']) ?>&amp;aktion=roh" target="_blank"><?= ev_e(ev_t('TEST.K_ROH')) ?></a>
<a class="sm-btn sm-b-technik" href="/plugins/<?= ev_e($ev_plugin) ?>/index.php?token=<?= ev_e($ev_cfg['aktionstoken']) ?>&amp;aktion=befehle" target="_blank"><?= ev_e(ev_t('TEST.K_BEFEHLE')) ?></a>
<a class="sm-btn sm-b-technik" href="<?= ev_e(ev_evcc_link()) ?>" target="_blank"><?= ev_e(ev_t('TEST.K_EVCC_OBERFLAECHE')) ?></a>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="endpunkt">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= ev_e(ev_t('TEST.K_ENDPUNKT')) ?></button></form>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="zusatz">
  <button data-role="none" class="sm-btn sm-b-technik" type="submit"><?= ev_e(ev_t('TEST.K_ZUSATZ')) ?></button></form>
</div>

<?php /* Die schaltenden Knoepfe unter eigener Ueberschrift, mit einem Satz,
         dass sie sofort wirken (O10, seit 0.9.34; Regeln/04). "EVCC starten"
         stand bis 0.9.33 gruen unter den lesenden. Am Token-Knopf steht die
         Warnung, BEVOR er gedrueckt wird. */ ?>
<h3><?= ev_e(ev_t('TEST.H_SCHALTEN')) ?></h3>
<div class="sm-warnung"><?= ev_t('TEST.SCHALTEN_TEXT') ?></div>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= ev_t('LEGENDE.AKTION') ?></span></div>
<div class="sm-knopfreihe">
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="start">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('TEST.K_START')) ?></button></form>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="restart">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('TEST.K_RESTART')) ?></button></form>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="stop">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('TEST.K_STOP')) ?></button></form>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="ansage">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('DURCHSAGE.K_TEST')) ?></button></form>
<?php /* Welle Mehrfach-Ziele (0.9.48): eigenes Formular - das versteckte testaktion=ansage oben reiste sonst mit. */ ?>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
<?php /* Welle Mehrfach-Ziele (Sprachmodul 1.2.1): je weiteres Ziel ein Knopf "Testansage an Ziel n (Geraet (Plugin))";
   ohne weitere Ziele nichts. */
if (ev_mit_zielen()) { echo ansage_testknoepfe_html(ev_tts(ev_config()), ev_ansage_k(), array('klasse' => 'sm-btn sm-b-aktion')); } ?>
</form>
<?= ev_ansage_lage_html() ?>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="mqtt">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('TEST.K_MQTT')) ?></button></form>
<form action="index.php" method="post"><input data-role="none" type="hidden" name="activetab" value="tab-test">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="testaktion" value="token">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('TEST.K_TOKEN')) ?></button></form>
</div>
<div class="sm-hilfe"><?= ev_t('TEST.K_TOKEN_WARNUNG') ?></div>
<div class="sm-knopfreihe">
<?php if (!empty($ev_cfg['update_ein'])) { ?>
<form action="index.php" method="post"
      onsubmit="return confirm(<?= ev_e(json_encode(strip_tags(html_entity_decode(ev_t('TEST.K_UPDATE_FRAGE'), ENT_QUOTES, 'UTF-8')))) ?>)">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-test">
  <input data-role="none" type="hidden" name="testaktion" value="update">
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('TEST.K_UPDATE')) ?></button></form>
<?php } ?>
</div>
</div>

<!-- ================= Reiter: Logdateien ================= -->
<div class="sm-seite<?= $ev_tab === 'tab-log' ? ' sm-active' : '' ?>" id="tab-log">
<h2><?= ev_e(ev_t('LOG.H_TITEL')) ?></h2>
<?php
/* Die Liste des Rahmens zusaetzlich zur eigenen Datei: LoxBerry fuehrt die
   gedrehten Protokolle und die Loglevel-Einstellung dort. 19 Linien im
   Bestand tun das; bis 0.9.10 tat EVCC es nicht. Faellt die Funktion aus
   (Aufruf ausserhalb des Rahmens), bleibt die eigene Anzeige darunter. */
if (class_exists('LBWeb', false) && method_exists('LBWeb', 'loglist_html')) {
    $ev_liste = @LBWeb::loglist_html(array('PLUGINNAME' => $ev_plugin, 'ALLPLUGINS' => 0));
    if (is_string($ev_liste) && trim($ev_liste) !== '') { echo $ev_liste; }
}
?>
<h3><?= ev_e(ev_t('LOG.H_EIGEN')) ?></h3>
<?php
$ev_lf = $ev_p['log'];
$ev_zeilen = is_file($ev_lf) ? array_slice(file($ev_lf, FILE_IGNORE_NEW_LINES) ?: array(), -200) : array();
?>
<?php if (!$ev_zeilen) { ?>
<div class="sm-hinweis"><?= ev_t('LOG.LEER') ?></div>
<?php } else { ?>
<div class="sm-pre" style="max-height:480px;"><?= ev_e(implode("\n", $ev_zeilen)) ?></div>
<?php } ?>
<div class="sm-legende"><span><i class="sm-punkt sm-b-aktion"></i> <?= ev_t('LEGENDE.AKTION') ?></span></div>
<div class="sm-knopfreihe">
<form action="index.php" method="post">
  <?php echo ev_fmt(); ?>
  <input data-role="none" type="hidden" name="activetab" value="tab-log">
  <input data-role="none" type="hidden" name="clearlog" value="1">
  <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400;margin-right:10px;">
    <input data-role="none" type="checkbox" name="clearlog_ok" value="1">
    <?= ev_e(ev_t('LOG.L_LEEREN_OK')) ?>
  </label>
  <button data-role="none" class="sm-btn sm-b-aktion" type="submit"><?= ev_e(ev_t('LOG.K_LEEREN')) ?></button>
</form>
</div>
<div class="sm-hilfe"><?= sprintf(ev_t('LOG.EVCC_HINWEIS'), '<span class="sm-mono">journalctl -u evcc -n 100</span>') ?></div>
</div>

</div><!-- /sm-wrap -->

<script>
(function () {
	var reiter = document.querySelectorAll('.sm-tab');
	function zeige(id) {
		reiter.forEach(function (r) { r.classList.toggle('sm-active', r.dataset.ziel === id); });
		document.querySelectorAll('.sm-seite').forEach(function (s) { s.classList.toggle('sm-active', s.id === id); });
		document.querySelectorAll('input[name="activetab"]').forEach(function (f) { f.value = id; });
		if (history.replaceState) { history.replaceState(null, '', 'index.php?form=' + id.replace('tab-', '')); }
	}
	reiter.forEach(function (r) {
		r.addEventListener('click', function (e) {
			// Der Reiter Test pruebt nur, wenn der Server ihn ausliefert (O4):
			// ist er noch nicht geladen, folgt der Klick dem Link.
			var s = document.getElementById(r.dataset.ziel);
			if (s && s.dataset.laden === '1') { return; }
			e.preventDefault(); zeige(r.dataset.ziel);
		});
	});
	zeige(<?= json_encode($ev_tab) ?>);
})();
</script>
<script src="beschriftung.js?v=<?= (int) @filemtime(__DIR__ . '/beschriftung.js') ?>" defer></script>
<?php
if (class_exists('LBWeb', false)) { LBWeb::lbfooter(); }
