<?php
namespace Collective;

/**
 * The fields of a comment.
 *
 *     array_keys(Action::fields(Actions::get('reply')))  →  ['text', 'files']
 */
return function (array $things, array $values): array {
    return Field::asked('comment');
};
