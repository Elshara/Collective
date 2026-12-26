<?php
namespace Collective;

/**
 * Returns what the page, the table or the folder with things of a kind is called in a package.
 *
 *     [Export::page(Kinds::get('article')), Export::page(Kinds::get('message'))]  →  ['articles', 'messages']
 */
return static function (Word $kind): string {
    return Text::slug((string) $kind->plural) ?: (string) ($kind->address ?: $kind->name);
};
