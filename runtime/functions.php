<?php
/**
 * Functions that Ning's PHP had built in.
 */

/** Escapes text for use in HTML. Unlike PHP's htmlentities(), it leaves accented and non-Latin letters alone. */
function xnhtmlentities($text, $quotes = ENT_QUOTES, $charset = 'UTF-8') {
    if (is_array($text)) { $text = implode(' ', $text); }
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Creates a condition for XN_Query::filter(), XN_Filter::any() and XN_Filter::all(). */
function XN_Filter($attribute, $operator = null, $value = null, $type = null) {
    return new XN_Query_InternalType_FilterClause($attribute, $operator, $value, $type);
}

/**
 * Counts the elements of an array. Like PHP's count() before PHP 8, it returns 0 for null instead of
 * ending the request: much of the application relies on that.
 */
function xg_count($list) {
    if (is_array($list) || $list instanceof Countable) { return count($list); }
    return $list === null || $list === false || $list === '' ? 0 : 1;
}

/**
 * Reads what serialize() has written. Unlike unserialize(), it never creates objects, so that text from
 * outside can do no harm, and it does not complain about other text.
 *
 * @return mixed  the value, or false
 */
function xg_unserialize($text) {
    return is_string($text) && $text !== '' ? @unserialize($text, array('allowed_classes' => false)) : false;
}

/** Returns the number that a value stands for. PHP 8 refuses to calculate with '' and other text; PHP 5 used 0. */
function xg_to_number($value) {
    return is_int($value) || is_float($value) ? $value : (is_numeric($value) ? $value + 0 : (is_bool($value) ? (int) $value : (is_string($value) ? (float) $value : 0)));
}

/** Returns the start of the network's own addresses: https:// and the host name. */
function xg_origin() {
    return Collective_Request::origin();
}

/** Returns the public variables of an object. Inside a class, get_object_vars() would return the others too. */
function xg_public_variables($object) {
    return get_object_vars($object);
}

if (! function_exists('transliterate')) {
    /** Replaces the PECL extension "translit", which hosts do not offer. */
    function transliterate($text, $filters = array(), $from = 'utf-8', $to = 'ascii') {
        $text = Collective_Text::toPlainLetters((string) $text);
        if (in_array('remove_punctuation', $filters)) { $text = preg_replace('/[^\w\s-]+/', '', $text); }
        if (in_array('spaces_to_underscore', $filters)) { $text = preg_replace('/\s+/', '_', $text); }
        if (in_array('compact_underscores', $filters)) { $text = preg_replace('/_+/', '_', $text); }
        return $text;
    }
}

if (! function_exists('apache_note')) {
    function apache_note($name, $value = null) { return false; }
}
if (! function_exists('getallheaders')) {
    function getallheaders() {
        $headers = array();
        foreach ($_SERVER as $name => $value) {
            if (strncmp($name, 'HTTP_', 5) === 0) { $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($name, 5)))))] = $value; }
        }
        return $headers;
    }
}
