<?php
namespace Collective;

/**
 * Returns the part of an address that stands for a title.
 *
 *     Text::slug('Fish & Chips, please!')  →  'fish-chips-please'
 *     Text::slug('Über uns')  →  'uber-uns'
 *     Text::slug('A title that is much too long', 12)  →  'a-title-that'
 */
return function (string $title, int $length = 70): string {
    return \Collective_Text::slug($title, $length);
};
