<?php
/** Converts between PHP values and JSON. */
class NF_JSON {

    private $decodesToArrays;

    /** @param int $use  SERVICES_JSON_LOOSE_TYPE to decode objects as arrays */
    public function __construct($use = 0) {
        $this->decodesToArrays = ($use & SERVICES_JSON_LOOSE_TYPE) !== 0;
    }

    /** The result can also be put into a script element, as "/" and "<" are escaped. */
    public function encode($value) {
        $json = json_encode(self::plain($value), JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
        return $json === false ? 'null' : $json;
    }

    public function decode($json) {
        return json_decode(trim((string) $json), $this->decodesToArrays);
    }

    /** Content objects and the like are not meant to be sent to browsers as they are. */
    private static function plain($value) {
        if (is_array($value)) { return array_map(array(self::class, 'plain'), $value); }
        if ($value instanceof XN_Content || $value instanceof W_Content) { return array('id' => $value->id, 'type' => $value->type, 'title' => $value->title); }
        if ($value instanceof XN_Profile) { return array('screenName' => $value->screenName, 'fullName' => $value->fullName); }
        if ($value instanceof W_BaseWidget) { return array('dir' => $value->dir, 'title' => $value->title); }
        return $value;
    }
}
