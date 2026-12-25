<?php
XG_App::includeFileOnce('/lib/XG_HttpHelper.php');
XG_App::includeFileOnce('/lib/XG_FileHelper.php');

/**
 * The appearance of the network and of the pages of its members: colors, fonts and pictures.
 *
 * network.css contains the whole layout and takes everything that differs between networks from CSS variables.
 * The style sheet made here sets these variables. It also keeps the settings: each value follows a comment with
 * its name, e.g., "--xg-link:#1d6b52;" preceded by "%siteLinkColor%" in a comment.
 */
class Index_AppearanceHelper {

    /** The settings: kind, variable of network.css, standard value. Colors are written without #, pictures as addresses. */
    const SETTINGS = array(
        'textFont' => array('font', '--xg-font', 'System'),
        'headingFont' => array('font', '--xg-heading-font', 'System'),
        'fontSize' => array('size', '--xg-size', 'normal'),
        'moduleBodyTextColor' => array('color', '--xg-text', '1f2a30'),
        'siteLinkColor' => array('color', '--xg-link', '1d6b52'),
        'buttonTextColor' => array('color', '--xg-button-text', 'ffffff'),
        'siteBgColor' => array('color', '--xg-margin', 'eef1ee'),
        'siteBgImage' => array('image', '--xg-margin-image', ''),
        'siteBgImage_repeat' => array('fit', '--xg-margin-fit', 'cover'),
        'headBgColor' => array('color', '--xg-head', 'ffffff'),
        'headBgImage' => array('image', '--xg-head-image', ''),
        'headBgImage_repeat' => array('fit', '--xg-head-fit', 'cover'),
        'pageHeaderTextColor' => array('color', '--xg-head-text', '17352a'),
        'pageBgColor' => array('color', '--xg-page', 'ffffff'),
        'pageBgImage' => array('image', '--xg-page-image', ''),
        'pageBgImage_repeat' => array('fit', '--xg-page-fit', 'repeat'),
        'moduleHeadBgColor' => array('color', '--xg-module-head', 'ffffff'),
        'moduleHeadTextColor' => array('color', '--xg-module-head-text', '17352a'),
        'ningbarColor' => array('color', '--xg-bar', '17352a'),
        'ningbarTextColor' => array('color', '--xg-bar-text', 'ffffff'),
        'darkMode' => array('flag', '--xg-dark', 'Y'));

    /** Fonts that computers and phones already have, so that no other server is asked for them */
    const FONTS = array(
        'System' => 'system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        'Humanist' => 'Seravek, "Gill Sans Nova", Ubuntu, Calibri, "DejaVu Sans", "Trebuchet MS", sans-serif',
        'Geometric' => 'Avenir, Montserrat, Corbel, "URW Gothic", "Century Gothic", Futura, sans-serif',
        'Rounded' => 'ui-rounded, "Hiragino Maru Gothic ProN", Quicksand, Comfortaa, "Arial Rounded MT Bold", Calibri, sans-serif',
        'Verdana' => 'Verdana, "DejaVu Sans", Geneva, sans-serif',
        'Serif' => 'Charter, "Bitstream Charter", "Sitka Text", Cambria, Georgia, serif',
        'Book' => '"Iowan Old Style", "Palatino Linotype", Palatino, "URW Palladio L", "Book Antiqua", serif',
        'Slab' => 'Rockwell, "Rockwell Nova", "Roboto Slab", "DejaVu Serif", "Sitka Small", serif',
        'Poster' => 'Impact, Haettenschweiler, "Franklin Gothic Bold", "Arial Narrow Bold", sans-serif',
        'Typewriter' => '"Nimbus Mono PS", "Courier New", Courier, monospace');

    const SIZES = array('small' => '.875rem', 'normal' => '.9375rem', 'large' => '1.0625rem');

    /** What to do with a picture that has another size than its place */
    const FITS = array('cover' => 'center / cover no-repeat', 'no-repeat' => 'center top / auto no-repeat',
            'repeat' => 'center top / auto repeat', 'repeat-x' => 'center top / auto repeat-x', 'repeat-y' => 'center top / auto repeat-y');

