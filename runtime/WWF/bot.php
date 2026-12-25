<?php
/**
 * Loads the framework that the application is written for: widgets, controllers, templates and models.
 * The classes are in lib/ and are loaded when they are first used.
 */
require_once __DIR__ . '/../bootstrap.php';

/** Argument of NF_JSON: decode objects as arrays. */
if (! defined('SERVICES_JSON_LOOSE_TYPE')) { define('SERVICES_JSON_LOOSE_TYPE', 16); }
if (! defined('NF_ERROR_LOG')) { define('NF_ERROR_LOG', Collective_Errors::logPath()); }
