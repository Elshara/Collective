<?php
/** Functions and constants used throughout the framework. */
class NF {

    /** Name of a constant which, if defined, makes pages show how long their parts took. */
    const NF_DISPLAY_TIMING = 'NF_DISPLAY_TIMING';
    /** Pass to NF_Controller::invalidateCache() to remove the cached output of all actions. */
    const INVALIDATE_ALL = 'nf-all-cached-output';
    /** Pass to NF_Controller::invalidateCache() when anything that members have posted has changed. */
    const CONTENT_CHANGED = 'nf-output-of-content';

    public static function logException($e) {
        if ($e instanceof NF_Exception_Cache_Hit) { return; }
        Collective_Errors::log($e);
    }

    /** Shows how long something took, if NF_DISPLAY_TIMING is defined. Returns the current time, to pass to the next call. */
    public static function outputTime($message, $since = null) {
        $now = microtime(true);
        if (defined(self::NF_DISPLAY_TIMING)) { echo '<!-- ', xnhtmlentities($message), $since ? sprintf(' (%.1f ms)', 1000 * ($now - $since)) : '', ' -->'; }
        return $now;
    }
}
