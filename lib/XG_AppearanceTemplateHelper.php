<?php
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
XG_App::includeFileOnce('/lib/XG_HtmlLayoutHelper.php');

/**
 * The form for the appearance of the network, and of the page of a member.
 *
 * Without scripts, a click on a theme saves it. With scripts, it fills in the fields, and the preview shows every change at once.
 */
class XG_AppearanceTemplateHelper {

    /** Fields of the form: title of the group => (setting => title) */
    private static $colors = array(
        'TEXT_AND_BACKGROUND' => array('moduleBodyTextColor' => 'TEXT_COLOR', 'siteLinkColor' => 'LINK_COLOR', 'pageBgColor' => 'PAGE_BACKGROUND', 'siteBgColor' => 'SIDES'),
        'HEADER' => array('headBgColor' => 'HEADER_BACKGROUND', 'pageHeaderTextColor' => 'NETWORK_NAME', 'ningbarColor' => 'TOP_BAR'),
        'HEADINGS_OF_BOXES' => array('moduleHeadBgColor' => 'SUBHEADER_BACKGROUND', 'moduleHeadTextColor' => 'SUBHEADER_COLOR'));

    private static $pictures = array('headBgImage' => 'HEADER_BACKGROUND', 'siteBgImage' => 'SIDES', 'pageBgImage' => 'PAGE_BACKGROUND');

