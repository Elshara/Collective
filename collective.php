<?php
/**
 * The network in a terminal. Everything that can be done on its pages can be said here as well:
 *
 *     php collective.php help
 *     php collective.php post "The roses are out" --tags=roses
 *     php collective.php photos --sort=popular
 *
 * Without anything behind it, it asks what is to be done, one command after the other.
 */
define('NF_APP_BASE', dirname(__FILE__));
require NF_APP_BASE . '/runtime/bootstrap.php';
exit(Collective_Front::terminal(array_slice($argv ?? array(), 1)));
