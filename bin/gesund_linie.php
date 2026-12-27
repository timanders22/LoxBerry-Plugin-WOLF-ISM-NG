<?php
/* Angaben fuer den Healthcheck (bin/healthcheck, gesund.php). */
return array(
    'name' => 'WOLF ISM NG',
    'bibliothek' => 'htmlauth/wi_lib.php',
    'lage' => 'wi_gesund_lage',
    'takt' => array('cron.01min', 'cron.05min'),
    'konfig' => array('wolf_ism8i.conf' => '.backup.wolf_ism8i.conf', 'wolf_ansage.json' => '.backup.wolf_ansage.json'),
);
