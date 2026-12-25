<?php

/**
 * Finds the texts of the program in the language of the network.
 *
 * Each language has a file with its texts: XG_MessageCatalog_<locale>.php. The owner can change texts, and add languages
 * that the program does not know ("custom" ones, based on another language). These texts are kept in the database.
 * Texts that are missing in a language appear in English.
 */
class XG_LanguageHelper {

    /** The languages for which there is a file, with their names in these languages. */
    protected static $nonCustomLocalesAndNames = array(
            'cs_CZ' => 'Čeština (Česko)',
            'de_DE' => 'Deutsch (Deutschland)',
            'en_GB' => 'English (UK)',
            'en_US' => 'English (US)',
            'es_AR' => 'Español (Argentina)',
            'es_ES' => 'Español (España)',
            'fr_CA' => 'Français (Canada)',
            'it_IT' => 'Italiano (Italia)',
            'hu_HU' => 'Magyar (Magyarország)',
            'nl_NL' => 'Nederlands (Nederland)',
            'no_NO' => 'Norsk (Norge)',
            'pl_PL' => 'Polski (Polska)',
            'pt_BR' => 'Português (Brasil)',
            'ro_RO' => 'Română (România)',
            'sk_SK' => 'Slovenčina (Slovensko)',
            'fi_FI' => 'Suomi (Suomi)',
            'sv_SE' => 'Svenska (Sverige)',
            'el_GR' => 'Ελληνικά (Ελλάδα)',
            'bg_BG' => 'Български (България)',
            'ja_JP' => '日本語 (日本)',
            'zh_CN' => '简体中文 (中国)',
            'zh_TW' => '繁體中文 (台灣)',
            'ko_KR' => '한국어 (대한민국)');

    /** Titles of features in the settings => names of their texts. "_TAB_TEXT" says that the text appears on a tab. */
    protected static $widgetTitleNames = array(
            'Blog' => 'BLOG',
            'RSS' => 'RSS',
            'OpenSocial' => 'OPENSOCIAL_TAB_TEXT',
            'Forum' => 'FORUM_TAB_TEXT',
            'Videos' => 'VIDEOS_TAB_TEXT',
            'Photos' => 'PHOTOS_TAB_TEXT',
            'Events' => 'EVENTS_TAB_TEXT',
            'Text Box' => 'TEXT_BOX',
            'Groups' => 'GROUPS_TAB_TEXT',
            'Notes' => 'NOTES_TAB_TEXT',
            'Music' => 'MUSIC',
            'Chat' => 'CHAT');

    // Languages --------------------------------------------------------------------------------------

    /**
     * Returns all languages.
     *
     * @return array  names keyed by locale, e.g., en_US => English (US)
     */
    public static function localesAndNames() {
        return self::nonCustomLocalesAndNames() + self::customLocalesAndNames();
    }

    /** Returns the languages that belong to the program, keyed by locale. */
    public static function nonCustomLocalesAndNames() {
        return self::$nonCustomLocalesAndNames;
    }

    /** Returns the languages that the owner has added, keyed by locale, e.g., custom_108442 => Kyrgyz (Cyrillic). */
    public static function customLocalesAndNames() {
        return array_map(static function ($metadata) { return $metadata['name']; }, self::customLocaleMetadata());
    }

    /**
     * Returns the languages that the owner has added.
     *
     * @return array  locale => array(name, baseLocale, code)
     */
    protected static function customLocaleMetadata() {
        $metadata = json_decode((string) W_Cache::getWidget('main')->config['customLocales'], true);
        $locales = array();
        foreach (is_array($metadata) ? $metadata : array() as $locale => $values) {
            if (is_string($values)) { $values = array('name' => $values); } // the format of the oldest networks
            $locales[$locale] = $values + array('name' => $locale, 'baseLocale' => 'en_US', 'code' => '');
        }
        return $locales;
    }

    private static function setCustomLocaleMetadata($metadata) {
        W_Cache::getWidget('main')->config['customLocales'] = json_encode($metadata, JSON_UNESCAPED_UNICODE);
        W_Cache::getWidget('main')->saveConfig();
    }

