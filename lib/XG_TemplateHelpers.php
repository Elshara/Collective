<?php

// TODO: Split up this file, e.g., XG_TagTemplateHelpers, etc.

/**
 * This file includes functions defined in the global namespace which should
 * be of use in generating templates.
 */
function xg_varDump($var, $comment = NULL) {
    echo "<!-- " . (isset($comment) ? $comment . ' ' : '');
    var_dump($var);
    echo " -->\n";
}

function xg_getVarDump($var, $comment = NULL) {
    ob_start();
    xg_varDump($var, $comment);
    $retval = ob_get_contents();
    ob_end_clean();
    return $retval;
}

/**
 * Generates a consistent, well-styled headline in Bazel per:
 * http://deshuy36.xna.ningops.net/_docs/guide-headline.php
 *
 * @param $title        string          The title displayed in the headline
 * @param $options      Array           (optional) Associative array of options, described below:
 *         avatarUser   XN_Profile|     A reference to a user whose avatar should be shown; XN_Profile,
 *                       XN_Content|        User content object, or the user's screenName are acceptable.
 *                       string
 *         avatarSize   integer         Size of the avatar image in pixels (default: 64)
 *         count        integer         A count to be included with the title, such as for search results
 *         countKey     string          A unique key per page that allows the count to be updated
 *                                          dynamically via Javascript.  See xg.shared.CountUpdater for details.
 *         showZero     boolean         If the count is <= 0, show it anyway against our style guide
 *         bylinesHtml  Array(string)   One or two lines of HTML to be used as bylines in the headline
 *         byline1Html  string          Instead of passing by array, you can pass them individually
 *         byline2Html  string          Second byline
 *         rightNavHtml string          Right-side navigation to display in the headline
 *
 * @return              string          Headline HTML
 */
function xg_headline($title, $options = array()) {
    // set default values for some options
    if (! array_key_exists('showZero', $options)) { $options['showZero'] = false; }   // by default do not show <= 0 counts in title
    if (! array_key_exists('avatarSize', $options)) { $options['avatarSize'] = 64; }  // default avatar size is 64x64 pixels^2
    if (! array_key_exists('bylinesHtml', $options)) { $options['bylinesHtml'] = array(); }
    if (is_string($options['bylinesHtml'])) { $options['bylinesHtml'] = array($options['bylinesHtml']); }
    if ($options['byline1Html']) { $options['bylinesHtml'][] = $options['byline1Html']; }
	if ($options['byline2Html']) { $options['bylinesHtml'][] = $options['byline2Html']; }

    // the return value
    $headlineHtml = '';

    // build it
    $numBylines = xg_count($options['bylinesHtml']);
    if ($numBylines > 2) {
        // max 2 bylines allowed
        $options['bylinesHtml'] = array_slice((array) $options['bylinesHtml'], 0, 2);
        $numBylines = 2;
    }
    $headlineClasses = array('xg_headline');
    if ($options['avatarUser']) {
        $headlineClasses[] = 'xg_headline-img';
        $hasAvatar = true;
    } else {
        $hasAvatar = false;
    }
    $hasRightNav = array_key_exists('rightNavHtml', $options);
    if ($numBylines > 0) { $headlineClasses[] = 'xg_headline-' . $numBylines . 'l'; } // ell not the number one

    $headlineHtml .= "<div class=\"" . implode(' ', $headlineClasses) . "\">\n";
    if ($hasAvatar) {
        // why does xg_avatar echo to stdout anyway?
        ob_start();
        xg_avatar($options['avatarUser'], $options['avatarSize']);
        $avatarHtml = ob_get_clean();
        $headlineHtml .= "    <div class=\"ib\">" . $avatarHtml . "</div>\n";
    }
    $headlineHtml .= "    <div class=\"tb\">\n        <h1>";
    if (! array_key_exists('count', $options)) {
        $headlineHtml .= xg_html('HEADLINE_TITLE', qh($title));
    } else {
        $showZero = array_key_exists('showZero', $options) && $options['showZero'];
        $count = max(intval($options['count']), 0);
        if (! array_key_exists('countKey', (array) $options)) {
            // fixed count
            if (($count > 0) || $showZero) {
                $headlineHtml .= xg_html('HEADLINE_TITLE_COUNT', qh($title), xg_number($count), 'class="count"');
            } else {
                $headlineHtml .= xg_html('HEADLINE_TITLE', qh($title));
            }
        } else {
            // updatable count
            $countKey = $options['countKey'];
            if ($showZero) {
                $headlineHtml .= xg_html(
                    'HEADLINE_TITLE_COUNT_UPDATE_SHOWZERO',
                    qh($title),
                    xg_number($count),
                    'class="xj_count_'.$countKey.' xj_count_'.$countKey.'_n"',
                    'class="count"',
                    'class="xj_count"'
                );
            } else {
                $headlineHtml .= xg_html(
                    'HEADLINE_TITLE_COUNT_UPDATE',
                    qh($title),
                    xg_number($count),
                    'class="xj_count_'.$countKey.' xj_count_'.$countKey.'_0"' . ($count > 0 ? ' style="display:none;"' : ''),
                    'class="xj_count_'.$countKey.' xj_count_'.$countKey.'_n"' . ($count > 0 ? '' : ' style="display:none;"'),
                    'class="count"',
                    'class="xj_count"'
                );
            }
        }
    }
    $headlineHtml .= "</h1>\n";
    if (($numBylines > 0) || $hasRightNav) {
        $headlineHtml .= "        <ul class=\"navigation byline\">\n";
        foreach ($options['bylinesHtml'] as $byline) {
            $headlineHtml .= "            <li>" . $byline . "</li>\n";
        }
        if ($hasRightNav) {
            $headlineHtml .= "            <li class=\"right\">" . $options['rightNavHtml'] . "</li>\n";
        }
        $headlineHtml .= "        </ul>\n";
    }
    $headlineHtml .= "    </div>\n</div>\n";

    return $headlineHtml;
}

/**
 *  Inserts the app header.
 *
 *  @param highlight 	Name of tab to be highlighted (or NULL for none)
 *  @param title      Title of the page
 *  @param user       XN_Profile or User object of user owning current page (or NULL)
 *  @param options
 *     xgDivClass: optional additional CSS class for the xg div
 * 		additional options are implemented by the header action
 */
function xg_header($highlight = NULL, $title = NULL, $user = NULL, $options = NULL) {
    if (XG_GroupHelper::inGroupContext()) { $highlight = 'groups'; }
    $mainWidget = W_Cache::getWidget('main');
    if (!is_array($options)) {
        $options = array();
    }

    $mainWidget->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');

    //  Add user's css if a user has been specified
    $profileThemeCssUrl = $profileCustomCssUrl = null;
    if (isset($user)) {
        if ($user instanceof XN_Profile) { $user = User::load($user); }
        if ($user) {
            $profileThemeCssUrl = Index_AppearanceHelper::getThemeCssUrl($user);
            $profileCustomCssUrl = Index_AppearanceHelper::getCustomCssUrl($user);
        }
    }

    // Tell search engines and social networks what the page shows
    if (isset($options['about'])) { XG_SeoHelper::describe($options['about'], array('title' => $title, 'comments' => $options['comments'] ?? null)); }
    XG_App::startSectionMarkerProcessing();
    $mainWidget->dispatch('embed', 'header', array($highlight, $title,
                           $profileThemeCssUrl, $profileCustomCssUrl, $options));
}

