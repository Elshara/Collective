<?php

/**
 * Scripts and data that a page needs in addition to page.js and players.js, which every page has.
 */
class XG_HtmlLayoutHelper {

    /** Elements for the end of the page. */
    private static $scripts = array();

    /**
     * Adds a script to this page. It runs when the page is complete.
     *
     * @param $path string  e.g., /xn_resources/widgets/shared/js/uploads.js
     */
    public static function addScript($path) {
        self::$scripts[$path] = '<script src="' . xnhtmlentities(xg_cdn($path)) . "\" defer></script>\n";
    }

    /**
     * Adds data for a script to this page. The script finds it as JSON in the element with the given ID.
     */
    public static function addData($id, $data) {
        self::$scripts["#$id"] = '<script type="application/json" id="' . xnhtmlentities($id) . '">' . self::json($data) . "</script>\n";
    }

    /**
     * Returns the scripts and data of this page, for the end of the page.
     *
     * @return string  HTML
     */
    public static function footerScripts() {
        return implode('', self::$scripts);
    }

    /** Returns a value for use within a <script> element. */
    public static function json($value) {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
