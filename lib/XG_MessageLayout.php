<?php

/**
 * Builds an e-mail as plain text and as HTML at the same time.
 *
 * The templates in lib/XG_Message call the functions below from top to bottom. They pass plain text; this
 * class does the escaping. Mail programs ignore most stylesheets, so the styles stand on the elements, and
 * the only rules in the head are those for phones and for dark screens.
 */
class XG_MessageLayout {

    const FONT = "font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;";
    const TEXT = '#22292d';
    const NOTE = '#667078';
    const SOFT = '#f3f6f5';

    /** The parts of the e-mail in both versions */
    private $text = array();
    private $html = array();

    /** What the list of e-mails shows after the subject, in programs that show the beginning */
    private $preview = '';

    // Parts ----------------------------------------------------------------------------------------

    /** What the e-mail is about, in one sentence. */
    public function heading($text) {
        $this->add($text, '<h1 class="mail-text" style="margin:0 0 20px;font-size:21px;line-height:1.35;font-weight:700;color:' . self::TEXT . '">' . self::escape($text) . '</h1>');
    }

    /** A paragraph. */
    public function text($text) {
        if (trim((string) $text) === '') { return; }
        $this->noteForPreview($text);
        $this->add($text, '<p class="mail-text" style="margin:0 0 20px;font-size:16px;line-height:1.55;color:' . self::TEXT . '">' . self::escape($text) . '</p>');
    }

    /**
     * Something that a person has written.
     *
     * @param $text string  the words, or an empty string to show just the person
     * @param $author XN_Profile|string  the person or the person's screen name; null if unknown
     */
    public function quote($text, $author = null) {
        $text = trim((string) $text);
        $profile = is_string($author) ? XG_Cache::profiles($author) : $author;
        if ($text === '' && ! $profile) { return; }
        $this->noteForPreview($text);
        $name = $profile ? xg_username($profile) : '';
        $url = $profile ? xg_absolute_url(User::quickProfileUrl($profile->screenName)) : '';
        $words = $text === '' ? '' : '<div class="mail-text" style="font-size:16px;line-height:1.55;color:' . self::TEXT . '">' . self::escape($text) . '</div>';
        $person = $profile ? '<div style="margin:0 0 4px;font-size:15px;line-height:1.4"><a class="mail-link" href="' . self::escape($url) . '" style="color:' . self::accent() . ';font-weight:600;text-decoration:none">' . self::escape($name) . '</a></div>' : '';
        $this->add($profile ? ($text === '' ? "$name\n$url" : "$name:\n$text") : $text,
                self::box(($profile ? '<td width="48" valign="top" style="padding:16px 0 16px 16px">' . $this->portrait($profile, 48) . '</td>' : '') . '<td valign="' . ($words ? 'top' : 'middle') . '" style="padding:16px">' . $person . $words . '</td>'));
    }

    /**
     * The thing to do next.
     *
     * @param $url string  where it leads
     * @param $label string  what the button says
     * @param $introduction string  what stands before the address in the plain text, if the label is too short for that
     */
    public function button($url, $label, $introduction = '') {
        $color = self::accent();
        $this->add(($introduction ?: "$label:") . "\n" . self::address($url),
                '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px"><tr><td bgcolor="' . $color . '" style="border-radius:6px;background:' . $color . '">'
                . '<a href="' . self::escape(self::address($url)) . '" style="display:inline-block;padding:12px 24px;border:1px solid ' . $color . ';border-radius:6px;font-size:16px;line-height:20px;font-weight:600;color:#ffffff;text-decoration:none">' . self::escape($label) . '</a></td></tr></table>');
    }

    /** Something less important that can be done. The parameters are those of button(). */
    public function link($url, $label, $introduction = '') {
        $this->add(($introduction ?: "$label:") . "\n" . self::address($url),
                '<p class="mail-note" style="margin:0 0 20px;font-size:14px;line-height:1.5"><a class="mail-link" href="' . self::escape(self::address($url)) . '" style="color:' . self::accent() . '">' . self::escape($label) . '</a></p>');
    }

