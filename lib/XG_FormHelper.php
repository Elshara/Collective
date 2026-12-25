<?php

/**
 * Parts of forms that look the same everywhere.
 */
class XG_FormHelper {

    /**
     * Says what is wrong with a form that was sent.
     *
     * @param $errors array  the messages as HTML, e.g., from xg_html(); they may have the names of the fields as keys
     * @param $heading string  HTML of the heading, if it is not to be the usual one
     * @return string  HTML; nothing if there are no errors
     */
    public static function errors($errors, $heading = null) {
        $errors = array_unique(array_filter((array) $errors, static function ($error) { return is_string($error) && $error !== ''; }));
        if (! $errors) { return ''; }
        return '<div class="errordesc msg" role="alert"><p><strong>' . ($heading === null ? xg_html('PLEASE_CORRECT_THE_FOLLOWING') : $heading) . '</strong></p><ul><li>'
                . implode('</li><li>', $errors) . "</li></ul></div>\n";
    }

    /**
     * Says which files could not be uploaded.
     *
     * @param $problemHtml string  what was wrong with the upload as a whole; null if nothing
     * @param $names string  names of the files that had problems, separated by commas
     * @return string  HTML, or an empty text if everything was fine
     */
    public static function uploadErrors($problemHtml, $names) {
        if ($problemHtml) { return self::errors($problemHtml, xg_html('A_PROBLEM_OCCURRED')); }
        $names = array_filter(array_map('trim', explode(',', is_string($names) ? $names : '')), 'strlen');
        return self::errors(array_map('xnhtmlentities', $names), xg_html('PROBLEM_UPLOADING_FILES', count($names)));
    }

    /**
     * Returns a field with its label.
     *
     * @param $name string  ID of the field
     * @param $label string  text
     * @param $fieldHtml string  the field, as HTML
     * @param $help string  an explanation, as HTML
     * @param $hasError boolean  whether what has been entered cannot be accepted
     * @return string  HTML
     */
    public static function field($name, $label, $fieldHtml, $help = '', $hasError = false) {
        return '<div class="xg_field' . ($hasError ? ' error' : '') . '"><label for="' . xnhtmlentities($name) . '">' . xnhtmlentities($label) . '</label>' . $fieldHtml . ($help === '' ? '' : "<small>$help</small>") . '</div>';
    }

    /** Returns a checkbox that always sends a value: Y or N. */
    public static function check($name, $isChecked, $label, $help = '') {
        return '<div class="xg_field"><input type="hidden" name="' . $name . '" value="N"><label class="xg_check"><input type="checkbox" name="' . $name . '" value="Y"' . ($isChecked ? ' checked' : '') . '><span>'
                . xnhtmlentities($label) . '</span></label>' . ($help === '' ? '' : "<small>$help</small>") . '</div>';
    }

    /**
     * Returns the HTML of a choice between a few possibilities that need an explanation.
     *
     * @param $choices array  value => array(label, HTML of the explanation)
     * @param $label string  what is chosen, for people who cannot see the heading
     */
    public static function choice($name, $choices, $selected, $label) {
        $html = '<div class="xg_choice" role="radiogroup" aria-label="' . xnhtmlentities($label) . '">';
        foreach ($choices as $value => list($title, $help)) {
            $html .= '<div class="xg_field"><label class="xg_check"><input type="radio" name="' . $name . '" value="' . $value . '"' . ((string) $value === (string) $selected ? ' checked' : '') . ' required><span>'
                    . xnhtmlentities($title) . '</span></label>' . ($help === '' ? '' : "<small>$help</small>") . '</div>';
        }
        return $html . '</div>';
    }

    /** Returns the options of a list. */
    public static function options($choices, $selected) {
        $html = '';
        foreach ($choices as $value => $label) {
            $html .= '<option value="' . xnhtmlentities((string) $value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . xnhtmlentities($label) . '</option>';
        }
        return $html;
    }

    /**
     * Returns a checkbox or a radio button with its text.
     *
     * @param $inputHtml string  the box, as HTML
     * @param $labelHtml string  the text, as HTML
     */
    public static function box($inputHtml, $labelHtml) {
        return '<label class="xg_check">' . $inputHtml . '<span>' . $labelHtml . '</span></label>';
    }
}
