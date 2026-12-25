<?php
namespace Collective;

/**
 * Puts names one after the other, as in a sentence.
 *
 *     Text::list(['Ada'])  →  'Ada'
 *     Text::list(['Ada', 'Ben', 'Cora'])  →  'Ada, Ben and Cora'
 */
return function (array $names): string {
    $last = array_pop($names);
    return $names ? t('{names} and {last}', ['names' => implode(', ', $names), 'last' => $last]) : (string) $last;
};