/**
 * Returns a small picture for buttons and menus. It has the color and the size of the text around it.
 *
 * @param $name string  one of the names below
 * @return string  HTML
 */
function xg_icon($name) {
    static $paths = array(
        'menu' => 'M4 6h16M4 12h16M4 18h16',
        'info' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 11v5M12 7.5v.01',
        'question' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .8-1 1.7M12 16.5v.01',
        'palette' => 'M12 3a9 9 0 1 0 0 18c1.5 0 2-1 1.5-2.2-.6-1.5.4-2.8 2-2.8H18a3 3 0 0 0 3-3c0-5.5-4-10-9-10zM7.5 11h.01M10 7.5h.01M14.5 7.5h.01M17 11h.01',
        'layout' => 'M4 5h16v14H4zM4 9h16M10 9v10',
        'tabs' => 'M3 9h18v11H3zM3 9V5h7v4M10 5h6v4',
        'forum' => 'M3 5h13v9H9l-4 3v-3H3zM18.5 9H21v9h-2v3l-4-3h-4',
        'activity' => 'M3 12h4l3-8 4 16 3-8h4',
        'language' => 'M4 6h9M8.5 4v2M11 6c-.5 3.5-3 6.5-6.5 8M6 9c1 2.2 3 4 5.5 5M12.5 20l4-9 4 9M14 17h5',
        'lock' => 'M5 11h14v9H5zM8 11V8a4 4 0 0 1 8 0v3',
        'megaphone' => 'M4 10v4h3l8 4V6l-8 4zM18.5 9.5a4 4 0 0 1 0 5M7 14l1 5h2.5l-1-4',
        'badge' => 'M12 3a6 6 0 1 0 0 12 6 6 0 0 0 0-12zM8.5 14 7 21l5-2.5 5 2.5-1.5-7',
        'server' => 'M4 4h16v7H4zM4 13h16v7H4zM7.5 7.5h.01M7.5 16.5h.01',
        'document' => 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
        'code' => 'M8 7l-5 5 5 5M16 7l5 5-5 5M13.5 5l-3 14',
        'video' => 'M3 6h12v12H3zM15 11l6-4v10l-6-4',
        'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
        'pencil' => 'M4 20l1-4L16.5 4.5l3 3L8 19zM14 7l3 3',
        'rss' => 'M5 11a8 8 0 0 1 8 8M5 5a14 14 0 0 1 14 14M5.5 18.5h.01',
        'text' => 'M5 6h14M12 6v13M9 19h6',
        'grip' => 'M9 6h.01M9 12h.01M9 18h.01M15 6h.01M15 12h.01M15 18h.01',
        'more' => 'M12 5.5v.01M12 12v.01M12 18.5v.01',
        'up' => 'M12 19V5M6 11l6-6 6 6',
        'down' => 'M12 5v14M6 13l6 6 6-6',
        'left' => 'M19 12H5M11 6l-6 6 6 6',
        'right' => 'M5 12h14M13 6l6 6-6 6',
        'album' => 'M7 3h14v14H7zM3 7v14h14M7 14l4-4 3 3 2-2 5 5M16.5 7.5v.01',
        'check' => 'M4 12.5l5 5L20 6.5',
        'warning' => 'M12 4 2.5 20h19zM12 10v4.5M12 17.5v.01',
        'power' => 'M12 3v9M7 6.5a7.5 7.5 0 1 0 10 0',
        'settings' => 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM9 15a2 2 0 1 0 0 4 2 2 0 0 0 0-4z',
        'search' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20.5 20.5 16 16',
        'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'people' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 4.3a3.5 3.5 0 0 1 0 6.4M18 14.4c2.1.8 3.5 2.9 3.5 5.6',
        'share' => 'M12 15V3M8 7l4-4 4 4M5 12v8h14v-8',
        'heart' => 'M12 20.5 4.2 12.9A4.8 4.8 0 0 1 11 6.1l1 1 1-1a4.8 4.8 0 0 1 6.8 6.8z',
        'comment' => 'M4 5h16v11H10l-4 4v-4H4z',
        'plus' => 'M12 5v14M5 12h14',
        'close' => 'M6 6l12 12M18 6 6 18',
        'music' => 'M9 18V6l10-2v11.500M9 18a2.500 2.500 0 1 1-5 0 2.500 2.500 0 0 1 5 0zM19 15.500a2.500 2.500 0 1 1-5 0 2.500 2.500 0 0 1 5 0z',
        'image' => 'M4 5h16v14H4zM4 16l4.500-4.500 4 4 3-3L20 17M9 9.200a1.200 1.200 0 1 1-2.400 0 1.200 1.200 0 0 1 2.400 0z',
        'play' => 'M7 4.5v15l12-7.5z');
    return '<svg class="xg_icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path d="' . ($paths[$name] ?? '') . '"/></svg>';
}

function xg_sidebar($controller, $onlySitewide = true, $isMemberProfilePage = false, $onlyUserBox = false) {
    if (! $controller) { throw new Exception("Controller not properly supplied to xg_sidebar."); }
    W_Cache::getWidget('main')->dispatch('embed', 'sidebar', array($onlySitewide, $isMemberProfilePage, $onlyUserBox));
}

/**
 *  Inserts the app footer.
 */
function xg_footer($extraHtml=null, $options = null) {
    $mainWidget = W_Cache::getWidget('main');
    $mainWidget->dispatch('embed', 'footer', array($extraHtml, $options));
    XG_App::finishSectionMarkerProcessing();
}

/**
 * Returns a localized, HTML-encoded version of a message. The first argument is the message name, e.g., 'ADD_A_PHOTO'.
 * Subsequent arguments are substitution values (if the message contains sprintf format elements).
 * These arguments should be HTML-encoded, e.g., use &amp; instead of &.
 * You can use the xnhtmlentities() function to do the encoding.
 *
 * @param $name string the message name, e.g., 'CANCEL'
 * @param ... optional substitution strings and numbers
 * @return string the localized string, which will be HTML-encoded
 * @see XG_MessageCatalog_en_US.php
 */
function xg_html($name) {
    $args = func_get_args();
    static $search = array(' & ', '< ', ' >'); // Note the spaces [Jon Aquino 2008-02-02]
    static $replace = array(' &amp; ', '&lt; ', ' &gt;');
    return str_replace($search, $replace, XG_LanguageHelper::text($args));
}

/**
 * Returns a localized, plain-text version of a message. The first argument is the message name, e.g., 'ADD_A_PHOTO'.
 * Subsequent arguments are substitution values (if the message contains sprintf format elements).
 *
 * @param $name string the message name, e.g., 'CANCEL'
 * @param ... optional substitution strings and numbers
 * @return string the localized string, which will be plain text (not HTML-encoded)
 * @see XG_MessageCatalog_en_US.php
 */
function xg_text($name) {
    $args = func_get_args();
    return strip_tags(XG_LanguageHelper::text($args));
}

/**
 * Returns a localized version of the number - for example, 25000.00 is 25,000.00 in US and 25 000,00 in france.
 * Subsequent arguments are substitution values (if the message contains sprintf format elements).
 *
 * @param $number number to be
 * @param $decimal bool to indicate a decimal number or not, default is false
 * @param ... optional substitution strings and numbers
 * @return string the localized number
 */
function xg_number($number, $decimal=false) {
    return XG_LanguageHelper::number($number, $decimal);
}

