<?php

/**
 * Methods that assist proper production of <meta/> tags for
 * description and keywords
 *
 * @ingroup XG
 */
class XG_MetatagHelper {

    /** The Cache ID for the retrieved app metadata */
    protected static $cacheId = 'app-metadata';

    /** How long the app metadata should be cached (in seconds) */
    protected static $cacheLifetime = 3600;

    /** The app metadata, so it's only loaded once per request */
    protected static $appMetadata = null;

    /**
     * Returns the text of a page's description, as search engines show it below the title: one or two
     * sentences without markup.
     *
     * @param $html string  text or HTML
     * @return string  plain text
     */
    public static function excerpt($html) {
        $text = Collective_Text::fromHtml(mb_substr((string) $html, 0, 5000));
        // Addresses say nothing and use up the space
        $text = trim(preg_replace('@\s*\bhttps?://\S+@u', '', $text) ?? $text);
        return Collective_Text::excerpt($text, 160);
    }

    /**
     * Returns a description for the <meta> element.
     *
     * @param $text string
     * @return string  HTML
     */
    public static function forDescription($text) {
        return htmlspecialchars(self::excerpt($text), ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     *  Prepare a version of text suitable for the <meta type="keywords"/> tag
     *
     *  @param      $text   string  text or HTML
     *  @return     string  HTML
     */
    public static function forMetatags($text) {
        return htmlspecialchars(Collective_Text::excerpt(Collective_Text::fromHtml((string) $text), 500), ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Returns one or two sentences about the network: what the owner has written, or a general text.
     *
     * @return string  plain text
     */
    public static function networkDescription() {
        $own = array_filter(array(trim((string) self::appDescription()), trim((string) self::appTagline())), 'strlen');
        return $own ? self::excerpt(reset($own)) : xg_text('X_IS_A_COMMUNITY', XN_Application::load()->name);
    }

    /**
     * Get the app's description.
     *
     * @return string
     */
    public static function appDescription() {
        return W_Cache::getWidget('main')->config['description'];
    }

    /**
     * Get the app's tagline
     *
     * @return string
     */
    public static function appTagline() {
        return W_Cache::getWidget('main')->config['tagline'];
    }

    /**
     * Get the app's category. Retrieved from an in-app
     * cache until the /xn/atom/1.0/application endpoint contains
     * the appropriate information
     *
     * @return string
     */
    public static function appCategory() {
        self::loadAppMetadata();
        return self::$appMetadata['category'];
    }

    /**
     * Get the app's tags. Retrieved from an in-app
     * cache until the /xn/atom/1.0/application endpoing contains
     * the appropriate information
     *
     * @return string
     */
    public static function appTags() {
        self::loadAppMetadata();
        return self::$appMetadata['tags'];
    }

    /**
     * Flushes the in-app cache of app metadata. Should be called
     * from places such as index/admin/appProfile that potentially
     * change app metadata.
     */
    public static function flushCache() {
        self::$appMetadata = null;
    }

    /**
     * Loads the app metadata for the request duration if it's
     * not already loaded
     */
    protected static function loadAppMetadata() {
        if (is_null(self::$appMetadata)) {
            self::$appMetadata = self::appMetadata();
        }
    }

    /**
     * Retrieves the app metadata: description, tags and category.
     */
    protected static function appMetadata() {
        $app = XN_Application::load();
        return array('description' => (string) $app->description, 'tags' => (string) $app->tags, 'category' => (string) $app->category);
    }
}
