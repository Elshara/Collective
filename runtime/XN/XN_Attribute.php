<?php
/**
 * A named, typed value of a content object.
 */
class XN_Attribute {

    const STRING = 'string';
    const NUMBER = 'number';
    const DATE = 'date';
    const BOOLEAN = 'boolean';
    const UPLOADEDFILE = 'uploadedfile';

    public $name;
    public $value;
    public $type;

    public function __construct($name, $value, $type = self::STRING) {
        $this->name = $name;
        $this->value = $value;
        $this->type = $type;
    }

    /**
     * Converts a value into the form in which attributes of the given type are kept.
     *
     * @return int|float|bool|string|null  null means that the attribute should not exist
     */
    public static function normalize($value, $type) {
        if ($value === null) { return null; }
        if (is_object($value)) { $value = method_exists($value, '__toString') ? (string) $value : null; }
        if (is_array($value)) { $value = implode(' ', array_filter($value, 'is_scalar')); }
        switch ($type) {
            case self::NUMBER:
                if ($value === '' || $value === null) { return null; }
                return xg_to_number($value);
            case self::BOOLEAN:
                return is_string($value) ? ! in_array(strtolower($value), array('', '0', 'false', 'n', 'no'), true) : (bool) $value;
            case self::DATE:
                if ($value === '' || $value === null) { return null; }
                $time = self::toTime($value);
                return $time === null ? (string) $value : self::formatDate($time);
        }
        if (is_bool($value)) { return $value ? '1' : ''; }
        return is_string($value) ? Collective_Text::clean($value) : (string) $value;
    }

    /** Converts a date in any usual notation, or a timestamp, into a timestamp. */
    public static function toTime($value) {
        if (is_int($value) || is_float($value) || (is_string($value) && preg_match('/^-?\d{6,11}$/', $value))) { return (int) $value; }
        $time = strtotime((string) $value);
        return $time === false ? null : $time;
    }

    /** Writes a timestamp the way the platform's dates look: 2008-10-23T14:30:00.000Z. */
    public static function formatDate($time) {
        return gmdate('Y-m-d\TH:i:s.000\Z', (int) $time);
    }
}
