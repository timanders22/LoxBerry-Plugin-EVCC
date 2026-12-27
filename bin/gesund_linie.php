<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'EVCC - PV-Überschussladen',
    'bibliothek' => 'htmlauth/ev_lib.php',
    'lage' => 'ev_gesund_lage',
    'takt' => array('cron.01min'),
    'konfig' => array('evcc.json' => '.backup.evcc.json'),
    'vorher' => function () { $GLOBALS['ev_nur_lesen'] = true; },
);
