<?php

/**
 * Badges and players that members and visitors can put on other websites.
 *
 * What they copy is the code of a frame, which shows a small page of this network. Its colors and logos are chosen by
 * the owner; the addresses of the previews contain settings that have not been saved yet.
 */
class XG_EmbeddableHelper {

    /** Sizes of the players: label => width and height in CSS pixels. */
    public static function sizes() {
        return array('large' => array(560, 470), 'medium' => array(400, 350), 'small' => array(280, 260));
    }

    /**
     * Returns the HTML of a frame that shows a badge or player.
     *
     * @param $url string  the page to show
     * @param $title string  plain text that says what it is, for people who cannot see it
     * @param $width integer|string  in CSS pixels, or 100%
     * @param $height integer  in CSS pixels
     */
    public static function frame($url, $title, $width, $height) {
        if (XG_App::appIsPrivate()) { $url = XG_HttpHelper::addParameter($url, 'x', self::accessCode()); }
        return '<iframe src="' . xnhtmlentities(xg_absolute_url($url)) . '" title="' . xnhtmlentities($title) . '" width="' . xnhtmlentities($width) . '" height="' . (int) $height
                . '" style="border:0;max-width:100%" loading="lazy" allow="autoplay; fullscreen" allowfullscreen></iframe>';
    }

    /**
     * Returns the code that people copy: the frame, with a link to the network below it.
     *
     * @param $linkUrl string  address of a page with more of the same kind
     * @param $linkHtml string  its label
     */
    public static function code($url, $title, $width, $height, $linkUrl, $linkHtml) {
        return self::frame($url, $title, $width, $height) . '<br><small><a href="' . xnhtmlentities(xg_absolute_url($linkUrl)) . '">' . $linkHtml . '</a></small>';
    }

    /**
     * Returns the box with the code of a badge or player, for a page of the network.
     *
     * @param $code string  see code()
     * @param $isOpen boolean  whether the code is visible from the start, or appears after a click
     */
    public static function codeField($code, $isOpen = false) {
        static $number = 0;
        $id = 'xg_code_' . ++$number . substr(md5($code), 0, 6);
        $field = '<span class="xg_code"><textarea id="' . $id . '" rows="3" readonly aria-label="' . xg_html('HTML_EMBED_CODE') . '">' . xnhtmlentities($code) . '</textarea>'
                . '<button type="button" class="button" data-copy="' . $id . '" data-copied="' . xg_html('COPIED') . '">' . xg_html('COPY') . '</button></span>';
        return $isOpen ? $field : '<details class="xg_code_box"><summary class="desc embed">' . xg_html('GET_EMBED_CODE') . '</summary>' . $field . '</details>';
    }

    /** Returns the code with which people who are not members see the badges and players of a private network. */
    public static function accessCode() {
        return Collective_Crypto::sign('frames', 'embeddable');
    }

    /**
     * Whether the page inside a frame may show content of the network.
     *
     * @param $parameters array  the parameters of its address; x - access code
     */
    public static function isAllowed($parameters) {
        return ! XG_App::appIsPrivate() || Collective_Crypto::verify('frames', 'embeddable', is_string($parameters['x'] ?? null) ? $parameters['x'] : '');
    }

    // Badges ---------------------------------------------------------------------------------------

    /**
     * Returns the badge that says that somebody is a member of the network.
     *
     * @param $screenName string  the member
     * @param $text string  replaces "I'm a member of"
     * @param $options array  see brandLabel()
     * @return string  HTML
     */
    public static function memberBadge($screenName, $text = null, $options = array()) {
        $profile = XG_Cache::profiles($screenName);
        $text = mb_strlen(trim((string) $text)) ? mb_substr(trim($text), 0, 100) : xg_text('IM_A_MEMBER_OF');
        return '<a class="xg_badge" href="' . xnhtmlentities(xg_absolute_url(User::quickProfileUrl($screenName))) . '"><img src="' . xnhtmlentities(XG_UserHelper::getThumbnailUrl($profile, 96, 96)) . '" width="48" height="48" alt="' . xnhtmlentities(xg_username($screenName)) . '">'
                . '<span><small>' . xnhtmlentities($text) . '</small>' . self::brandLabel($options) . '</span></a>';
    }

    /**
     * Returns the badge of the network.
     *
     * @param $isLarge boolean  whether to show pictures of its members, too
     * @param $options array  see brandLabel()
     * @return string  HTML
     */
    public static function networkBadge($isLarge, $options = array()) {
        $people = User::find(array(), 0, 8, 'createdDate', 'desc', true);
        $icon = Collective_Seo::iconUrl(96);
        $html = '<a class="xg_badge" href="' . xnhtmlentities(xg_absolute_url('/')) . '">' . ($icon ? '<img src="' . xnhtmlentities($icon) . '" width="48" height="48" alt="">' : '')
                . '<span>' . self::brandLabel($options) . '<small>' . xg_html('N_MEMBERS', $people['numUsers']) . '</small></span></a>';
        if ($isLarge) {
            $html .= '<ul class="xg_badge_people">';
            foreach (XG_Cache::profiles(array_map(function ($user) { return $user->title; }, $people['users'])) as $profile) {
                $html .= '<li><a href="' . xnhtmlentities(xg_absolute_url(User::quickProfileUrl($profile->screenName))) . '"><img src="' . xnhtmlentities(XG_UserHelper::getThumbnailUrl($profile, 96, 96)) . '" width="48" height="48" alt="' . xnhtmlentities(xg_username($profile)) . '" loading="lazy"></a></li>';
            }
            $html .= '</ul>';
        }
        return $html;
    }

