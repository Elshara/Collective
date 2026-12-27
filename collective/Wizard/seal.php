<?php
namespace Collective;

/**
 * Returns the entry with what is never kept, such as a password: it goes along with the form, so that only this server can read it,
 * for half an hour. Nothing if there is no such thing.
 *
 *     $wizard = Wizard::of(Actions::get('sign_in'));
 *     (string) $wizard->seal()  →  ''
 *     $wizard->secret = ['password' => 'daisies'];
 *     [str_contains($wizard->seal(), 'name="_sealed"'), str_contains($wizard->seal(), 'daisies')]  →  [true, false]
 */
return function (Wizard $wizard): Html {
    return $wizard->secret ? Html::input(['type' => 'hidden', 'name' => '_sealed', 'value' => Secret::seal(json_encode(['time' => time(), 'action' => $wizard->action->name, 'values' => $wizard->secret]))]) : Html::raw('');
};
