<?php

/**
 * Useful functions for working with <embed> embeddables.
 */
class XG_EmbeddableHelper {

    /** Width of the small slideshow, in pixels */
    const SMALL_SLIDESHOW_WIDTH = 160;

    /** Height of the small slideshow, in pixels */
    const SMALL_SLIDESHOW_HEIGHT = 148;

    /** Width of the large slideshow, in pixels */
    const LARGE_SLIDESHOW_WIDTH = 425;

    /** Height of the large slideshow, in pixels */
    const LARGE_SLIDESHOW_HEIGHT = 346;

    /** The default width in pixels for uploaded videos */
    const VIDEO_WIDTH = 448;

    /** The default height in pixels for uploaded videos */
    const VIDEO_HEIGHT = 336;

    /** The height in pixels of the internal video player controls bar*/
    const VIDEO_PLAYER_CONTROLS_HEIGHT_INTERNAL = 24;

    /** The height in pixels of the external video player controls bar*/
    const VIDEO_PLAYER_CONTROLS_HEIGHT_EXTERNAL = 28;

    /** Width of the video player when embedded on another website */
    const EXTERNAL_VIDEO_PLAYER_WIDTH = 448;

    /** Height of the video player when embedded on another website */
    const EXTERNAL_VIDEO_PLAYER_HEIGHT = 364;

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
     * Returns the URL for the badge and player background image. It must be large
     * enough to cover the various embeddables, because Flash does not have a way to tile
     * images without re-requesting the image for each tile (inefficient).
     *
     * @return the URL, or null if no background image has been specified
     */
    public static function getBackgroundImageUrl() {
        return W_Cache::getWidget('main')->privateConfig['embeds_backgroundImageUrl'];
    }

    /**
     * Returns the URL of the original (untiled) badge and player background image
     */
    public static function getBackgroundOriginalImageUrl() {
        //  If there's no original image URL, return the potentially processed one
        $url = W_Cache::getWidget('main')->privateConfig['embeds_backgroundOriginalImageUrl'];
        if (!$url) {
            return W_Cache::getWidget('main')->privateConfig['embeds_backgroundImageUrl'];
        }
        return $url;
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
     * Returns the font families to use for the network name (if a network logo is not given).
     *
     * @return the list of font families e.g., '"Helvetica Neue", Arial, Helvetica, sans-serif'
     */
    public static function getNetworkNameFontFamily() {
        $widget = W_Cache::getWidget('main');
        if (array_key_exists('headingFont', (array) $widget->config)) {
            return $widget->config['headingFont'];
        } else {
            $widget->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
            $defaults = array();
            $imagePaths = array();
            Index_AppearanceHelper::getAppearanceSettings(NULL, $defaults, $imagePaths);
            return $defaults['headingFont'];
        }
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
     * Returns the unscaled width of the badge logo.
     *
     * @return the width, or any value if no logo has been specified
     */
    public static function getBadgeLogoWidth() {
        $badgeLogoUrl = W_Cache::getWidget('main')->privateConfig['embeds_badgeLogoImageUrl'];
        if (preg_match('@\Wwidth=(\d+)@u', $badgeLogoUrl, $matches)) {
            return $matches[1];
        } else {
            return NULL;
        }
    }

    /**
     * Returns the unscaled height of the badge logo.
     *
     * @return the height, or any value if no logo has been specified
     */
    public static function getBadgeLogoHeight() {
        $badgeLogoUrl = W_Cache::getWidget('main')->privateConfig['embeds_badgeLogoImageUrl'];
        if (preg_match('@\Wheight=(\d+)@u', $badgeLogoUrl, $matches)) {
            return $matches[1];
        } else {
            return NULL;
        }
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
     * Returns the unscaled width of the player logo.
     *
     * @return the width, or any value if no logo has been specified
     */
    public static function getPlayerLogoWidth() {
        $playerLogoUrl = W_Cache::getWidget('main')->privateConfig['embeds_playerLogoImageUrl'];
        if (preg_match('@\Wwidth=(\d+)@u', $playerLogoUrl, $matches)) {
            return $matches[1];
        } else {
            return NULL;
        }
    }

    /**
     * Returns the unscaled height of the player logo.
     *
     * @return the height, or any value if no logo has been specified
     */
    public static function getPlayerLogoHeight() {
        $playerLogoUrl = W_Cache::getWidget('main')->privateConfig['embeds_playerLogoImageUrl'];
        if (preg_match('@\Wheight=(\d+)@u', $playerLogoUrl, $matches)) {
            return $matches[1];
        } else {
            return NULL;
        }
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
     * 		embeds_backgroundOriginalImageUrl
     * 		embeds_badgeLogoImageUrl
     * 		embeds_playerLogoImageUrl
     * 		embeds_displayNameInPlayer
     * 		embeds_networkNameColor
     */
    public static function setEmbedCustomization($settings) {
        $widget = W_Cache::getWidget('main');
        $options = array('embeds_backgroundColor', 'embeds_backgroundImageUrl',
                'embeds_badgeLogoImageUrl', 'embeds_playerLogoImageUrl',
                'embeds_displayNameInPlayer', 'embeds_networkNameColor',
                'embeds_backgroundOriginalImageUrl');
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