    /**
     * Returns the fields of the form, and the preview.
     *
     * @param $user User  the member whose page is changed; null for the network
     * @param $buttonsHtml string  the buttons at the end
     * @param $url string  the address that receives the form
     * @return string  HTML
     */
    public static function form($user, $buttonsHtml, $url) {
        $values = Index_AppearanceHelper::settings($user);
        $field = array('Index_ManageHelper', 'field');
        $html = '<form id="xg_appearance" class="xg_appearance" method="post" enctype="multipart/form-data" action="' . xnhtmlentities($url) . '"><div>'
                . '<input type="hidden" name="base" value=""><button type="submit" hidden></button>'
                . '<h2>' . xg_html('FIRST_CHOOSE_THEME') . '</h2>' . self::themes()
                . '<h2>' . xg_html('MAKE_UNIQUELY_YOURS') . '</h2>';
        if (! $user) {
            $html .= '<section class="xg_section">' . $field('logoImage', xg_text('ADD_A_LOGO'), XG_FileHelper::pictureField('logoImage', $values['logoImage'], true), xg_html('THIS_IMAGE_WILL_REPLACE')) . '</section>';
        }
        foreach (self::$colors as $title => $names) {
            $html .= '<fieldset class="xg_section"><legend>' . xg_html($title) . '</legend><div class="xg_colors">';
            foreach ($names as $name => $label) {
                $html .= '<label><input type="color" name="' . $name . '" value="#' . $values[$name] . '"> <span>' . xg_html($label) . '<small data-hint="' . $name . '"></small></span></label>';
            }
            $html .= '</div></fieldset>';
        }
        $fonts = array();
        foreach (Index_AppearanceHelper::FONTS as $name => $css) { $fonts[$name] = xg_text('FONT_' . strtoupper($name)); }
        $html .= '<fieldset class="xg_section"><legend>' . xg_html('FONTS') . '</legend><div class="xg_fields">'
                . $field('headingFont', xg_text('HEADING_FONT'), '<select id="headingFont" name="headingFont">' . Index_ManageHelper::options($fonts, $values['headingFont']) . '</select>')
                . $field('textFont', xg_text('BODY_FONT'), '<select id="textFont" name="textFont">' . Index_ManageHelper::options($fonts, $values['textFont']) . '</select>')
                . $field('fontSize', xg_text('FONT_SIZE'), '<select id="fontSize" name="fontSize">' . Index_ManageHelper::options(array('small' => xg_text('FONT_SIZE_SMALL'),
                        'normal' => xg_text('FONT_SIZE_DEFAULT'), 'large' => xg_text('FONT_SIZE_LARGE')), $values['fontSize']) . '</select>') . '</div></fieldset>';

        $fits = array('cover' => xg_text('FILL_THE_SPACE'), 'no-repeat' => xg_text('DONT_REPEAT_IMAGE'), 'repeat' => xg_text('TILE_IMAGE'), 'repeat-x' => xg_text('REPEAT_HORIZONTALLY'), 'repeat-y' => xg_text('REPEAT_VERTICALLY'));
        $html .= '<details class="xg_section xg_more"' . (array_filter(array_intersect_key($values, self::$pictures)) ? ' open' : '') . '><summary>' . xg_html('BACKGROUND_PICTURES') . '</summary>';
        foreach (self::$pictures as $name => $label) {
            $html .= '<div class="xg_fields">' . $field($name, xg_text($label), XG_FileHelper::pictureField($name, $values[$name], true))
                    . $field($name . '_repeat', xg_text('SIZE_OF_PICTURE'), '<select id="' . $name . '_repeat" name="' . $name . '_repeat">' . Index_ManageHelper::options($fits, $values[$name . '_repeat']) . '</select>') . '</div>';
        }
        $html .= '</details><section class="xg_section">' . Index_ManageHelper::check('darkMode', $values['darkMode'] === 'Y', xg_text('DARK_VERSION'), xg_html('DARK_VERSION_ABOUT')) . '</section>'
                . '<details class="xg_section xg_more"' . ($values['customCss'] === '' ? '' : ' open') . '><summary>' . xg_html('ADVANCED') . '</summary>'
                . $field('customCss', xg_text('CUSTOM_CSS'), '<textarea id="customCss" name="customCss" class="code" rows="12" spellcheck="false">' . xnhtmlentities($values['customCss']) . '</textarea>', xg_html('CSS_STYLES_WILL_OVERRIDE'))
                . '</details>' . $buttonsHtml . '</div>';

        XG_HtmlLayoutHelper::addScript('/xn_resources/widgets/index/js/appearance.js');
        XG_HtmlLayoutHelper::addData('xg_appearance_data', array('themes' => Index_AppearanceHelper::themes(), 'pictures' => array_intersect_key($values, self::$pictures),
                'settings' => array_map(function ($setting) { return array_slice($setting, 0, 2); }, Index_AppearanceHelper::SETTINGS),
                'font' => Index_AppearanceHelper::FONTS, 'size' => Index_AppearanceHelper::SIZES, 'fit' => Index_AppearanceHelper::FITS,
                'readable' => Index_AppearanceHelper::READABLE, 'hint' => xg_text('HARD_TO_READ')));
        return $html . '<div class="xg_preview" aria-hidden="true"><p>' . xg_html('PREVIEW') . '</p><div><iframe tabindex="-1" loading="lazy" src="'
                . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('appearance', 'preview', $user ? array('user' => $user->title) : null)) . '"></iframe></div></div></form>';
    }

    /** Returns the themes as small drawings. */
    private static function themes() {
        $html = '<ul class="xg_themes">';
        foreach (Index_AppearanceHelper::themes() as $name => $theme) {
            $colors = '';
            foreach (array('bar' => 'ningbarColor', 'head' => 'headBgColor', 'name' => 'pageHeaderTextColor', 'side' => 'siteBgColor', 'page' => 'pageBgColor', 'text' => 'moduleBodyTextColor',
                    'link' => 'siteLinkColor', 'box' => 'moduleHeadBgColor') as $variable => $setting) { $colors .= "--$variable:#$theme[$setting];"; }
            $picture = $theme['headBgImage'] === '' ? '' : ' style="background-image:url(' . xnhtmlentities($theme['headBgImage']) . ')"';
            $html .= '<li><button type="submit" class="xg_theme" name="theme" value="' . xnhtmlentities($name) . '" style="' . $colors . '"><span aria-hidden="true"><i' . $picture . '></i></span>' . xnhtmlentities($name) . '</button></li>';
        }
        return $html . '</ul>';
    }
}