    /**
     * Shows a photo, discussion, group...
     *
     * @param $item array  title, and optionally url, picture, author (screen name), text, notes (list of short texts)
     */
    public function card(array $item) {
        $item += array('url' => '', 'picture' => '', 'author' => '', 'text' => '', 'notes' => array());
        $title = trim((string) $item['title']) === '' ? '' : $item['title'];
        $notes = array_filter(array_merge($item['author'] ? array(xg_text('BY_X', xg_username($item['author']))) : array(), (array) $item['notes']));
        $lines = array_filter(array($title, implode(' · ', $notes), trim((string) $item['text'])), 'strlen');
        $picture = self::picture($item['picture'], 120, null, $title);
        if (! $lines && $picture === '') { return; }
        $link = static fn ($html) => $item['url'] ? '<a class="mail-link" href="' . self::escape(self::address($item['url'])) . '" style="color:' . self::accent() . ';font-weight:600;text-decoration:none">' . $html . '</a>' : $html;
        $html = $picture ? '<td width="120" valign="top" style="padding:16px 0 16px 16px">' . $link($picture) . '</td>' : '';
        if ($lines) {
            $html .= '<td valign="top" class="mail-text" style="padding:16px;font-size:15px;line-height:1.5;color:' . self::TEXT . '">'
                    . ($title === '' ? '' : '<div style="font-size:16px;font-weight:600">' . $link(self::escape($title)) . '</div>')
                    . ($notes ? '<div class="mail-note" style="font-size:14px;color:' . self::NOTE . '">' . self::escape(implode(' · ', $notes)) . '</div>' : '')
                    . (trim((string) $item['text']) === '' ? '' : '<div style="margin-top:6px">' . self::escape(trim($item['text'])) . '</div>') . '</td>';
        }
        $this->add(implode("\n", $lines), self::box($html));
    }

    /**
     * Shows labels with values.
     *
     * @param $facts array  label => text; an address becomes a link
     */
    public function facts(array $facts) {
        $text = $html = '';
        foreach ($facts as $label => $value) {
            if (trim((string) $value) === '') { continue; }
            $text .= ($text === '' ? '' : "\n") . rtrim($label, ': ') . ': ' . $value;
            $shown = self::escape($value);
            if (preg_match('@^https?://[^\s]+$@i', $value)) { $shown = '<a class="mail-link" href="' . $shown . '" style="color:' . self::accent() . ';word-break:break-all">' . $shown . '</a>'; }
            $html .= '<tr><td valign="top" class="mail-note" style="padding:4px 12px 4px 0;font-size:15px;line-height:1.5;color:' . self::NOTE . ';white-space:nowrap">' . self::escape(rtrim($label, ': ')) . '</td><td valign="top" class="mail-text" style="padding:4px 0;font-size:15px;line-height:1.5;color:' . self::TEXT . '">' . $shown . '</td></tr>';
        }
        if ($text !== '') { $this->add($text, '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px">' . $html . '</table>'); }
    }

    /**
     * Shows a row of members.
     *
     * @param $introduction string  e.g., "Members on Knitters:"
     * @param $screenNames array  at most five are shown
     */
    public function people($introduction, array $screenNames) {
        $names = $cells = array();
        foreach (array_slice($screenNames, 0, 5) as $screenName) {
            if (! $profile = XG_Cache::profiles($screenName)) { continue; }
            $names[] = $name = xg_username($profile);
            $cells[] = '<td width="96" align="center" valign="top" style="padding:0 8px 0 0"><a class="mail-link" href="' . self::escape(xg_absolute_url(User::quickProfileUrl($profile->screenName))) . '" style="color:' . self::accent() . ';text-decoration:none">'
                    . $this->portrait($profile, 56) . '<span style="display:block;margin-top:6px;font-size:13px;line-height:1.3">' . self::escape(xg_excerpt($name, 24)) . '</span></a></td>';
        }
        if (! $names) { return; }
        $introduction = rtrim($introduction, ': ');
        $this->add("$introduction: " . implode(', ', $names),
                '<p class="mail-note" style="margin:0 0 12px;font-size:14px;color:' . self::NOTE . '">' . self::escape($introduction) . '</p><table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px"><tr>' . implode('', $cells) . '</tr></table>');
    }

    /**
     * Introduces the network, for people who may not know it.
     *
     * @param $contents array  what there is, e.g., "12 members" and "30 photos"
     */
    public function aboutNetwork(array $contents = array()) {
        $description = trim((string) XG_MetatagHelper::appDescription());
        if ($description === '' && ! $contents) { return; }
        $title = xg_text('ABOUT_X', XN_Application::load()->name);
        $contents = implode(' · ', $contents);
        $this->add(implode("\n", array_filter(array($title, xg_excerpt($description, 250), $contents), 'strlen')),
                '<div class="mail-line" style="margin:28px 0 0;padding:20px 0 0;border-top:1px solid #dfe5e3"><div class="mail-text" style="margin:0 0 4px;font-size:15px;font-weight:600;color:' . self::TEXT . '">' . self::escape($title) . '</div>'
                . '<div class="mail-note" style="font-size:14px;line-height:1.5;color:' . self::NOTE . '">' . self::escape(xg_excerpt($description, 250)) . ($description !== '' && $contents !== '' ? '<br>' : '') . self::escape($contents) . '</div></div>');
    }

