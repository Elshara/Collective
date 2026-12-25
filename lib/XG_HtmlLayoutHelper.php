<?php

/**
 * Loads the scripts that every page needs.
 *
 * Most pages use core.min.js: a small library that offers the functions of Dojo that the program needs on top of
 * jQuery. The few pages with drag and drop load Dojo itself (option "forceDojo" of xg_header()).
 */
class XG_HtmlLayoutHelper {

    /** Whether the page loads Dojo itself. */
    protected static $includeDojo = false;

    /** Whether to load the jQuery UI plugin. */
    private static $loadJQueryUi = false;

    /** Whether the page has scripts at all. */
    private static $hasScripts = false;

    /** Addresses of the scripts that only this page needs. */
    private static $scripts = array();

    /**
     * Returns the script that has to be there before the contents of the page, because scripts within the page
     * refer to it.
     *
     * @param $options array  forceDojo: whether to load Dojo itself; loadJQueryUi: whether to load the jQuery UI plugin;
     *         noHead: whether the page works without the scripts of the program
     * @return string  HTML
     */
    public static function headScript($options) {
        self::$hasScripts = ! $options['noHead'];
        self::$includeDojo = (bool) $options['forceDojo'];
        self::$loadJQueryUi = (bool) $options['loadJQueryUi'];
        $script = "window.xg = {addOnRequire: function(f) { xg.addOnRequire.functions.push(f); }};\nxg.addOnRequire.functions = [];\n";
        if (self::$hasScripts) {
            $script .= 'djConfig = ' . self::json(array('isDebug' => false, 'preventBackButtonFix' => false, 'baseScriptUri' => '/xn_resources/widgets/lib/js/dojo/')) . ";\n";
            $script .= 'ning = ' . self::json(array('CurrentApp' => self::describeNetwork(), 'CurrentProfile' => self::describeUser())) . ";\n";
        }
        return "<script>\n$script</script>\n";
    }

    /** What the scripts know about the network. The texts are HTML. */
    private static function describeNetwork() {
        $app = XN_Application::load();
        return array(
            'id' => $app->relativeUrl,
            'name' => xnhtmlentities($app->name),
            'url' => xg_origin(),
            'iconUrl' => $app->iconUrl(64, 64),
            'online' => $app->publishedState === 'Y');
    }

    /** What the scripts know about the person who looks at the page, or null. The texts are HTML. */
    private static function describeUser() {
        $profile = XN_Profile::current();
        return ! $profile->isLoggedIn() ? null : array(
            'id' => xnhtmlentities($profile->screenName),
            'fullName' => xnhtmlentities(xg_username($profile)),
            'photoUrl' => XG_UserHelper::getThumbnailUrl($profile),
            'profileUrl' => xg_absolute_url(User::quickProfileUrl($profile->screenName)));
    }

    /**
     * Adds a script to this page. It runs when the page is complete, and does not depend on the libraries.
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
     * Returns the libraries and the scripts of this page, for the end of the page.
     *
     * @return string  HTML
     */
    public static function footerScripts() {
        if (! self::$hasScripts) { return implode('', self::$scripts); }
        $directory = '/xn_resources/widgets/lib/js';
        $html = implode('', self::$scripts);
        if (self::$includeDojo) {
            $html .= self::script("$directory/jquery/jquery.min.js") . self::script("$directory/jquery/jquery.json.min.js") . "<script>window.x$ = jQuery.noConflict();</script>\n" . self::script("$directory/dojo/dojo.js");
        } else {
            $html .= self::script('/xn_resources/widgets/lib/core.min.js');
        }
        if (self::$loadJQueryUi) { $html .= self::script("$directory/jquery/jquery-ui.min.js"); }
        return $html;
    }

    private static function script($path) {
        return '<script src="' . xnhtmlentities(xg_cdn($path)) . "\"></script>\n";
    }

    /** Returns whether the page has scripts. */
    public static function hasScripts() {
        return self::$hasScripts;
    }

    /**
     *  Returns TRUE if page loads the full-size dojo.js and FALSE otherwise
     *
     *  @return     bool
     */
    public static function hasDojo() {
        return self::$includeDojo;
    }

    /** Returns a value for use within a <script> element. */
    public static function json($value) {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
