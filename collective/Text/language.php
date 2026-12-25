<?php
namespace Collective;

/**
 * Returns the code of the language in which texts are shown, such as "en" or "pt-BR". Pass one to change it for the rest
 * of the request, e.g., to write a message to somebody who uses another language; an empty text goes back.
 *
 *     Text::language()  →  'en'
 *     Text::language('de')  →  'de'
 *     Text::language('')  →  'en'
 */
return function (?string $code = null): string {
    static $chosen = '';
    if ($code !== null) { $chosen = $code; }
    if ($chosen !== '') { return $chosen; }
    return defined('XG_LOCALE') && class_exists('XG_LanguageHelper') ? \XG_LanguageHelper::code(XG_LOCALE) : (string) Setting::get('language', 'en');
};
