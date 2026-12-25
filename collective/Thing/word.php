<?php
namespace Collective;

/**
 * Returns the word for the kind of a thing, with its name, icon and fields.
 *
 *     Thing::make('post')->word()->name  →  'post'
 */
return function (Thing $thing): Word {
    return Kinds::find($thing->kind) ?? Kinds::get('any');
};