    /**
     * Returns the name or logo of the network as badges show it.
     *
     * @param $options array  settings that replace those of the owner in a preview: logo - address of a picture; brand - logo or name
     */
    private static function brandLabel($options) {
        $logo = array_key_exists('logo', $options) ? self::ownFile($options['logo']) : self::getBadgeLogoUrl();
        $name = xnhtmlentities(XN_Application::load()->name);
        return '<strong>' . ($logo && ($options['brand'] ?? 'logo') == 'logo' ? '<img src="' . xnhtmlentities($logo) . '" alt="' . $name . '">' : $name) . '</strong>';
    }

    /** Returns a badge for a page of the network itself, with the colors that the owner has chosen. */
    public static function card($badge) {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        $background = self::color(self::getBackgroundColor());
        return '<div class="xg_badge_card" style="background-color:#' . $background . ';color:' . Index_AppearanceHelper::textColorOn($background) . ';--xg-badge-name:#' . self::color(self::getNetworkNameColor(), 'EEEEEE') . '">' . $badge . '</div>';
    }

    // The page inside the frame --------------------------------------------------------------------

    /**
     * Starts a page that is shown inside a frame, possibly on another website.
     *
     * @param $title string  plain text
     * @param $options array  settings that replace those of the owner in a preview: bgColor, bgImage, fgColor, logo; class - CSS class of the body
     */
    public static function startPage($title, $options = array()) {
        // Unlike all other pages, these may be shown by every website
        header("Content-Security-Policy: frame-ancestors *; base-uri 'self'; object-src 'none'");
        header_remove('X-Frame-Options');
        header('X-Robots-Tag: noindex');
        $background = self::color($options['bgColor'] ?? null, self::getBackgroundColor(), '3F484B');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        $image = array_key_exists('bgImage', $options) ? self::ownFile($options['bgImage']) : self::getBackgroundImageUrl(); ?>
<!DOCTYPE html>
<html lang="<?= xnhtmlentities(str_replace('_', '-', XG_LOCALE)) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= xnhtmlentities($title) ?></title>
<base target="_blank">
<style>
*{box-sizing:border-box}
html,body{height:100%;margin:0}
body{display:flex;flex-direction:column;overflow:hidden;background:#<?= $background ?><?= $image ? ' url(' . xnhtmlentities(str_replace(array('(', ')', '"', "'", '\\'), array('%28', '%29', '%22', '%27', '%5C'), $image)) . ') center/cover' : '' ?>;color:<?= Index_AppearanceHelper::textColorOn($background) ?>;font:14px/1.4 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;--xg-link:currentColor}
a{color:inherit}
img{max-width:100%}
.xg_frame_head{display:flex;align-items:center;gap:8px;flex:none;margin:0;padding:7px 10px;font-weight:600}
.xg_frame_head a{overflow:hidden;color:#<?= self::color($options['fgColor'] ?? null, self::getNetworkNameColor(), 'EEEEEE') ?>;text-decoration:none;text-overflow:ellipsis;white-space:nowrap}
.xg_frame_head img{display:block;max-height:30px;width:auto}
.xg_frame_body{flex:1 1 0;min-height:0;overflow:auto}
.xg_empty{padding:20px;text-align:center}
.xg_slideshow{display:flex;flex-direction:column;height:100%;border-radius:0;background:none;color:inherit}
.xg_slideshow ol{flex:1 1 0;min-height:0}
.xg_slideshow li{display:flex;flex-direction:column;height:100%}
.xg_slideshow li>a{flex:1 1 0;min-height:0}
.xg_slideshow li img{height:100%;aspect-ratio:auto}
.xg_slideshow li p a,.xg_slideshow li p small{color:inherit!important}
.xg_player ol{max-height:none}
.xg_video,.collective_embed{height:100%!important;aspect-ratio:auto!important;border-radius:0}
body{--xg-badge-name:#<?= self::color($options['fgColor'] ?? null, self::getNetworkNameColor(), 'EEEEEE') ?>}
</style>
<link rel="stylesheet" href="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/shared/css/players.css')) ?>">
<script src="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/shared/js/players.js')) ?>" defer></script>
<script src="<?= xnhtmlentities(xg_cdn('/xn_resources/widgets/shared/js/page.js')) ?>" defer></script>
</head>
<body class="<?= xnhtmlentities($options['class'] ?? '') ?>">
<?php
    }

    /** Ends a page that has been started with startPage(). */
    public static function endPage() {
        echo '</body></html>';
    }

    /**
     * Returns the line with the name or logo of the network above a player, as the owner has chosen.
     *
     * @param $options array  see startPage(); brand - logo, name or none
     */
    public static function brand($options = array()) {
        $logo = array_key_exists('logo', $options) ? self::ownFile($options['logo']) : self::getPlayerLogoUrl();
        $brand = $options['brand'] ?? self::getPlayerBrandFormat();
        if ($brand == 'none') { return ''; }
        $name = xnhtmlentities(XN_Application::load()->name);
        return '<p class="xg_frame_head"><a href="' . xnhtmlentities(xg_absolute_url('/')) . '">' . ($brand == 'logo' && $logo ? '<img src="' . xnhtmlentities($logo) . '" alt="' . $name . '">' : $name) . '</a></p>';
    }

    /** Returns the first valid color, as six hexadecimal digits. */
    private static function color(...$colors) {
        foreach ($colors as $color) {
            $color = ltrim(trim((string) $color), '#');
            if (preg_match('/^[0-9a-f]{3}$/i', $color)) { $color = preg_replace('/./', '$0$0', $color); }
            if (preg_match('/^[0-9a-f]{6}$/i', $color)) { return $color; }
        }
        return '3F484B';
    }

    /** Returns the address if it is that of a file of this network. A preview may not show pictures of other websites. */
    public static function ownFile($url) {
        $path = preg_replace('@^' . preg_quote(xg_origin(), '@') . '(?=/)@', '', (string) $url);
        return preg_match('@^/files/[\w./-]+(?:\?[\w=&%.-]*)?$@', $path) ? $path : null;
    }

    // Settings of the owner ------------------------------------------------------------------------

    /**
     * Returns the color to use for the badge and player background.
     *
     * @return the RGB color, e.g., "AA0000"
     */
    public static function getBackgroundColor() {
        $mainWidget = W_Cache::getWidget('main');
        if (!mb_strlen($mainWidget->privateConfig['embeds_backgroundColor'])) {
            XG_Version::createBadgeAndPlayerConfig();
        }
        return $mainWidget->privateConfig['embeds_backgroundColor'];
    }

    /**
     * Returns the URL for the badge and player background image.
     *
     * @return the URL, or null if no background image has been specified
     */
    public static function getBackgroundImageUrl() {
        return W_Cache::getWidget('main')->privateConfig['embeds_backgroundImageUrl'];
    }

    /**
     * Returns the color to use for the network name (if a network logo is not given).
     *
     * @return the RGB color, e.g., "0000AA"
     */
    public static function getNetworkNameColor() {
        return W_Cache::getWidget('main')->privateConfig['embeds_networkNameColor'];
    }

    /**
     * Returns the URL for the (unscaled) badge logo.
     *
     * @return the URL, or null if no logo has been specified
     */
    public static function getBadgeLogoUrl() {
        return W_Cache::getWidget('main')->privateConfig['embeds_badgeLogoImageUrl'];
    }

    /**
     * Returns the URL for the (unscaled) player logo.
     *
     * @return the URL, or null if no logo has been specified
     */
    public static function getPlayerLogoUrl() {
        return W_Cache::getWidget('main')->privateConfig['embeds_playerLogoImageUrl'];
    }

    /**
     * Returns the kind of watermark that players should display
     *
     * @return  logo (image watermark), name (text watermark), or none (no watermark)
     */
    public static function getPlayerBrandFormat() {
        return self::getPlayerLogoUrl() ? 'logo' : (self::displayNameInPlayer() ? 'name': 'none');
    }

    /**
     * Should players display the network name?
     *
     * @return boolean
     */
    private static function displayNameInPlayer() {
        return (W_Cache::getWidget('main')->privateConfig['embeds_displayNameInPlayer'] ? TRUE : FALSE);
    }

    /**
     * Set customization settings for embeds and badges.
     *
     * @param $settings array - An array with any of the following keys:
     * 		embeds_backgroundColor
     * 		embeds_backgroundImageUrl
     * 		embeds_badgeLogoImageUrl
     * 		embeds_playerLogoImageUrl
     * 		embeds_displayNameInPlayer
     * 		embeds_networkNameColor
     */
    public static function setEmbedCustomization($settings) {
        $widget = W_Cache::getWidget('main');
        $options = array('embeds_backgroundColor', 'embeds_backgroundImageUrl',
                'embeds_badgeLogoImageUrl', 'embeds_playerLogoImageUrl',
                'embeds_displayNameInPlayer', 'embeds_networkNameColor');
        foreach ($options as $name) {
            if (isset($settings[$name])) {
                $widget->privateConfig[$name] = $settings[$name];
            }
        }
        $widget->saveConfig();

        // invalidate admin sidebar cache
        XG_App::includeFileOnce('/lib/XG_LayoutHelper.php');
        XG_LayoutHelper::invalidateAdminSidebarCache();
    }
}
