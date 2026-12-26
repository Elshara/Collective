<?php
namespace Collective;

/**
 * Returns in which direction a language is written: "ltr" from left to right, or "rtl" from right to left.
 *
 *     [Text::direction('de'), Text::direction('ar'), Text::direction('fa-IR')]  →  ['ltr', 'rtl', 'rtl']
 */
return function (?string $language = null): string {
    return in_array(strtok($language ?? Text::language(), '-'), ['ar', 'arc', 'ckb', 'dv', 'fa', 'he', 'ku', 'ps', 'sd', 'syr', 'ug', 'ur', 'yi'], true) ? 'rtl' : 'ltr';
};
