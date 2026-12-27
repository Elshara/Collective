<?php
namespace Collective;

/**
 * Returns the ID that a control has in a page. The same name can be in several forms, so each form has its own.
 *
 *     Field::id('lines[0][name]')  →  'f-lines-0-name'
 *     Person::current(ada()); $post = make('post', [], ada());
 *     str_contains(Action::form(Actions::get('edit'), [$post], [], [], ['plain' => true]), "<label for=\"f-edit-$post->id-title\"")  →  true
 *     str_contains(Action::form(Actions::get('publish'), [], ['kind' => 'album'], [], ['plain' => true]), '<label for="f-publish-album-title"')  →  true
 */
return function (string $name): string {
    return 'f-' . trim(preg_replace('/\W+/', '-', Field::$form . "-$name"), '-');
};
