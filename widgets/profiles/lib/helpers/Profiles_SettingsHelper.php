<?php

/**
 * The frame of the pages on which members change their settings.
 */
class Profiles_SettingsHelper {

    /** The pages: key => (text, controller, action) */
    const PAGES = array(
        'profile' => array('PROFILE', 'settings', 'editProfileInfo'),
        'appearance' => array('APPEARANCE', 'profile', 'edit'),
        'privacy' => array('PRIVACY', 'profile', 'privacySettings'),
        'email' => array('EMAIL', 'profile', 'emailSettings'));

    /**
     * Outputs the start of a page, up to its heading.
     *
     * @param $page string  key of the page that the menu highlights
     * @param $heading string  name of the text for the heading, if it is not the name of the page
     */
    public static function start($page, $heading = null) {
        $title = $heading ?: self::PAGES[$page][0];
        $menu = '';
        foreach (self::PAGES as $key => list($text, $controller, $action)) {
            $menu .= '<li' . ($key === $page ? ' class="this"' : '') . '><a href="' . xnhtmlentities(W_Cache::getWidget('profiles')->buildUrl($controller, $action)) . '"' . ($key === $page ? ' aria-current="page"' : '') . '>'
                    . xg_html($text) . '</a></li>';
        }
        xg_header('profile', xg_text('MY_SETTINGS') . ' - ' . xg_text($title));
        echo '<div id="xg_body"><div class="xg_column xg_span-16 first-child">', xg_headline(xg_text('MY_SETTINGS')), '<div class="xg_module"><div class="xg_module_body"><ul class="page_tickers">', $menu,
                '</ul><div class="page_ticker_content"><h2>', xg_html($title), "</h2>\n";
    }

    /** Outputs the end of a page. */
    public static function end($controller) {
        echo '</div></div></div></div><div class="xg_column xg_span-4 last-child">';
        xg_sidebar($controller);
        echo '</div></div>';
        xg_footer();
    }

    /** Returns the message after saving, with a link to the member's page. */
    public static function savedMessage() {
        return '<p class="success" role="status">' . xg_html('PROFILE_SAVED_GO', 'href="' . xnhtmlentities(W_Cache::getWidget('profiles')->buildUrl('index', 'index')) . '"') . '</p>';
    }

    /**
     * Returns the buttons at the end of a form.
     *
     * @param $cancelUrl string  address of the page to go back to, or null for a page that is one of the settings itself
     */
    public static function buttons($cancelUrl = null) {
        return '<p class="buttongroup"><input type="submit" class="button button-primary" value="' . xg_html('SAVE') . '">'
                . ($cancelUrl ? ' <a class="button" href="' . xnhtmlentities($cancelUrl) . '">' . xg_html('CANCEL') . '</a>' : '') . '</p>';
    }

    /**
     * Returns a question with answers to choose from.
     *
     * @param $form XNC_Form  the present values
     * @param $name string  name of the field
     * @param $question string  name of the text of the question
     * @param $answers array  value => name of the text
     * @param $help string  an explanation, as HTML
     */
    public static function question($form, $name, $question, $answers, $help = '') {
        $html = '<fieldset><legend>' . self::plain($question) . '</legend>';
        foreach ($answers as $value => $text) { $html .= XG_FormHelper::box($form->radio($name, $value), xg_html($text)); }
        return $html . ($help === '' ? '' : "<small>$help</small>") . "</fieldset>\n";
    }

    /** Returns the text of a question; some translations contain headings. */
    public static function plain($name) {
        return trim(strip_tags(str_replace('>', '> ', xg_html($name))));
    }
}
