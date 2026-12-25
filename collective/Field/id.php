<?php
namespace Collective;

/**
 * Returns the ID that a control has in a page.
 *
 *     Field::id('lines[0][name]')  →  'f-lines-0-name'
 */
return function (string $name): string {
    return 'f-' . trim(preg_replace('/\W+/', '-', $name), '-');
};