/**
 * Returns a locale-dependent version of a url. The first argument is the url name, e.g., 'FLICKR_SUMMARY_SCREENSHOT'.
 * Subsequent arguments are substitution values (if the url contains sprintf format elements). Please note that these urls
 * are not xhtml encoded, rather it is up to the user to do that. Likewise, any argument needs to be properly
 * url encoded by the user before passing them in.
 *
 * @param $name string the url key, e.g., 'FLICKR_SUMMARY_SCREENSHOT'
 * @param ... optional substitution strings and numbers
 * @return string the url for this catalog
 */
function xg_localized_url($name) {
    $args = func_get_args();
    return XG_LanguageHelper::url($args);
}

/**
 * Return the preferred way of referring to a user (full name, then screen name)
 *
 * @param $p XN_Profile
 * @return string
 */
function xg_username($p) {
    $fullName = XG_UserHelper::getFullName($p);
    return mb_strlen($fullName) ? $fullName : $p->screenName;
}

// See Web Design Group, "HTML 4 Block-Level Elements", http://htmlhelp.com/reference/html40/block.html  [Jon Aquino 2007-03-31]
// Keep this list in sync with xg.shared.util.nl2br [Jon Aquino 2007-04-02]
define('XG_BLOCK_LEVEL_ELEMENT_PATTERN', '(?:OBJECT|EMBED|PARAM|APPLET|IFRAME|SCRIPT|BR|ADDRESS|BLOCKQUOTE|CENTER|DIR|DIV|DL|FIELDSET|FORM|H1|H2|H3|H4|H5|H6|HR|ISINDEX|MENU|NOFRAMES|NOSCRIPT|OL|P|PRE|TABLE|UL|DD|DT|FRAMESET|LI|TBODY|TD|TFOOT|TH|THEAD|TR)');

/**
 * Replaces newlines with <br />s, except on lines with certain HTML elements like <p>
 *
 * @param $s string The original text or HTML
 * @return string  The text with <br />s inserted
 * @see xg.shared.util.nl2br
 */
function xg_help($html) {
    return '<details class="xg_help"><summary aria-label="' . xg_html('WHAT_IS_THIS') . '" title="' . xg_html('WHAT_IS_THIS') . '">?</summary><div>' . $html . '</div></details>';
}

/**
 * Turns the line breaks of a text into <br>, except next to block-level elements.
 */
function xg_nl2br($s) {
    $result = '';
    foreach (explode("\n", $s) as $line) {
        $result .= $line;
        if (! preg_match('/<.?' . XG_BLOCK_LEVEL_ELEMENT_PATTERN . '\b/iu', $line)) {
            $result .= '<br />';
        }
        $result .= "\n";
    }
    return preg_replace('/(<br \/>)+$/u', '', trim($result));
}

/**
 * Replaces <br> elements with newlines.
 *
 * @param $s string The original HTML
 * @return string  The HTML with <br> replaced by \n
 */
function xg_br2nl($s) {
    return preg_replace('@<br */?>@iu', "\n", $s);
}

/**
 * Return the HTML for an avatar image, linked to the person's profile page.
 *
 * @param $p XN_Profile|string  The person's profile object, or a string for the user name
 * @param $size integer  The width and height, in pixels
 * @param $imageClass string  CSS classes for the img tag
 * @param $imageAttributes string  Additional attributes for the img tag
 * @param $imageOnly boolean  True to show avatar with no link; default False
 * @return string  HTML for the person's avatar
 */
function xg_avatar($p, $size, $imageClass = 'photo', $imageAttributes = '', $imageOnly = false) {
    if (!$p || (($p instanceof XN_Profile) && $p->screenName === "")) return '';  // BAZ-10393 - for anonymous users.
    $image = '<img ' . ($imageClass ? 'class="' . $imageClass . '"' : '') . ' ' . $imageAttributes . ' src="' . xnhtmlentities(XG_UserHelper::getThumbnailUrl($p,$size,$size)) . '" height="' . $size . '" width="' . $size . '" alt="' . xnhtmlentities(xg_username($p)) . '" />';
    if (User::isMember($p)) {
        if (is_string($p)) {
            $screenName = $p;
        } elseif ($p instanceof XN_Profile) {
            $screenName = $p->screenName;
        } else {
            $screenName = $p->contributorName;
        }
    ?>
        <span class="xg_avatar"><a class="fn url" href="<?= xnhtmlentities(xg_origin() . User::quickProfileUrl($screenName)) ?>"  title="<?= xnhtmlentities(xg_username($p)) ?>"><?= $image ?></a></span>
    <?php
    } elseif ($imageOnly) {
        echo $image;
    } else {
        echo '<span class="xg_avatar">'.$image.'</span>';
    }
}

/**
 * Return an appropriately linked user name. This returns HTML, so
 * the interpolated values are escaped inside the function.
 *
 * @param $p XN_Profile
 * @param $attributes string  Additional attributes for the anchor tag
 * @param $skipMemberCheck boolean  Whether to skip the query to check if the person is a member.
 *     You can set this to true for improved performance if you know that the person is a member.
 * @param $url string  Href for the anchor tag, or null to specify the person's profile page.
 */
function xg_userlink($p, $attributes = NULL, $skipMemberCheck = FALSE, $url = NULL) {
  if ($skipMemberCheck || User::isMember($p)) {
    $url = $url ? $url : User::quickProfileUrl($p->screenName);
    return '<a href="' . xnhtmlentities($url) . '"'
            . ($attributes ? " $attributes" : '')
            . '>' . xnhtmlentities(xg_username($p)) . '</a>';
  } else {
    return xnhtmlentities(xg_username($p));
  }
}

/**
 * Return a block of HTML showing the age and location of the specified profile
 *
 * @param $profile XN_Profile  the profile of the user
 * @param $singleLine boolean  whether to display the information on one line or two
 * @param $forceDisplayAge boolean  whether to display the person's age, even if User->my->displayAge is N
 */
function xg_age_and_location($profile, $singleLine = false, $forceDisplayAge = false) {
    if (XG_UserHelper::canDisplayAge($profile) || $forceDisplayAge) { $age = XG_UserHelper::getAge($profile); }
    if (XG_UserHelper::canDisplayGender($profile)) { $gender = (string) XG_UserHelper::getGender($profile); }
    return xg_age_and_location_proper($age, $gender, XG_UserHelper::getLocation($profile), XG_UserHelper::getCountry($profile), $singleLine);
}

/**
 * Return a block of HTML showing the age and location of the specified profile
 *
 * @param $age integer  the age in years, or null
 * @param $gender string  'm', 'f', or null
 * @param $location string  the city name, or null
 * @param $country string  2-letter country code, e.g., AU, or null
 * @param $singleLine boolean  whether to display the information on one line or two
 */
function xg_age_and_location_proper($age, $gender, $location, $country, $singleLine = false) {
    $ageAndLocation = '';
    if ($age) { $ageAndLocation .= $age; }
    if ($gender) {
        if ($age) { $ageAndLocation .= ', '; }
        if ($gender == 'f') {
            $ageAndLocation .= xg_html('FEMALE');
        } else {
            $ageAndLocation .= xg_html('MALE');
        }
    }
    if ($location || $country) {
        if ($age || $gender) {
            $ageAndLocation .= $singleLine ? ', ' : '<br/>';
        }
        if ($location) {
            $ageAndLocation .= xnhtmlentities($location);
            if ($country) {
                $ageAndLocation .= ', ';
            }
        }
        if ($country) {
            $ageAndLocation .= xnhtmlentities(xg_text('COUNTRY_' . $country));
        }
    }
    return $ageAndLocation;
}

