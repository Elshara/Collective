<?php
/** Decides whether technical details may be shown on pages: only if "debug" is on in the configuration, or to tests. */
class XN_Debug {

    private static $isAllowed = null;

    /** Returns whether debugging is on; with an argument, turns it on or off. */
    public static function allowDebug($isAllowed = null) {
        if ($isAllowed !== null) { self::$isAllowed = (bool) $isAllowed; }
        return self::$isAllowed ?? (bool) Collective_Config::get('debug', false);
    }

    public static function suppressAutomaticDebugPrinting($isSuppressed = true) { }

    public static function printDebug() {
        if (self::allowDebug()) { echo '<!-- ', Collective_Db::$count, ' database queries, ', round(1000 * (microtime(true) - XN_PHP_START_TIME)), ' ms, ', round(memory_get_peak_usage() / 1048576, 1), ' MB -->'; }
    }
}
