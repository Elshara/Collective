<?php

/**
 * Contains helper methods for dealing with JSON, which are especially useful to AJAX actions.
 */
class Photo_JsonHelper {
    public static function outputAndExit($array) {
        $json = new NF_JSON();
        self::outputAndExitProper($json->encode($array));
    }

    public static function outputAndExitProper($json) {
        header('Content-Type: text/javascript; charset=utf-8');
        // Wrap in parentheses to tell eval that { signifies a hash rather than a block
        Collective_Output::answer('(' . $json . ')');
    }

    public static function handleExceptionInAjaxCall($e) {
        // Details are for the log, not for everybody
        error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        self::outputAndExit(array('friendlyErrorMessage' => xg_text('HMM_SOMETHING_WENT_AWRY'),
                                  'errorMessage'         => xg_text('HMM_SOMETHING_WENT_AWRY')));
    }
}