/**
 * Return a date adjusted appropriately for the app's timezone setting
 *
 * @param $fmt string Date format string (what PHP's date() function understands)
 * @param $timestamp mixed optional timestamp to format. Can be either seconds
 * since epoch or an ISO8601-formatted time. Defaults to the current time
 * @return string
 */
function xg_date($fmt, $timestamp = null) {
    if (is_null($timestamp)) {
        $timestamp = time();
    } elseif (! preg_match('/^-?\d+$/D', (string) $timestamp)) {
        $timestamp = strtotime((string) $timestamp);
    }
    $date = new DateTime('@' . (int) $timestamp);
    $date->setTimezone(xg_timezone());
    if (strncmp(XG_LOCALE, 'en', 2) !== 0) {
        // PHP knows only the English names of months and days
        $fmt = preg_replace_callback('/\\\\.|[FMlD]/su', static function ($match) use ($date) {
            static $months = array('JANUARY', 'FEBRUARY', 'MARCH', 'APRIL', 'MAY', 'JUNE', 'JULY', 'AUGUST', 'SEPTEMBER', 'OCTOBER', 'NOVEMBER', 'DECEMBER');
            static $days = array('SUNDAY', 'MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY');
            switch ($match[0]) {
                case 'F': $name = xg_text($months[$date->format('n') - 1]); break;
                case 'M': $name = xg_text($months[$date->format('n') - 1] . '_SHORT'); break;
                case 'l': $name = xg_text($days[$date->format('w')]); break;
                case 'D': $name = xg_text($days[$date->format('w')] . '_SHORT'); break;
                default: return $match[0];
            }
            return preg_replace('/[a-z\\\\]/i', '\\\\$0', $name);
        }, $fmt);
    }
    return $date->format($fmt);
}

/**
 * Returns the time zone in which the network shows and asks for times. The owner can choose it.
 *
 * @return DateTimeZone
 */
function xg_timezone() {
    static $zones = array();
    $name = (string) W_Cache::getWidget('main')->config['timezone'];
    if (! isset($zones[$name])) {
        try {
            $zones[$name] = new DateTimeZone($name === '' ? 'UTC' : $name);
        } catch (Exception $e) {
            $zones[$name] = new DateTimeZone('UTC');
        }
    }
    return $zones[$name];
}

/**
 * Returns an array of date options for forms with date inputs
 * @param $short Indicates use of short (3 char) month strings, otherwise use the full month name
 * @return array (year options, month options, day options)
 */
function xg_date_options($short = false) {
        $currentYear = date('Y', time());
        $yearOptions = array(xg_text('YEAR'));
        for ($i = $currentYear; $i >= $currentYear - 100 ; $i--) { $yearOptions[$i] = $i; }
        $suffix = $short ? '_SHORT' : '';
        $monthOptions = array(xg_text('MONTH'), xg_text("JANUARY$suffix"), xg_text("FEBRUARY$suffix"), xg_text("MARCH$suffix"), xg_text("APRIL$suffix"), xg_text("MAY$suffix"), xg_text("JUNE$suffix"), xg_text("JULY$suffix"), xg_text("AUGUST$suffix"), xg_text("SEPTEMBER$suffix"), xg_text("OCTOBER$suffix"), xg_text("NOVEMBER$suffix"), xg_text("DECEMBER$suffix"));
        $dayOptions = array(xg_text('DAY'));
        for ($i = 1; $i <= 31; $i++) { $dayOptions[$i] = $i; }
        return array($yearOptions, $monthOptions, $dayOptions);
}

/**
 * Return a timestamp given time parts in app-local time
 *
 * @param $hr
 * @param $min
 * @param $sec
 * @param $mon
 * @param $day
 * @param $yr
 * @return integer
 */
function xg_mktime($hr, $min, $sec, $mo, $dy, $yr) {
    $date = new DateTime('now', xg_timezone());
    $date->setDate((int) $yr, (int) $mo, (int) $dy)->setTime((int) $hr, (int) $min, (int) $sec);
    return $date->getTimestamp();
}

/**
 * Convert applicable characters to XML entities.
 * In HTML contexts, use xnhtmlentities() instead.
 *
 * @param $s The string to convert.
 * @return The escaped string
 */
function xg_xmlentities($s) {
    return htmlspecialchars($s,ENT_QUOTES,'UTF-8');
}

/**
 *  Excerpts the html (if necessary)
 *
 *  @param  $html       string      The HTML
 *  @param  $cutoff     integer     The maximum length of the description before truncation
 *  @param  $excerpted  boolean     Whether the text was truncated
 *  @return             string      The description HTML, possibly excerpted
 *
 * @TODO : Handle displayable text portion of html for length calculations  [2008-09-19 Mohan Gummalam]
 */
function xg_excerpt_html($html, $cutoff, &$excerpted = null) {
    if (mb_strlen($html) <= $cutoff) { return $html; }
    $excerpted = true;
    $html = mb_substr($html, 0, $cutoff);  // doesn't handle <script>, <style> etc tags...
    $lastTagOpen  = mb_strrpos($html, '<');
    $lastTagClose = mb_strrpos($html, '>');
    // If the last < is after the last >, then we've cut off in the middle
    // of a tag, and should backtrack to just before the last <
    if ($lastTagOpen > $lastTagClose) {
        $html = mb_substr($html, 0, $lastTagOpen);
    }
    // Now scrub to close any open tags, etc.
    $html = xg_scrub($html);
    // And add a nice ellipsis on to the end
    //  If the summary ends with a tag, put the ellipsis inside
    if (mb_substr($html, -1) === '>') {
        $lastTagOpen  = mb_strrpos($html, '<');
        $before = mb_substr($html, 0, $lastTagOpen);
        $after = mb_substr($html, $lastTagOpen);
        $html = $before . '&hellip;' . $after;
    } else {
        $html .= '&hellip;';
    }
    return $html;
}


/**
 * Excerpts the given text if necessary. HTML tags will be removed.
 *
 * @param $description string  The text to excerpt.
 * @param $maxLength string  The maximum length of the result, including ellipsis.
 * @param $url string  URL for an anchor tag to put around the ellipsis.
 * @param $excerpted boolean  Whether the text was excerpted.
 * @param $wordTruncation boolean  Whether to truncate words below the $wordTruncationLimit
 * @param $wordTruncationLimit integer  Max length for words, if $wordTruncation is specified
 * @return string  The excerpted text.
 */
function xg_excerpt($description, $maxLength, $url = null, &$excerpted = null, $wordTruncation = false, $wordTruncationLimit = 50) {
    // updated to use strip_tags rather than xnhtmlentities
    // updated to use the mb_ functions, and to allow for the omitting of the url
    // wordTruncation splits up the text and truncates words above the limit; this helps with things like long urls that
    // can otherwise mess up layouts.
    if ($wordTruncation) {
        $wordset = explode(' ', strip_tags($description));
        $updated = false;
        $newDescription = '';
        foreach($wordset as $word) {
            if (mb_strlen($word) > $wordTruncationLimit) {
                $word = mb_substr($word, 0, $wordTruncationLimit);
            }
            $updated = true;
            $newDescription .= $word . " ";
        }
        if ($updated) {
            $description = $newDescription;
        }
    }
    if (mb_strlen(strip_tags($description)) <= $maxLength) {
        $excerpted = false;
        $result = strip_tags($description);
    } else {
        $excerpted = true;
        $result = (mb_substr(strip_tags($description), 0, $maxLength-3));
        if ($url) {
            $result = $result . '<a href="' . xnhtmlentities($url) . '">...</a>';
        } else {
            $result = $result . '...';
        }
    }
    return $result;
}

