<?php
/** A problem reported by the platform. */
class XN_Exception extends Exception {

    /** Wraps an exception in another message, keeping the original as its cause. */
    public static function reformat($message, $exception = null) {
        $detail = $exception instanceof Throwable ? $exception->getMessage() : (string) $exception;
        return new XN_Exception(rtrim($message) . ($detail === '' ? '' : ': ' . $detail), 0, $exception instanceof Throwable ? $exception : null);
    }
}