    /**
     * Adds a language.
     *
     * @param $name string  its name, e.g., Türkçe
     * @param $baseLocale string  the language for texts that have not been translated yet, e.g., fr_CA
     * @param $code string  its code for browsers and search engines, e.g., tr or pt-PT
     * @return string  the new locale
     */
    public static function addCustomLocale($name, $baseLocale = 'en_US', $code = '') {
        $metadata = self::customLocaleMetadata();
        do { $locale = 'custom_' . random_int(100000, 999999); } while (isset($metadata[$locale]));
        $metadata[$locale] = array('name' => $name, 'baseLocale' => isset(self::$nonCustomLocalesAndNames[$baseLocale]) ? $baseLocale : 'en_US', 'code' => $code);
        self::setCustomLocaleMetadata($metadata);
        return $locale;
    }

    /** Removes a language that the owner has added, with its texts. */
    public static function removeCustomLocale($locale) {
        $metadata = self::customLocaleMetadata();
        if (! isset($metadata[$locale])) { throw new Exception('Not a language that was added: ' . $locale); }
        if ($locale === XG_LOCALE) { self::setCurrentLocale($metadata[$locale]['baseLocale']); }
        unset($metadata[$locale]);
        self::setCustomLocaleMetadata($metadata);
        self::saveCustomTexts($locale, array());
    }

    /** Returns whether the language has been added by the owner. */
    public static function isCustomLocale($locale) {
        return strncmp((string) $locale, 'custom_', 7) === 0;
    }

    /** Returns the locale whose texts fill the gaps: the locale itself if it belongs to the program. */
    public static function baseLocale($locale) {
        return self::isCustomLocale($locale) ? (self::customLocaleMetadata()[$locale]['baseLocale'] ?? 'en_US') : $locale;
    }

    /** Returns the name of a language, e.g., Français (Canada); null if there is no such language. */
    public static function name($locale) {
        return self::localesAndNames()[$locale] ?? null;
    }

    /**
     * Returns the code of a language for browsers and search engines (BCP 47), e.g., fr-CA.
     *
     * @param $locale string  the locale; null for the language of the network
     */
    public static function code($locale = null) {
        $locale = $locale === null ? XG_LOCALE : $locale;
        $code = self::isCustomLocale($locale) ? (self::customLocaleMetadata()[$locale]['code'] ?? '') : '';
        return $code !== '' ? $code : str_replace('_', '-', self::baseLocale($locale));
    }

    /** Returns "rtl" if the language is written from right to left, otherwise "ltr". */
    public static function direction($locale = null) {
        return preg_match('/^(ar|arc|ckb|dv|fa|ha-arab|he|khw|ks|ps|sd|ug|ur|yi)\b/i', self::code($locale)) ? 'rtl' : 'ltr';
    }

    /**
     * Sets the language of the network.
     * Note that this does not change the value of XG_LOCALE.
     */
    public static function setCurrentLocale($locale) {
        W_Cache::getWidget('main')->config['locale'] = $locale;
        self::textsHaveChanged();
    }

    /** Empties the caches, and makes browsers load the texts again that are part of scripts. */
    private static function textsHaveChanged() {
        $config =& W_Cache::getWidget('main')->config;
        $config['languageVersion'] = (int) $config['languageVersion'] + 1;
        W_Cache::getWidget('main')->saveConfig();
        NF_Controller::invalidateCache(NF::INVALIDATE_ALL);
    }

    /** Sets the constant XG_LOCALE to the language of the network. */
    public static function setXgLocale() {
        $locale = (string) W_Cache::getWidget('main')->config['locale'];
        define('XG_LOCALE', isset(self::localesAndNames()[$locale]) ? $locale : 'en_US');
    }

    /** Array of popular countries for a user to select. */
    public static function popularCountryCodes() {
        return array('US', 'GB', 'FR', 'DE');
    }

    // Texts ------------------------------------------------------------------------------------------

    /** @var array  locale => texts that the owner has changed or added */
    private static $customTexts = array();

    /**
     * Returns the texts that the owner has changed or added.
     *
     * @return array  name => text, or array(number or "n" => text) if the text depends on a number
     */
    public static function customTexts($locale) {
        if (! isset(self::$customTexts[$locale])) {
            $texts = json_decode((string) Collective_Settings::text('language.' . $locale), true);
            self::$customTexts[$locale] = is_array($texts) ? $texts : array();
        }
        return self::$customTexts[$locale];
    }

