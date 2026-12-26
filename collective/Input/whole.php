<?php
namespace Collective;

/**
 * Makes sure that everything somebody has sent is there. PHP says nothing when it drops what is beyond its limits: the
 * whole form, if it is too large, or the last fields, if there are more than a thousand. Rather nothing than half of it.
 *
 * Our own scripts put the fields of a long form into one, "_all", so that this happens only without scripts.
 *
 *     $_SERVER['REQUEST_METHOD'] = 'POST'; $_POST = ['_all' => '[["title","Beds"],["fields[0][title]","Size"]]', 'other' => 'x'];
 *     Input::whole();
 *     $_POST  →  ['title' => 'Beds', 'fields' => [['title' => 'Size']], 'other' => 'x']
 *     $_POST = ['rows' => array_fill(0, (int) ini_get('max_input_vars'), 'x')];
 *     Input::whole()  →  throws
 *     $_POST = []; $_SERVER['CONTENT_LENGTH'] = 9 ** 12;
 *     Input::whole()  →  throws
 */
return function (): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { return; }
    if (is_string($_POST['_all'] ?? null)) {
        $_POST = Input::nested((array) json_decode($_POST['_all'], true)) + array_diff_key($_POST, ['_all' => 0]);
        return;
    }
    $most = Images::bytes((string) ini_get('post_max_size'));
    if (! $_POST && ! $_FILES && $most > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $most) {
        throw new Problem(t('This is too large: the server takes {size} at once. In a browser that runs scripts, files can be larger.', ['size' => File::size($most)]), '', 413);
    }
    $count = 0;
    array_walk_recursive($_POST, static function () use (&$count): void { $count++; });
    $most = (int) ini_get('max_input_vars');
    if ($most > 0 && $count >= $most) {
        throw new Problem(t('This form has more fields than the server takes at once, which is {n}. Nothing has been changed, because the last ones would have been lost. In a browser that runs scripts there is no limit; otherwise the owner can raise “max_input_vars” in the settings of PHP.', ['n' => Text::number($most)]), '', 413);
    }
};