/**
 * Inserts a feed autodiscovery link into the head of the document.
 *
 * @param $url string  The URL of the feed
 * @param $title string  The title of the feed
 * @param $format string  The feed format: rss or atom
 */
function xg_autodiscovery_link($url, $title, $format = 'rss') {
    if (! ($format == 'rss' || $format == 'atom')) { throw new Exception('Assertion failed (2138198541)'); }
    if (XG_App::appIsPrivate()) { return; }
    XG_App::addToSection('<link rel="alternate" type="application/'.$format.'+xml" title="'.xnhtmlentities($title . ' - ' . XN_Application::load()->name).'" href="'.xnhtmlentities($url).'" />');
}

/**
 * Returns a mailto: URL.
 *
 * @param $to string  email of the recipient, or an empty string
 * @param $subject  string  subject for the email
 * @param $body  string  body for the email
 * @return  the URL
 */
function xg_mailto_url($to, $subject, $body) {
    // Replace … with ..., as Outlook mangles it [Jon Aquino 2007-12-14]
    $subject = preg_replace('@…@u', '...', $subject);
    $body = preg_replace('@…@u', '...', $body);
    return 'mailto:' . $to . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
}

/**
 * Turns plain-text URLs into links.
 *
 * @param $s string The text to linkify
 * @return string  The text with plain-text URLs replaced by anchor tags
 */
function xg_linkify($s) {
    $not_anchor = '(?<!\'|"|=|>)';
    $protocol = '(?<!\w)(http|ftp|https):\/\/';
    $domain = '[\w]+(\.[\w]+)';
    $subdir = '([\w\-\.;,@?^=%&:\/~\+#]*[\w\-\@?^=%&\/~\+#])?';
    $expr = '/' . $not_anchor . $protocol . $domain . $subdir . '/ui';
    $result = preg_replace( $expr, '<a href="$0" rel="nofollow ugc">$0</a>', $s);
    $not_http = '(?<!:\/\/)';
    $domain = '(?<!\w)www(\.[\w]+)';
    $subdir = '([\w\-\.;,@?^=%&:\/~\+#]*[\w\-\@?^=%&\/~\+#])?';
    $expr = '/' . $not_anchor . $not_http . $domain . $subdir . '/ui';
    $result = preg_replace( $expr, '<a href="http://$0" rel="nofollow ugc">$0</a>', $result );
    return $result;

}

/**
 * Surrounds the given action-button text with a <span> tag with appropriate classes.
 *
 * @param $text string  HTML to put within the <span> tag
 * @param $additionalAttributes boolean  Additional attributes for the <span> tag, e.g., 'style="display: none"'
 * @param $additionalClasses string  Additional CSS classes for the <span> tag
 */
function xg_action_button_text($text, $additionalAttributes = '', $additionalClasses = NULL) {
    $class = mb_stripos($text, '<br') !== FALSE ? 'split ' : '';
    $class .= $additionalClasses;
    $class = $class ? ' class="' . trim($class) . '"' : '';
    $additionalAttributes = $additionalAttributes ? ' ' . trim($additionalAttributes) : '';
    return '<span' . $additionalAttributes . $class . '>' . $text . '</span>';
}

/**
 * Scales down the dimensions of <embed> and <object> tags to fit within the given size limit.
 *
 * @param $html string  HTML which may contain <embed> or <object> tags
* @param $maxWidth integer  Maximum allowed width, in pixels. Set to NULL if you specify $columnCount instead.
 * @param $columnCount integer  Whether to use a standard max width for 1, 2, or 3 columns. Set to NULL if you specify $maxWidth instead.
 * @return string  The HTML with resized <embed> and <object> tags
 */
function xg_resize_embeds($html, $maxWidth = NULL, $columnCount = NULL) {
    if (mb_stripos($html, 'embed') === FALSE && mb_stripos($html, 'object') === FALSE) { return $html; }
    global $xg_max_embed_width;
    $xg_max_embed_width = $maxWidth ? $maxWidth : ($columnCount == 1 ? 206 : ($columnCount == 2 ? 438 : 800));
    // max 420, otherwise too big in IE in Video detail description field [Jon Aquino 2007-02-13]
    $html = preg_replace_callback('/(embed[^>]*)(\bwidth\b)([:=" ]*)(\d+)([^>]*)(\bheight\b)([:=" ]*)(\d+)/ui', 'xg_compute_embed_extent', $html);
    $html = preg_replace_callback('/(embed[^>]*)(\bheight\b)([:=" ]*)(\d+)([^>]*)(\bwidth\b)([:=" ]*)(\d+)/ui', 'xg_compute_embed_extent', $html);
    $html = preg_replace_callback('/(object[^>]*)(\bwidth\b)([:=" ]*)(\d+)([^>]*)(\bheight\b)([:=" ]*)(\d+)/ui', 'xg_compute_embed_extent', $html);
    $html = preg_replace_callback('/(object[^>]*)(\bheight\b)([:=" ]*)(\d+)([^>]*)(\bwidth\b)([:=" ]*)(\d+)/ui', 'xg_compute_embed_extent', $html);
    return $html;
}

/**
 * Callback for xg_resize_embeds(). Alters width and height values in the given array of regular-expression matched elements.
 *
 * @param $matches array  Regular-expression matched elements from xg_resize_embeds()
 * @return array  The matches with width and height values replaced
 */
function xg_compute_embed_extent($matches) {
    global $xg_max_embed_width;
    $widthIndex = mb_strtolower($matches[2]) == 'width' ? 4 : 8;
    $heightIndex = mb_strtolower($matches[2]) == 'height' ? 4 : 8;
    $width = $matches[$widthIndex];
    $height = $matches[$heightIndex];
    if ($width >= $xg_max_embed_width) {
        $newWidth = $xg_max_embed_width;
        $newHeight = intval($height * $newWidth / $width);
        $matches[$widthIndex] = $newWidth;
        $matches[$heightIndex] = $newHeight;
    }
    return implode('', array_slice((array) $matches, 1, 8));
}

function xg_shorten_linkText($html) {
    return preg_replace('@>([^<]{67,67})[^<]{4,}</a>@ui', '>\1...</a>', $html);
}

/**
 *  Universal URL tool. Allows to add/remove parameters, make relative/absolute URLs and retreive current URL with and without parameters.
 *
 *  @param      $url			string|bool		Base URL. TRUE - current URL with all parameters. FALSE - current URL w/o parameters
 *  @param		$args			string|hash		Extra url parameters. NULL value means "remove parameter"
 *  @param		$options		string			"abs" - absolute url (default), "rel" - relative.
 *  @return     string
 */