    /** Colors and the background that they have to be readable on */
    const READABLE = array('moduleBodyTextColor' => 'pageBgColor', 'siteLinkColor' => 'pageBgColor', 'pageHeaderTextColor' => 'headBgColor', 'moduleHeadTextColor' => 'moduleHeadBgColor');

    // Themes -----------------------------------------------------------------------------------------

    /**
     * Returns the themes that come with the program.
     *
     * @return array  name => settings
     */
    public static function themes() {
        static $themes;
        if (! $themes) {
            $themes = array();
            foreach (require NF_APP_BASE . '/widgets/index/lib/themes.php' as $name => $settings) {
                $themes[$name] = self::complete($settings + array_map(function ($setting) { return $setting[2]; }, self::SETTINGS));
            }
        }
        return $themes;
    }

    /** Adds what follows from the other settings: the text on buttons and in the bar has to be readable whatever colors have been chosen. */
    private static function complete($values) {
        $values['buttonTextColor'] = ltrim(self::textColorOn($values['siteLinkColor']), '#');
        $values['ningbarTextColor'] = ltrim(self::textColorOn($values['ningbarColor']), '#');
        return $values;
    }

    // Reading ----------------------------------------------------------------------------------------

    /**
     * Returns the settings of the network or of a member's page.
     *
     * @param $user User  the member; null for the network. The network's settings are returned if he or she has not chosen any
     * @return array  the values of SETTINGS. "logoImage": the address of the logo; "customCss"
     */
    public static function settings($user = null) {
        $css = $user ? self::getUserCss($user, 'themeCssUrl') : null;
        $values = self::parse($css ?? self::getThemeCss());
        $values['logoImage'] = (string) W_Cache::getWidget('main')->config['logoImageUrl'];
        $values['customCss'] = (string) self::getCustomCss($user);
        return $values;
    }

    /** Reads the settings from the style sheet made by css(). */
    public static function parse($css) {
        $values = array();
        foreach (self::SETTINGS as $name => $setting) {
            list($kind, , $standard) = $setting;
            $value = preg_match('@/\* %' . $name . '% \*/ *(.*?);? *$@mu', (string) $css, $match) ? $match[1] : null;
            if ($value === null) { $values[$name] = $standard; }
            elseif ($kind === 'font') { $values[$name] = array_search($value, self::FONTS, true) ?: $standard; }
            elseif ($kind === 'size') { $values[$name] = array_search($value, self::SIZES, true) ?: $standard; }
            elseif ($kind === 'fit') { $values[$name] = array_search($value, self::FITS, true) ?: $standard; }
            elseif ($kind === 'image') { $values[$name] = preg_match('/^url\("(.*)"\)$/', $value, $match) ? $match[1] : ''; }
            elseif ($kind === 'flag') { $values[$name] = $value === 'Y' ? 'Y' : 'N'; }
            else { $values[$name] = self::hex($value) ?? $standard; }
        }
        return $values;
    }

    /** Makes the style sheet. */
    public static function css($values) {
        $css = "/* Made by the page \"Appearance\", which reads the settings from here again. Write your own rules in the field \"Advanced\" of that page. */\n:root {\n";
        foreach (self::SETTINGS as $name => $setting) {
            $css .= "    $setting[1]:/* %$name% */ " . self::cssValue($setting[0], $values[$name]) . ";\n";
        }
        $isDark = self::luminance($values['pageBgColor']) < 0.18;
        $css .= '    color-scheme:' . ($isDark ? 'dark' : 'light') . ";\n}\n";
        if (! $isDark && $values['darkMode'] === 'Y') {
            $css .= "@media screen and (prefers-color-scheme:dark) {\n    :root {\n";
            foreach (self::darkColors($values) as $name => $value) {
                $css .= '        ' . self::SETTINGS[$name][1] . ':' . self::cssValue(self::SETTINGS[$name][0], $value) . ";\n";
            }
            $css .= "        color-scheme:dark;\n    }\n}\n";
        }
        return $css;
    }

