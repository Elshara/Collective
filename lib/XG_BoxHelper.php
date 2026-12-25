<?php
/**
 * The frame of the boxes ("modules") on the main page, on profile pages and on the pages of groups.
 *
 * People who may change a box have a form in its title bar with which they choose what it shows. The form works without
 * scripts; with them, only the box is loaded anew.
 */
class XG_BoxHelper {

    /**
     * Returns the start of a box, with its title. The template closes the box with </div>.
     *
     * @param $embed XG_Embed  the state of the box
     * @param $class string  CSS classes
     * @param $titleHtml string  empty for a box without a title
     * @param $settingsUrl string  address of the action that saves the settings; see save()
     * @param $fields array  the settings: name => array of
     *             label: a text
     *             value: the current value
     *             options: the choices, value => text, or a list of arrays with value and label
     *             isOn: whether a box is checked; value and off are what is sent for a checked and for an empty one
     *             attributes: HTML attributes of a text area
     *             help: HTML below the field
     */
    public static function start($embed, $class, $titleHtml, $settingsUrl = null, $fields = array()) {
        $part = self::part($embed);
        $canEdit = $settingsUrl && self::canEdit($embed);
        return '<div class="xg_module ' . $class . '" data-part="' . $part . '"><div class="xg_module_head' . ($titleHtml === '' && ! $canEdit ? ' notitle' : '') . '"><h2>' . $titleHtml . '</h2>'
                . ($canEdit ? self::settings($settingsUrl, $fields, $part) : '') . '</div>';
    }

    /** Returns the name with which scripts find a box to load it anew. */
    public static function part($embed) {
        return 'box-' . substr(md5($embed->getLocator()), 0, 10);
    }

    /** Returns whether the person may choose what a box shows. */
    public static function canEdit($embed) {
        if ($embed->isOwnedByCurrentUser()) { return true; }
        W_Cache::getWidget('groups')->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
        return Groups_SecurityHelper::currentUserCanEditGroupEmbed($embed);
    }

    private static function settings($url, $fields, $part) {
        $html = '';
        foreach ($fields as $name => $field) {
            $id = "$part-$name";
            $label = '<label for="' . $id . '">' . xnhtmlentities($field['label']) . '</label>';
            $attributes = ' id="' . $id . '" name="' . $name . '"';
            if (isset($field['isOn'])) {
                $html .= '<p><input type="hidden" name="' . $name . '" value="' . xnhtmlentities($field['off']) . '"><input type="checkbox"' . $attributes
                        . ' value="' . xnhtmlentities($field['value']) . '"' . ($field['isOn'] ? ' checked' : '') . '> ' . $label;
            } elseif (isset($field['options'])) {
                $html .= "<p>$label<select$attributes>";
                foreach ($field['options'] as $value => $option) {
                    list($value, $text) = is_array($option) ? array($option['value'], $option['label']) : array($value, $option);
                    $html .= '<option value="' . xnhtmlentities($value) . '"' . ((string) $value === (string) $field['value'] ? ' selected' : '') . '>' . xnhtmlentities($text) . '</option>';
                }
                $html .= '</select>';
            } elseif (isset($field['attributes'])) {
                $html .= "<p>$label<textarea$attributes rows=\"10\"$field[attributes]>\n" . xnhtmlentities($field['value']) . '</textarea>';
            } else {
                $html .= "<p>$label<input type=\"text\" class=\"textfield\"$attributes value=\"" . xnhtmlentities($field['value']) . '">';
            }
            $html .= (isset($field['help']) ? '<small>' . $field['help'] . '</small>' : '') . '</p>';
        }
        return XG_ActionHelper::popupForm($url, xg_html('EDIT'), $html, array('back' => true, 'part' => $part, 'class' => 'edit'));
    }

    /**
     * Saves the settings that a person has chosen. Values that are not allowed are ignored.
     *
     * @param $rules array  name of the setting => the allowed values, or a regular expression, or count, url or text
     * @return XG_Embed  the state of the box
     */
    public static function save($rules) {
        $embed = XG_Embed::load(is_string($_GET['id'] ?? null) ? $_GET['id'] : '');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || ! self::canEdit($embed)) { throw new Exception('This person cannot change the box'); }
        foreach ($rules as $name => $rule) {
            if (! is_string($_POST[$name] ?? null)) { continue; }
            $value = trim($_POST[$name]);
            if ($rule === 'count') {
                $value = (string) max(0, min(50, (int) $value));
            } elseif ($rule === 'url') {
                if ($value !== '' && ! preg_match('@^https?://\S+$@i', $value)) { $value = strpos($value, ':') === false ? "https://$value" : ''; }
            } elseif ($rule === 'text') {
                $value = mb_substr($value, 0, 200);
            } elseif (is_array($rule) ? ! in_array($value, $rule, true) : ! preg_match($rule, $value)) {
                continue;
            }
            $embed->set($name, $value);
        }
        self::finish($embed);
        return $embed;
    }

    /** Call this after other settings have been changed. */
    public static function finish($embed) {
        $embed->save();
        if ($embed->getType() === 'profiles') {
            W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_ActivityLogHelper.php');
            Profiles_ActivityLogHelper::createProfileUpdateItem(XN_Profile::current()->screenName);
        }
    }

    /** Returns the numbers of things to choose from. */
    public static function counts(...$numbers) {
        return array_combine($numbers, $numbers);
    }
}
