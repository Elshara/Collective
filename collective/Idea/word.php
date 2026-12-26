<?php
namespace Collective;

/**
 * Returns the word for the kind of an idea, with its name, icon and fields.
 *
 *     Idea::make('post')->word()->name  →  'post'
 */
return function (Idea $idea): Word {
    return Kinds::find($idea->kind) ?? Kinds::get('any');
};