    private static function cssValue($kind, $value) {
        if ($kind === 'font') { return self::FONTS[$value]; }
        if ($kind === 'size') { return self::SIZES[$value]; }
        if ($kind === 'fit') { return self::FITS[$value]; }
        if ($kind === 'image') { return $value === '' ? 'none' : 'url("' . str_replace(array('"', "'", '(', ')', '\\', "\n"), array('%22', '%27', '%28', '%29', '', ''), $value) . '")'; }
        return $kind === 'color' ? '#' . $value : $value;
    }

    /**
     * Returns the colors for people whose device asks for a dark screen: the same hues on a dark page.
     * A header with a logo or a picture keeps its color, because they have been made for it.
     */
    private static function darkColors($values) {
        $bar = self::mix('111517', $values['ningbarColor'], 0.12);
        $page = self::mix('171b1e', $values['ningbarColor'], 0.10);
        $moduleHead = self::mix($page, 'ffffff', 0.05);
        $dark = array('moduleBodyTextColor' => self::mix('e3e7e8', $values['siteLinkColor'], 0.04), 'pageBgColor' => $page, 'pageBgImage' => '',
                'siteBgColor' => self::mix('0c0f10', $values['ningbarColor'], 0.10), 'siteBgImage' => '',
                'siteLinkColor' => self::readable($values['siteLinkColor'], $moduleHead, 5.5),
                'moduleHeadBgColor' => $moduleHead, 'moduleHeadTextColor' => self::readable($values['moduleHeadTextColor'], $moduleHead, 9));
        if (self::luminance($values['ningbarColor']) > 0.2) { $dark['ningbarColor'] = $bar; }
        if (self::luminance($values['headBgColor']) > 0.2 && $values['headBgImage'] === '' && ! W_Cache::getWidget('main')->config['logoImageUrl']) {
            $dark['headBgColor'] = $page;
            $dark['pageHeaderTextColor'] = self::readable($values['pageHeaderTextColor'], $page, 9);
        }
        return array_diff_key(self::complete($dark + $values), array_diff_key($values, $dark, array('buttonTextColor' => 1, 'ningbarTextColor' => 1)));
    }

    public static function getThemeCss($user = null) {
        return ($user ? self::getUserCss($user, 'themeCssUrl') : Collective_Styles::get('theme')) ?? self::css(self::themes()['Garden']);
    }

    /** Returns the address of the style sheet with the settings; null if the member has not chosen any. */
    public static function getThemeCssUrl($user = null) {
        return $user ? (self::getAttribute($user, 'themeCssUrl') ?: null) : Collective_Styles::url('theme');
    }

    public static function getCustomCss($user = null) {
        return $user ? self::getUserCss($user, 'customCssUrl') : Collective_Styles::get('custom');
    }

    public static function getCustomCssUrl($user = null) {
        return $user ? (self::getAttribute($user, 'customCssUrl') ?: null) : Collective_Styles::url('custom');
    }

    // Colors -----------------------------------------------------------------------------------------

    /**
     * Returns the colors of the bar at the top of the network, which phones also use around the page.
     *
     * @return array  color of the bar and of the text on it, e.g., array('#17352a', '#fff')
     */
    public static function barColors() {
        $color = '#' . self::settings()['ningbarColor'];
        return array($color, self::textColorOn($color));
    }

    /** Returns #222222 or #ffffff, whichever can be read better on the given color. */
    public static function textColorOn($color) {
        return self::contrast('ffffff', $color) >= 3.6 ? '#ffffff' : '#222222';
    }

    /**
     * Returns how well a text can be read on a background: 1 (not at all) to 21 (black on white).
     * Text needs at least 4.5.
     *
     * @param $color string  e.g., #17352a
     * @param $background string  e.g., #fff
     * @return float  the contrast ratio as defined by the Web Content Accessibility Guidelines
     */
    public static function contrast($color, $background) {
        $values = array(self::luminance($color), self::luminance($background));
        return (max($values) + 0.05) / (min($values) + 0.05);
    }

    /** Returns the color, mixed with as much white or black as it needs to be readable on the background. */
    public static function readable($color, $background, $contrast = 4.5) {
        $target = self::luminance($background) < 0.18 ? 'ffffff' : '000000';
        for ($share = 0; $share < 1; $share += 0.04) {
            $mixed = self::mix($color, $target, $share);
            if (self::contrast($mixed, $background) >= $contrast) { return $mixed; }
        }
        return $target;
    }