    /** Saves the texts that the owner has changed or added; see customTexts(). */
    public static function saveCustomTexts($locale, $texts) {
        Collective_Settings::setText('language.' . $locale, $texts ? json_encode($texts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null);
        self::$customTexts[$locale] = $texts;
        self::textsHaveChanged();
    }

    /**
     * Returns all texts of a language that belongs to the program, as they are in its file.
     *
     * @return array  see customTexts()
     */
    public static function texts($locale) {
        $class = self::catalog($locale);
        $class::text(array('')); // fills the variable below
        $numbers = (new ReflectionMethod($class, 'text'))->getStaticVariables()['a'];
        return $numbers + (new ReflectionClass($class))->getStaticPropertyValue('messages');
    }

    /** Loads the texts of a language that belongs to the program, and returns the name of the class. */
    private static function catalog($locale) {
        $class = 'XG_MessageCatalog_' . $locale;
        if (! class_exists($class, false)) { XG_App::includeFileOnce("/lib/$class.php"); }
        return $class;
    }

    /**
     * Returns a localized version of a string. The first argument is the message name, e.g., 'ADD_A_PHOTO'.
     * Subsequent arguments are substitution values (if the message contains sprintf format elements).
     *
     * @param $args array the message name, plus optional substitution values
     * @return string the localized string
     * @see xg_html()
     */
    public static function text($args) {
        // Add dummy substitution values to prevent extra %s's from failing [Jon Aquino 2007-09-07]
        $args[] = $args[] = '';
        $name = $args[0];
        $custom = self::customTexts(XG_LOCALE)[$name] ?? null;
        if (is_array($custom)) { $custom = $custom[is_scalar($args[1]) ? (string) $args[1] : ''] ?? $custom['n'] ?? null; }
        if ($custom !== null) {
            try { return sprintf($custom, ...array_slice($args, 1)); } catch (ValueError $e) { /* see below */ } catch (ArgumentCountError $e) { /* the original text is better than none */ }
        }
        $locale = self::baseLocale(XG_LOCALE);
        $text = self::catalog($locale)::text($args);
        return $text !== $name || $locale === 'en_US' ? $text : self::catalog('en_US')::text($args);
    }

    /**
     * Returns a localized version of a number. The first argument is the number, and the second a bool
     * to indicate whether its needs the decimal point or not.  For fr_CA: 25 000,00 | de_DE: 25.000,00
     * default: 25,000.00
     *
     * @param $number number to be
     * @param $decimal bool to indicate a decimal number or not, default is false
     * @return string the localized number
     */
    public static function number($number, $decimal = false) {
        $format = self::getNumberFormat();
        return number_format((float) $number, $decimal ? 2 : 0, $format['decimal'], $format['thousand']);
    }

    /**
     * Returns how numbers are written.
     *
     * @return array  thousand (separator of thousands), decimal (decimal point)
     */
    public static function getNumberFormat() {
        $language = substr(self::code(), 0, 2);
        return array(
                'thousand' => in_array($language, array('de', 'el', 'es', 'it', 'nl', 'pt', 'ro', 'da', 'tr', 'id', 'hr', 'sl', 'sr', 'vi'), true) ? '.'
                        : (in_array($language, array('bg', 'cs', 'fi', 'fr', 'hu', 'no', 'nb', 'nn', 'pl', 'sk', 'sv', 'ru', 'uk', 'et', 'lv', 'lt'), true) ? "\u{A0}" : ','),
                'decimal' => in_array($language, array('en', 'ja', 'ko', 'zh', 'he', 'th', 'hi'), true) ? '.' : ',');
    }

    /**
     * If the given title is the default English title of a feature, translates it into the language of the network.
     *
     * @param $widgetTitle string  The title of the widget
     * @return string  A translated title if the title is the English default; otherwise, the title unchanged
     */
    public static function translateDefaultWidgetTitle($widgetTitle) {
        $name = self::$widgetTitleNames[$widgetTitle] ?? null;
        return $name === null ? $widgetTitle : self::text(array($name));
    }
}