function xg_url($url = true, $args = '', $options = 'abs') {
    if (is_bool($url)) {
        list($base,$defArgs) = explode('?', str_replace('/index.php', '', $_SERVER['REQUEST_URI']), 2);
        if (!$url) {
            $defArgs = '';
        }
        $rel  = $base;
        $abs  = ($_SERVER['HTTPS'] == 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
    } else {
        list($base, $defArgs) = explode('?', $url, 2);
        $i = parse_url($base);
        $abs = ( isset($i['scheme']) ? $i['scheme'] : ($_SERVER['HTTPS'] == 'on' ? 'https' : 'http')) . '://';
        if ( isset($i['user']) || isset($i['pass']) ) {
            if (isset($i['user'])) { $abs .= $i['user']; }
            if (isset($i['pass'])) { $abs .= ":$i[pass]"; }
            $abs .= '@';
        }
        $abs .= isset($i['host']) ? $i['host'] . (isset($i['port']) ? ':' . $i['port'] : '') : $_SERVER['HTTP_HOST'];
        $rel = isset($i['path']) ? $i['path'] : '/';
    }

    $params = array();
    if (mb_strlen($defArgs)) {
        parse_str($defArgs,$params);
    }
    if (!is_array($args)) {
        parse_str($args,$args);
    }
    foreach($args as $k=>$v) {
        if (NULL === $v) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $params = $params ? '?' . http_build_query((array) $params) : '';
    return ('abs' == $options ? $abs : '') . $rel . $params;
}

/**
 * Turns a relative URL into an absolute URL for an HTTP request to the current
 *   server.
 *
 * @param $url string Relative or absolute URL
 * @return string Absolute URL
 */
function xg_absolute_url($url) {
    $urlParts = parse_url((string) $url);
    if (isset($urlParts['scheme'])) { return $url; }
    if (isset($urlParts['host'])) { return strtok(xg_origin(), '/') . $url; }
    return xg_origin() . XG_Browser::current()->rewriteUrl($url, true);
}

/**
 * Turns an absolute URL into a relative URL for an HTTP request to the current server
 *
 * @param url string  Relative or absolute URL
 *
 * @return string  relative URL
 */
function xg_relative_url($url) {
    $urlParts = parse_url($url);
    $relUrl = '';
    if (isset($urlParts['path'])) {
        $relUrl = $urlParts['path'];
    } else if (isset($urlParts['query'])) {
        $relUrl = '/';
    }
    if (isset($urlParts['query'])) {
        $relUrl .= '?' . $urlParts['query'];
    }
    if (isset($urlParts['fragment'])) {
        $relUrl .= '#' . $urlParts['fragment'];
    }
    return $relUrl;
}

/**
 * Returns the path of a file that is part of the program, with a version that changes when the file does.
 * Browsers may keep these files for a year, so always use this function for them.
 *
 * @param $url string  the URL to convert, e.g., /xn_resources/widgets/index/gfx/x.gif
 * @param $addVersionParameter boolean  whether to append the version
 * @return string   the path, or the original URL if it is not for a file below /xn_resources
 */
function xg_cdn($url, $addVersionParameter = true) {
    $url = (string) $url;
    $position = strpos($url, '/xn_resources/');
    if ($position === false || strncmp($url, 'data:', 5) === 0) { return $url; }
    $path = substr($url, $position);
    return $addVersionParameter ? XG_Version::addVersionParameter($path) : $path;
}

/**
 * Cleans up the given HTML and removes Javascript.
 *
 * @param $html string  The HTML to clean
 * @return string  Valid HTML with scripts removed
 */
function xg_scrub($html) {
    $result = str_replace('[original-br]', '<br/>', str_replace("<br/>", "\n", str_replace("\n", "", Collective_Html::clean(xg_nl2br(preg_replace('/<br ?\/?>/ui', '[original-br]', $html))))));
    // Hack: The list-style:none elements appear when the scrubber encounters "(newline)" between <li> elements [Jon Aquino 2007-03-02]
    $result = preg_replace('@<li style="list-style: none">\s*</li>@u', '', $result);
    // Change <div /> to <div></div> (VID-478)  [Jon Aquino 2006-09-06]
    $result = preg_replace('@></(br|hr|img)>@u', '/>', preg_replace('@<([a-z]+) ([^>]+)/>@u', '<${1} ${2}></${1}>', $result));
    // See Web Design Group, "HTML 4 Block-Level Elements", http://htmlhelp.com/reference/html40/block.html  [Jon Aquino 2007-03-31]
    $result = trim(preg_replace('@<(/object|/embed(?![^>]*>\s*<(param|/object))|/applet|/iframe|/script|/br|/address|/blockquote|/center|/dir|/div|dl|/dl|/fieldset|/form|/h1|/h2|/h3|/h4|/h5|/h6|/hr|/isindex|/menu|/noframes|/noscript|ol|/ol|/p|/pre|table|/table|ul|/ul|/dd|/dt|/frameset|/li|/tbody|/td|/tfoot|/th|/thead|/tr)\b[^>]*>\s*@u', "$0\n", $result));
    return $result;
}

/**
 * Outputs the given message, with the time since the first call to this function.
 * Used for performance tuning.
 */
function xg_output_time($message) {
    $now = microtime(true);
    static $start;
    static $previous;
    if (! $start) {
        $start = $now;
        $previous = $start;
    }
    if (round($now - $previous, 1)) { echo ' <div style="font-size: 20px; color: black; background: yellow;">'; }
    else { echo ' <div style="font-size: 20px; color: white; background: black;">'; }
    echo ' ***** ' . $message . ' ' . number_format($now - $start, 1);
    if (round($now - $previous, 1)) { echo ' (' . number_format($now - $previous, 1) . ' since previous)'; }
    echo '</div>';
    $previous = $now;
}

/**
 * Converts a date to an expression of elapsed time, e.g., 15 seconds ago.
 *
 * @param $date string  date that strtotime can parse, e.g., Feb 15, 1977.
 * @param $showingMonth boolean  (output) whether the month is shown
 * @param $monthDayFormat string  date format for month and day; or null for the default
 * @param $monthDayFormat string  date format for month, day, and year; or null for the default
 */
function xg_elapsed_time($date, &$showingMonth = false, $monthDayFormat = NULL, $monthDayYearFormat = NULL) {
    if(!$date) return "";
    $stamp = strtotime($date);
    $diff = time() - $stamp;
    if ($diff <= 0) {
        // Workaround for NING-2053 [Jon Aquino 2006-02-22]
        return xg_text('JUST_NOW');
    } elseif ($diff < 60) {
        return xg_text('N_SECONDS_AGO', $diff);
    } elseif ($diff < 3600) {
        $minutes = floor($diff/60);
        return xg_text('N_MINUTES_AGO', $minutes);
    } elseif ($diff < 86400) {
        $hours = floor($diff/60/60);
        $minutes = floor(($diff - 60*60*$hours)/60);
        return xg_text('N_HOURS_AGO', $hours);
    } elseif ($diff < 3600*48) {
        return xg_text('1_DAY_AGO');
    } elseif (date('Y') == date('Y',$stamp)) {
        // Suppress the hour/minute display to sidestep timezone issues [Jon Aquino 2006-02-17]
        $showingMonth = true;
        if (! $monthDayFormat) { $monthDayFormat = xg_text('M_J'); }
        return date($monthDayFormat, $stamp);
    } else {
        $showingMonth = true;
        if (! $monthDayYearFormat) { $monthDayYearFormat = xg_text('M_J_Y'); }
        return date($monthDayYearFormat, $stamp);
    }
}

/**
 * Returns HTML for an anchor tag that opens the Send Message box in the Ningbar.
 *
 * @param $screenName string  Username of the person to send a message to
 * @param $friendStatus string  The relationship (contact, friend, pending, requested, groupie,
 *         blocked, or not-friend), or null if it is not known (or has not been queried, for performance)
 * @param $text string  (optional) Text for the anchor tag
 * @param $cssClass string  (optional) Alternative CSS for the link
 * @param $target string  The URL to go to after the user fills out the Compose page, or null for the current URL
 * @return string  HTML for the anchor tag
 */
function xg_send_message_link($screenName, $friendStatus, $text = null, $cssClass = null, $target = null) {
	if ($screenName === NULL || $screenName === '' || XN_Profile::current()->screenName == $screenName) { return ''; }
    if (! XG_SecurityHelper::currentUserCanSendMessageTo($screenName, $friendStatus)) { return ''; }
    if (! $target) { $target = XG_HttpHelper::currentUrl(); }
    $html = $text ? xnhtmlentities($text) : xg_html('SEND_A_MESSAGE');
    XG_App::includeFileOnce('/lib/XG_HttpHelper.php');
    W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_MessageHelper.php');
    $url = W_Cache::getWidget('profiles')->buildUrl('message', 'newFromProfile', array('screenName' => $screenName, 'target' => $target));
    $href = XN_Profile::current()->isLoggedIn() ? 'href="' . xnhtmlentities($url) . '"' : ('href="' . xnhtmlentities(XG_HttpHelper::signUpUrl($url)) . '"');
    return '<a class="'.($cssClass ? $cssClass : "sendmessage desc").'" ' . $href . '>' . $html . '</a>';
}

/**
 * Returns HTML for a button that sends a friend request, or a message
 * indicating how the person is related to you ("Is your friend", "Request sent", etc.).
 * If the current user's screenName is given, an empty string is returned.
 *
 * @param $screenName			string  The person's username
 * @param $friendStatus			string  The person's friend status ("friend", "pending", etc.)
 * @param $altClass			string  Alternative CSS class string, or null to use the default
 * @param $altRequestSentClasses	string  Alternative CSS class string, for the request sent case, overrides $altClass for this case only
 * @param $altFriendClasses		string	Alternative CSS class string, for the 'is your friend' case, overrides $altClass for this case only
 * @param $withMessage			boolean	Whether to let people write a personal message to go with the request
 * @return				string  HTML for a button or a message
 */
function xg_add_as_friend_link($screenName, $friendStatus, $altClass = null, $altRequestSentClasses = null, $altFriendClasses = null, $withMessage = false) {
    if (! User::isMember(XN_Profile::current()) || $screenName == XN_Profile::current()->screenName) { return ''; }
    $part = 'friend_' . $screenName;
    if ($friendStatus == 'friend') {
        $class = $altFriendClasses ?? $altClass ?? '';
        $html = xg_html('IS_YOUR_FRIEND');
    } elseif ($friendStatus == 'pending') {
        $class = $altRequestSentClasses ?? $altClass ?? 'friend-pending desc';
        $html = xg_html('REQUEST_SENT');
    } else {  // even if $friendStatus == 'blocked'
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
        $class = '';
        $url = W_Cache::getWidget('profiles')->buildUrl('friendrequest', 'create', array('screenName' => $screenName));
        $options = array('class' => $altClass ?? 'addfriend desc', 'back' => true, 'part' => $part);
        if ($withMessage) {
            $html = XG_ActionHelper::popupForm($url, xg_html('ADD_AS_FRIEND'), '<p><label for="friend_message">' . xg_html('PERSONAL_MESSAGE_OPTIONAL') . '</label><br><textarea class="textfield" id="friend_message" name="message" rows="4" cols="30" maxlength="'
                    . FriendRequestMessage::MAX_MESSAGE_LENGTH . '"></textarea></p>', array('submit' => xg_text('SEND_REQUEST')) + $options);
        } else {
            $html = XG_ActionHelper::button($url, xg_html('ADD_AS_FRIEND'), array('label' => xg_text('ADD_X_AS_FRIEND', xg_username(XG_Cache::profiles($screenName)))) + $options);
        }
    }
    return '<span class="' . $class . '" data-part="' . xnhtmlentities($part) . '">' . $html . '</span>';
}

/**
 *  Returns HTML for starting or stopping the e-mails about news on a content object.
 *
 *  Suitable for use in the module footer on content detail pages.
 */
function xg_follow_unfollow_links($object) {
    W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
    $isFollowed = Index_NotificationHelper::userIsFollowing($object);
    $button = XG_JoinPromptHelper::button(W_Cache::getWidget('main')->buildUrl('content', $isFollowed ? 'stopFollowing' : 'startFollowing', array('id' => $object->id)),
            xg_html($isFollowed ? 'STOP_FOLLOWING' : 'FOLLOW'), array('class' => 'desc ' . ($isFollowed ? 'follow-remove' : 'follow-add'), 'back' => true, 'part' => 'follow'));
    if ($object->type === 'Group') { return '<li data-part="follow">' . $button . '</li>'; }
    return '<p class="right" data-part="follow">' . $button . ' &#8211; ' . xg_html($isFollowed ? 'DO_NOT_EMAIL_ME_WHEN_PEOPLE_REPLY' : 'EMAIL_ME_WHEN_PEOPLE_REPLY') . '</p>';
}

/**
 * Outputs the message then throws it as an exception.
 *
 * @param $message string  the error message
 * @param $displayTrace boolean  whether to echo the stack trace
 */
function xg_echo_and_throw($message, $displayTrace = false) {
    echo $message;
    $e = new Exception($message);
    if ($displayTrace) {
        echo '<pre>' . xnhtmlentities($e->getTraceAsString()) . '</pre>';
        error_log($e->getTraceAsString());
    }
    throw $e;
}

/**
 * Outputs the Send Message, Add Friend, and View All links used on detail pages.
 *
 * @param $contributorName string  screen name of the creator of the object shown on the detail page
 * @param $viewAllLinkUrl string  URL for the View All link that appears at the end
 * @param $viewAllLinkText string  text for the View All link
 */
function xg_message_and_friend_links($contributorName, $viewAllLinkUrl, $viewAllLinkText) {
	if ($contributorName === NULL || $contributorName === '') { return ''; }
    XG_App::includeFileOnce('/lib/XG_ContactHelper.php');
    $friendStatus = XG_ContactHelper::getFriendStatusFor(XN_Profile::current()->screenName, $contributorName);
    $link = xg_send_message_link($contributorName, $friendStatus, xg_text('SEND_MESSAGE'));
    if ($link) { $links[] = $link; }
    if ($friendStatus != 'friend') { // BAZ-6327 [Jon Aquino 2008-02-28]
        $link = xg_add_as_friend_link($contributorName, $friendStatus);
        if ($link) { $links[] = $link; }
    }
    $links[] = '<a href="' . xnhtmlentities($viewAllLinkUrl) . '">' . xnhtmlentities($viewAllLinkText) . '</a>';
    return implode(' &nbsp ', (array) $links);
}

/**
 * returns a linked list of tags as HTML
 *
 * @param comma delimited string or array of tags $tags
 * @param  $url string  A url that each tag will be linked to; tag = $tag will automatically be appended to the url
 * @param $max integer  The max number of tags to return; optional, defaults to size of tag array
 * @param $showMoreLinkIfNeeded boolean  Whether to show a More link to reveal tags past the $max
 * @return string  The HTML, or an empty string if there are no tags
 */
function xg_tag_links($tags, $url, $max = null, $showMoreLinkIfNeeded = false) {
    if (is_string($tags)) { $tags = XN_Tag::parseTagString(trim($tags)); }
    if (xg_count($tags) == 0) { return ''; }
    $links = array();
    for ($i = 0; $i < xg_count($tags); $i++) {
        $links[] = '<a href="' . xnhtmlentities(XG_HttpHelper::addParameter($url,'tag',$tags[$i])) . '">' . xnhtmlentities($tags[$i]) . '</a>';
    }
    return $showMoreLinkIfNeeded ? xg_links_with_more($links, $max) : implode(', ', array_slice($links, 0, $max));
}

/**
 * Outputs hidden fields with the place on the map that is stored with a photo or video, so that it stays when the
 * form is saved. (The map of 2008 on which people chose the place no longer exists.)
 *
 * @param $latitude array  name and value of the latitude field
 * @param $longitude array  name and value of the longitude field
 * @param $zoomLevel array  name and value of the zoomLevel field
 * @param $locationType array  name of the locationType field
 */
function xg_map_it_link($args) {
    if (! is_numeric($args['latitude']['value']) || ! is_numeric($args['longitude']['value'])) { return; }
    $args['locationType']['value'] = 'latlng';
    foreach (array('latitude', 'longitude', 'zoomLevel', 'locationType') as $field) { ?>
        <input type="hidden" name="<?= xnhtmlentities($args[$field]['name']) ?>" value="<?= xnhtmlentities($args[$field]['value']) ?>">
    <?php
    }
}

/**
 * Returns HTML for the location links: one to other things from the same place, and one to a map.
 *
 * @param $lat float  the latitude
 * @param $lng float  the longitude
 * @param $zoom float  the zoom level
 * @param $location string  the location string, e.g., Hawaii
 * @param $locationUrl string  URL to go to when the user clicks the location
 * @return string  HTML, or null if the object contains no location information
 */
function xg_location_links($lat, $lng, $zoom, $location, $locationUrl) {
    $isPlaced = is_numeric($lat) && is_numeric($lng);
    $location = (string) $location;
    if (! $isPlaced && $location === '') { return null; }
    $mapUrl = $isPlaced
            ? 'https://www.openstreetmap.org/?mlat=' . (float) $lat . '&mlon=' . (float) $lng . '#map=' . max(2, min(19, (int) $zoom ?: 12)) . '/' . (float) $lat . '/' . (float) $lng
            : 'https://www.openstreetmap.org/search?query=' . rawurlencode($location);
    $attributes = 'href="' . xnhtmlentities($mapUrl) . '" target="_blank" rel="noopener nofollow"';
    if ($location === '') { return xg_html('SHOW_MAP', $attributes); }
    return xg_html('LOCATION_LINK_SHOW_MAP', '<a href="' . xnhtmlentities($locationUrl) . '">' . xnhtmlentities($location) . '</a>', $attributes);
}

/**
 * Outputs an image showing 0-5 stars.
 *
 * @param $rating float  the rating, from 0 to 5
 * @param string  HTML for the <img>
 */
function xg_rating_image($rating) {
    if (! $rating) { $rating = 0; }
    $rating = round($rating * 2) / 2;
    return '<img class="rating" src="' . xnhtmlentities(xg_cdn(W_Cache::getWidget('main')->buildResourceUrl('gfx/rating/rating' . $rating . '.gif'))) . '" alt="' . xg_html('N_OF_5_STARS', $rating) . '" />';
}

/**
 * Returns five stars for rating an object. The average that is shown nearby should be in an element with the attribute
 * data-part="rating", so that it changes, too.
 *
 * @param   $rating         integer the current rating, from 0 to 5
 * @param   $setRatingUrl   string  URL for the endpoint for changing a rating
 * @return                  string  HTML
 */
function xg_rating_widget($rating, $setRatingUrl) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= XG_ActionHelper::button($setRatingUrl, '★', array('class' => $rating >= $i - 0.5 ? 'on' : '', 'name' => 'rating', 'value' => $i, 'label' => xg_text('N_STARS_OUT_OF_M', $i, 5), 'back' => true, 'part' => 'rating'));
    }
    return '<span class="xg_stars" role="group" aria-label="' . xg_html('RATING') . '" data-part="rating">' . $html . '</span>';
}