    /** Returns the color with a share (0 to 1) of another one. */
    private static function mix($color, $other, $share) {
        $parts = array_map(function ($a, $b) use ($share) {
            return sprintf('%02x', (int) round(hexdec($a) + (hexdec($b) - hexdec($a)) * $share));
        }, str_split(self::hex($color), 2), str_split(self::hex($other), 2));
        return implode('', $parts);
    }

    /** Returns how bright a color looks: 0 (black) to 1 (white). */
    private static function luminance($color) {
        list($red, $green, $blue) = array_map(function ($part) {
            $value = hexdec($part) / 255;
            return $value <= 0.04045 ? $value / 12.92 : pow(($value + 0.055) / 1.055, 2.4);
        }, str_split(self::hex($color) ?? '000000', 2));
        return 0.2126 * $red + 0.7152 * $green + 0.0722 * $blue;
    }

    /** Returns a color as six digits, e.g., ffffff for "#FFF", or null if it is not a color. */
    public static function hex($color) {
        $color = strtolower(ltrim(trim((string) $color), '#'));
        if (preg_match('/^[0-9a-f]{3}$/', $color)) { $color = preg_replace('/(.)/', '$1$1', $color); }
        return preg_match('/^[0-9a-f]{6}$/', $color) ? $color : null;
    }

    // Changing ---------------------------------------------------------------------------------------

    /**
     * Stores the settings from the form.
     *
     * @param $user User  the member whose page is changed; null for the network
     * @param $post array  the fields of the form, named like the settings.
     *         theme: name of a theme that replaces everything except the logo and the owner's CSS.
     *         base: name of a theme whose pictures are used, because it has been chosen before colors were changed.
     *         network: whether to use the network's appearance (for members)
     */
    public static function save($user, $post) {
        $themes = self::themes();
        $theme = is_string($post['theme'] ?? null) ? $post['theme'] : '';
        $base = is_string($post['base'] ?? null) ? $post['base'] : '';
        if ($user && ! empty($post['network'])) {
            self::setThemeCss($user, null);
            self::saveAttributes($user);
            return;
        }
        $values = $themes[$theme] ?? $themes[$base] ?? self::settings($user);
        if (! isset($themes[$theme])) {
            foreach (self::SETTINGS as $name => $setting) {
                $value = is_string($post[$name] ?? null) ? trim($post[$name]) : null;
                if ($value === null || $setting[0] === 'image') { continue; }
                $choices = array('font' => self::FONTS, 'size' => self::SIZES, 'fit' => self::FITS, 'flag' => array('Y' => 1, 'N' => 1));
                if ($setting[0] === 'color') { $values[$name] = self::hex($value) ?? $values[$name]; }
                elseif (isset($choices[$setting[0]][$value])) { $values[$name] = $value; }
            }
            foreach (array('siteBgImage', 'headBgImage', 'pageBgImage') as $name) {
                if (($post[$name . '_action'] ?? '') === 'remove') { $values[$name] = ''; }
                $values[$name] = self::storePicture($name, $post) ?? $values[$name];
            }
            if (! $user) {
                if (($post['logoImage_action'] ?? '') === 'remove') { self::setAttribute(null, 'logoImageUrl', ''); }
                $logo = self::storePicture('logoImage', $post);
                if ($logo) { self::setAttribute(null, 'logoImageUrl', $logo); }
            }
            if (is_string($post['customCss'] ?? null)) { self::setCustomCss($user, trim($post['customCss'])); }
        }
        self::setThemeCss($user, self::css(self::complete($values)));
        self::saveAttributes($user);
    }

    /** Stores a picture that has been uploaded. Returns its address, or null if there is none. */
    private static function storePicture($name, $post) {
        if (! isset($post["$name:status"]) || $post["$name:status"] != 0 || ! XG_FileHelper::isValidImageType($name)) { return null; }
        $picture = XN_Content::create('ProfileCustomizationImage', $name, '')->set('data', $post[$name], XN_Attribute::UPLOADEDFILE)->save();
        // Large photos are delivered in the size that is needed at most
        return XG_HttpHelper::addParameters($picture->fileUrl('data'), $name === 'logoImage' ? array('width' => 1120, 'height' => 440) : array('width' => 2400));
    }

