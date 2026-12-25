<?php
class XNC_Ajax {
    /** Discards what has been written so far, so that the answer consists of data only. */
    public static function startAjaxPage() {
        while (ob_get_level() > 1) { ob_end_clean(); }
        if (ob_get_level()) { ob_clean(); }
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
    }
}