/**
 * Returns a comma-delimited list of links. Only the first few are shown;
 * the rest are revealed when the user clicks More.
 *
 * @param $links array  the <a> elements
 * @param $visibleLinkCount integer  the maximum number of <a> elements to display initially
 * @return string  the <a> elements separated by commas, possibly followed by a More link
 */
function xg_links_with_more($links, $visibleLinkCount = 5) {
    $links = array_values((array) $links);
    $visibleLinkCount = $visibleLinkCount ?: count($links);
    if (count($links) <= $visibleLinkCount) { return implode(', ', $links); }
    // The script of the page shows a link "More…" in place of the rest; browsers without scripts show everything
    return implode(', ', array_slice($links, 0, $visibleLinkCount)) . '<span data-more="' . xg_html('MORE_ELLIPSIS') . '">, ' . implode(', ', array_slice($links, $visibleLinkCount)) . '</span>';
}

/**
 *  Quotes string to for HTML. The same as xnhtmlentities() but much shorter to write.
 *  qh stands for Quote Html.
 *
 *  @param      $str   string    Source string
 *  @return     string
 */
function qh($str) {
    return htmlentities($str, ENT_QUOTES, 'UTF-8');
}

/**
 *  Perl/Ruby-like qw operator.
 *  Samples:
 *  	qw('a b c');				// array('a','b','c');
 *  	qw('a>3 b c>2');			// array('a'=>3, 'b', 'c>2');
 *  	qw('a>some text+b','+');	// array('a'=>'some text', 'b');
 *
 *  @param      $str    	string		Source string
 *  @param		$delim		string		Delimiter for the array items. Default is space
 *  @return		array
 */
