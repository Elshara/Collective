<?php
namespace Collective;

/**
 * Returns the action that a program has named.
 *
 *     [Api::action('take-out')->name, Api::action('like')->name]  →  ['take_out', 'like']
 *     Api::action('nonsense')  →  throws
 */
return function (string $name): Word {
    $name = strtr($name, '-', '_');
    $action = preg_match('/^[a-z]\w*$/D', $name) && $name !== 'any' ? Actions::find($name) : null;
    if (! $action || ! $action->can('do') && ! $action->relation) { throw new Problem(t('This action does not exist.') . ' ' . t('{address} names all of them.', ['address' => Request::origin() . '/api']), '', 404); }
    return $action;
};