    // The whole e-mail -----------------------------------------------------------------------------

    /**
     * Returns the plain text.
     *
     * @param $footer array  reason (why the recipient gets this e-mail) and unsubscribeUrl, both optional
     */
    public function toText(array $footer = array()) {
        $text = implode("\n\n", array_filter($this->text, 'strlen')) . "\n";
        $lines = self::footer($footer);
        if (! empty($footer['unsubscribeUrl'])) { $lines[] = xg_text('TO_CONTROL_WHICH_EMAILS_YOUR_RECEIVE_ON_X_GO_TO', XN_Application::load()->name) . "\n" . $footer['unsubscribeUrl']; }
        return $text . ($lines ? "\n-- \n" . implode("\n\n", $lines) . "\n" : '');
    }

    /**
     * Returns the HTML page.
     *
     * @param $subject string  the subject of the e-mail
     * @param $footer array  see toText()
     */
    public function toHtml($subject, array $footer = array()) {
        $name = XN_Application::load()->name;
        $home = self::escape(xg_absolute_url('/'));
        list($barColor, $barText, $logo) = self::header();
        $title = $logo ?: '<span style="font-size:19px;line-height:1.3;font-weight:700;color:' . $barText . '">' . self::escape($name) . '</span>';
        $lines = array_map(array(__CLASS__, 'escape'), self::footer($footer));
        if (! empty($footer['unsubscribeUrl'])) { $lines[] = xg_html('TO_CONTROL_WHICH_EMAILS_YOUR_RECEIVE_ON_X_CLICK_HERE', self::escape($name), 'class="mail-note" href="' . self::escape($footer['unsubscribeUrl']) . '" style="color:' . self::NOTE . '"'); }
        $preview = $this->preview === '' ? '' : '<div style="display:none;max-height:0;overflow:hidden;mso-hide:all">' . self::escape(xg_excerpt($this->preview, 140)) . str_repeat('&#8199;&#65279;', 60) . '</div>';
        return '<!DOCTYPE html>
<html lang="' . self::escape(str_replace('_', '-', XG_LOCALE)) . '">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="supported-color-schemes" content="light dark">
<title>' . self::escape($subject) . '</title>
<style>
@media (max-width:480px) { .mail-body { padding:24px 18px !important; } .mail-page { padding:0 !important; } .mail-frame { border-radius:0 !important; } }
@media (prefers-color-scheme:dark) {
    .mail-page { background:#14181a !important; } .mail-frame, .mail-body { background:#1f2528 !important; } .mail-soft { background:#2a3236 !important; }
    .mail-text { color:#e7ebed !important; } .mail-note { color:#a3adb3 !important; } .mail-link { color:#9fd4ff !important; } .mail-line { border-color:#3a4449 !important; }
}
</style>
</head>
<body class="mail-page" style="margin:0;padding:0;background:#e9eeec;' . self::FONT . '">' . $preview . '
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td class="mail-page" align="center" style="padding:24px 12px;background:#e9eeec;' . self::FONT . '">
<table role="presentation" class="mail-frame" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:10px;overflow:hidden;text-align:left">
<tr><td bgcolor="' . $barColor . '" style="padding:16px 28px;background:' . $barColor . '"><a href="' . $home . '" style="color:' . $barText . ';text-decoration:none">' . $title . '</a></td></tr>
<tr><td class="mail-body" style="padding:28px;background:#ffffff">
' . implode("\n", $this->html) . '
</td></tr>
</table>
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px"><tr><td class="mail-note" align="center" style="padding:20px 28px;font-size:13px;line-height:1.55;color:' . self::NOTE . '">
<a class="mail-note" href="' . $home . '" style="color:' . self::NOTE . ';text-decoration:none;font-weight:600">' . self::escape($name) . '</a>' . ($lines ? '<br>' . implode('<br>', $lines) : '') . '
</td></tr></table>
</td></tr></table>
</body>
</html>
';
    }

    /** Why the recipient gets the e-mail, and the owner's own text, e.g., the postal address that some countries require. */
    private static function footer(array $footer) {
        return array_values(array_filter(array(empty($footer['reason']) ? '' : self::reason($footer['reason']), trim((string) Collective_Settings::get('mail.footer', ''))), 'strlen'));
    }

    private static function reason($reason) {
        return rtrim(xg_text('YOU_HAVE_RECEIVED_BECAUSE_X', $reason), '. ') . '.';
    }

    // Details --------------------------------------------------------------------------------------

    private function add($text, $html) {
        $this->text[] = trim(str_replace(array("\r\n", "\r"), "\n", (string) $text));
        $this->html[] = $html;
    }

    private function noteForPreview($text) {
        if ($this->preview === '') { $this->preview = trim(preg_replace('/\s+/u', ' ', (string) $text)); }
    }

    /** Completes an address of this network. Everything else, e.g., a placeholder for an address, stays as it is. */
    private static function address($url) {
        return strncmp((string) $url, '/', 1) === 0 ? xg_absolute_url($url) : (string) $url;
    }

    private static function escape($text) {
        return nl2br(xnhtmlentities(str_replace(array("\r\n", "\r"), "\n", trim((string) $text))), false);
    }

    private static function box($cells) {
        return '<table role="presentation" class="mail-soft" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="' . self::SOFT . '" style="margin:0 0 24px;background:' . self::SOFT . ';border-radius:8px"><tr>' . $cells . '</tr></table>';
    }

    /** Returns the picture of a person, or a circle with the first letter of the name if there is none. */
    private function portrait($profile, $size) {
        $name = xg_username($profile);
        return self::picture(XG_UserHelper::getThumbnailUrl($profile, 2 * $size, 2 * $size), $size, $size, $name, 'border-radius:50%;') ?: '<div aria-hidden="true" style="width:' . $size . 'px;height:' . $size . 'px;margin:0 auto;border-radius:50%;background:' . self::accent() . ';color:#ffffff;font-size:' . round($size * 0.42) . 'px;line-height:' . $size . 'px;font-weight:600;text-align:center">' . self::escape(mb_strtoupper(mb_substr(trim($name), 0, 1))) . '</div>';
    }

    private static function picture($url, $width, $height, $alternative, $style = '') {
        if ((string) $url === '' || preg_match('/\.svg(?:\?|$)/i', $url)) { return ''; } // mail programs do not show SVG
        return '<img src="' . self::escape(self::address($url)) . '" width="' . $width . '"' . ($height ? ' height="' . $height . '"' : '') . ' alt="' . self::escape($alternative) . '" style="display:block;width:' . $width . 'px;max-width:100%;' . ($height ? 'height:' . $height . 'px;margin:0 auto;' : 'height:auto;') . 'border:0;border-radius:6px;' . $style . '">';
    }

    // Colors ---------------------------------------------------------------------------------------

    /** Colors of the network's theme and its logo */
    private static $theme;

    private static function theme() {
        if (self::$theme === null) {
            W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
            $colors = $pictures = array();
            Index_AppearanceHelper::getAppearanceSettings(null, $colors, $pictures);
            self::$theme = array('colors' => $colors, 'logo' => $pictures['logoImage'] ?? null);
        }
        return self::$theme;
    }

    /** Returns a color of the theme as #rrggbb, or null if it is transparent or not set. */
    private static function color($name) {
        $color = ltrim((string) (self::theme()['colors'][$name] ?? ''), '#');
        if (preg_match('/^[0-9a-f]{3}$/i', $color)) { $color = preg_replace('/(.)/', '$1$1', $color); }
        return preg_match('/^[0-9a-f]{6}$/i', $color) ? '#' . strtolower($color) : null;
    }

    /** The color of links and buttons: that of the network, if white can be read on it. */
    private static function accent() {
        foreach (array('siteLinkColor', 'ningbarColor') as $name) {
            $color = self::color($name);
            if ($color && Index_AppearanceHelper::contrast($color, '#ffffff') >= 4.5) { return $color; }
        }
        return '#1d6b52';
    }

    /** Returns the color of the strip at the top, the color of text on it, and the logo as HTML. */
    private static function header() {
        $logo = self::theme()['logo'];
        if (! $logo) { list($color) = Index_AppearanceHelper::barColors(); }
        else { $color = self::color('headBgColor') ?? self::color('pageBgColor') ?? '#ffffff'; } // the logo has been made for this one
        $picture = $logo && ! preg_match('/\.svg(?:\?|$)/i', $logo) ? '<img src="' . self::escape(self::address(XG_HttpHelper::addParameters($logo, array('width' => 960, 'height' => 120)))) . '" height="48" alt="' . self::escape(XN_Application::load()->name) . '" style="display:block;height:48px;width:auto;max-width:100%;border:0">' : '';
        return array($color, Index_AppearanceHelper::textColorOn($color), $picture);
    }
}