function qw($str, $delim = ' ') {
    if ($str === '') {
        return array();
    }
    $res = array();
    foreach($delim == ' ' ? preg_split('/\s+/u',trim($str)) : explode($delim,$str) as $value) {
        $v = explode('>',$value,2);
        if(count($v) == 2)
            $res[$v[0]] = $v[1];
        else
            $res[] = $v[0];
    }
    return $res;
}

/**
 *  Writes all arguments to the error.log. Strings are written as is, other data types are var_export'ed.
 *  Can be used as replacement for error_log()
 *
 *  @return     void
 */
function xg_log() {
    $str = '';
    foreach(func_get_args() as $a) {
        $d = is_string($a) ? $a : var_export($a,TRUE);
        // make the output a bit prettier
        $d = preg_replace('/=>\s*/u','=> ',$d);
        $d = preg_replace('/^(\s+)/um','$1$1',$d);
        $str .= "$d;";
    }
    error_log($str);
}

/**
 * Take a windows or unix full pathname and return the basename.
 *
 * @param string $filename the full pathname
 * @return string the basename
 */
function xg_basename($filename) {
    if (preg_match('/^[A-Za-z]:\\\/u', $filename) !== false) {
        // do windows
        $pathParts = explode('\\', $filename);
        $filename = array_pop($pathParts);
    } else {
        $filename = basename($filename);
    }
    return $filename;
}
