<?php
/**
 * Writes form fields that keep what has been entered: a value comes from the submitted form if there is
 * one, and from the defaults otherwise.
 *
 * $attributes is HTML such as 'class="textfield" size="20"'.
 */
class XNC_Form {

    private $values;

    /** @param array $defaults  field name => value */
    public function __construct($defaults = array()) {
        $this->values = (array) $defaults;
    }

    /** Returns the value of a field. */
    public function get($name) {
        $key = preg_replace('/\[\]$/', '', $name);
        return array_key_exists($key, $_POST) && ! array_key_exists($key, $_FILES) ? $_POST[$key] : ($this->values[$key] ?? null);
    }

    public function set($name, $value) {
        $this->values[$name] = $value;
    }

    private function input($type, $name, $value, $attributes) {
        // An attribute in $attributes wins, so do not write it twice
        $hasValue = preg_match('/(^|\s)value=/', $attributes);
        return '<input' . (preg_match('/(^|\s)type=/', $attributes) ? '' : ' type="' . $type . '"') . ' name="' . xnhtmlentities($name) . '"' . ($value === null || $hasValue ? '' : ' value="' . xnhtmlentities($value) . '"') . ($attributes === '' ? '' : ' ' . $attributes) . ' />';
    }

    private function scalar($name) {
        $value = $this->get($name);
        return is_scalar($value) ? (string) $value : '';
    }

    public function text($name, $attributes = '') {
        return $this->input('text', $name, $this->scalar($name), $attributes);
    }

    public function hidden($name, $attributes = '') {
        return $this->input('hidden', $name, $this->scalar($name), $attributes);
    }

    /** The value is never written into the page. */
    public function password($name, $attributes = '') {
        return $this->input('password', $name, null, $attributes);
    }

    public function file($name, $attributes = '') {
        return $this->input('file', $name, null, $attributes);
    }

    private function isChosen($name, $value) {
        $current = $this->get($name);
        // Browsers send nothing for a box that is not checked. That is only true for this form, if other fields of it were sent
        if (! array_key_exists(preg_replace('/\[\]$/', '', $name), $_POST) && array_intersect_key($_POST, $this->values)) { return false; }
        return in_array((string) $value, array_map('strval', array_filter((array) $current, 'is_scalar')), true);
    }

    public function checkbox($name, $value, $attributes = '') {
        return $this->input('checkbox', $name, $value, ($this->isChosen($name, $value) ? 'checked="checked"' : '') . ($attributes === '' ? '' : ' ' . $attributes));
    }

    public function radio($name, $value, $attributes = '') {
        return $this->input('radio', $name, $value, ($this->isChosen($name, $value) ? 'checked="checked"' : '') . ($attributes === '' ? '' : ' ' . $attributes));
    }

    public function textarea($name, $attributes = '') {
        // Browsers drop a line break right after the tag, so write one that they can drop
        return '<textarea name="' . xnhtmlentities($name) . '"' . ($attributes === '' ? '' : ' ' . $attributes) . ">\n" . xnhtmlentities($this->scalar($name)) . '</textarea>';
    }

    /** @param array $options  value => text. The texts are HTML */
    public function select($name, $options, $allowsSeveral = false, $attributes = '') {
        $html = '<select name="' . xnhtmlentities($name) . ($allowsSeveral && substr($name, -2) !== '[]' ? '[]' : '') . '"' . ($allowsSeveral ? ' multiple="multiple"' : '') . ($attributes === '' ? '' : ' ' . $attributes) . '>';
        foreach ($options as $value => $text) {
            $html .= '<option value="' . xnhtmlentities($value) . '"' . ($this->isChosen($name, $value) ? ' selected="selected"' : '') . '>' . $text . '</option>';
        }
        return $html . '</select>';
    }
}