    /** Gives the network its standard appearance. */
    public static function reset() {
        self::setThemeCss(null, null);
        self::setCustomCss(null, null);
        self::setAttribute(null, 'logoImageUrl', '');
        self::saveAttributes(null);
    }

    public static function setThemeCss($user, $css) {
        if ($user) { self::setUserCss($user, 'themeCssUrl', 'ProfileCustomizationCss', $css); }
        else { Collective_Styles::set('theme', $css); }
    }

    protected static function setCustomCss($user, $css) {
        if ($user) { self::setUserCss($user, 'customCssUrl', 'ProfileCustomizationCustomCss', $css); }
        else { Collective_Styles::set('custom', (string) $css === '' ? null : strip_tags($css)); }
    }

    // Pages of members -------------------------------------------------------------------------------

    /**
     * Returns the CSS that a member has chosen for his or her page, or null.
     *
     * @param $attribute string  the attribute of the User object that contains the address
     */
    private static function getUserCss($user, $attribute) {
        $file = Collective_Files::read(self::getAttribute($user, $attribute));
        return $file ? $file['data'] : null;
    }

    /**
     * Stores the CSS that a member has chosen, and deletes the previous one.
     *
     * @param $attribute string  the attribute of the User object that contains the address
     * @param $type string  type of the content object
     */
    private static function setUserCss($user, $attribute, $type, $css) {
        $oldCss = self::cssOf($user, $type)->execute();
        self::setAttribute($user, $attribute, '');
        if ((string) $css !== '') {
            $content = XN_Content::create($type);
            $content->isPrivate = XG_App::appIsPrivate();
            $content->_attachFile(Collective_Files::storeData(self::sanitizeCss($css), 'style.css', 'text/css'));
            $content->save();
            self::setAttribute($user, $attribute, $content->fileUrl('data'));
        }
        if ($oldCss) { XN_Content::delete($oldCss); }
    }

    private static function cssOf($user, $type) {
        return XN_Query::create('Content')->filter('owner')->filter('contributorName', '=', $user->contributorName)->filter('type', '=', $type);
    }

    /**
     * Deletes everything that a member has chosen for his or her page.
     *
     * @return array  number of objects removed, number of objects remaining
     */
    public static function removeByUser($user) {
        $removed = 0;
        foreach (array('themeCssUrl' => 'ProfileCustomizationCss', 'customCssUrl' => 'ProfileCustomizationCustomCss') as $attribute => $type) {
            self::setAttribute($user, $attribute, '');
            $objects = self::cssOf($user, $type)->execute();
            if ($objects) { XN_Content::delete($objects); }
            $removed += count($objects);
        }
        if ($removed) { $user->save(); }
        return array($removed, 0);
    }

    /** Reads an attribute from the configuration of the network or from the member. */
    protected static function getAttribute($user, $name) {
        return $user ? $user->my->raw(XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), $name)) : W_Cache::getWidget('main')->config[$name];
    }

    protected static function setAttribute($user, $name, $value) {
        if ($user) { $user->my->set(XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), $name), $value); }
        else { W_Cache::getWidget('main')->config[$name] = $value; }
    }

    protected static function saveAttributes($user) {
        $user ? $user->save() : W_Cache::getWidget('main')->saveConfig();
    }

    /** Removes everything from the CSS of members that could run scripts or load other style sheets. */
    public static function sanitizeCss($css) {
        $css = strip_tags((string) $css);
        $css = str_replace('\\', '', $css); // hides words, e.g., -mo\007A-binding
        $css = preg_replace('/(?<=\w)\s*(?=\/\*)/', ' ', $css); // so does ur/**/l()
        $css = preg_replace('/@import/i', '@im /*disabled for the security reasons*/port', $css);
        $css = preg_replace('/\bexpression\b/i', 'expre  /*disabled for the security reasons*/ssion', $css);
        return preg_replace('/-moz-binding\b/i', '-moz /*disabled for the security reasons*/-binding', $css);
    }
}
