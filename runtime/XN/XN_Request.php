<?php
/** Information about the request being answered. */
class XN_Request {

    /** Returns the contents of an uploaded file, given the value of its form field, or null. */
    public static function uploadedFileContents($value) {
        $upload = Collective_Files::upload($value);
        return $upload ? (string) file_get_contents($upload['tmp_name']) : null;
    }

    public static function signInUrl($target = null) {
        return XG_AuthorizationHelper::signInUrl($target);
    }
}
