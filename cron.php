<?php
/**
 * Sends waiting e-mail and does other work that was postponed.
 *
 * Pages request this file by themselves when there is something to do. For a busy network, also let the
 * scheduler of the hosting account ("Cron Jobs") run it every five minutes. The page "Manage" shows the
 * command to use.
 */
define('NF_APP_BASE', dirname(__FILE__));
require NF_APP_BASE . '/runtime/bootstrap.php';
Collective_Front::cron();
