<?php
namespace Collective;

/**
 * Prepares what all pages need: the extensions, and the language of the person who looks at them.
 */
return function (): void {
    $language = (string) (Person::current()->language ?: ($_COOKIE['language'] ?? '')) ?: (string) Setting::get('language');
    Text::language(preg_match('/^[a-z]{2,3}(-\w{2,8})*$/iD', $language) ? $language : 'en');
};
