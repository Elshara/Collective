<?php
namespace Collective;

/**
 * Returns whether the answer to a question is only the one that an example suggests, and nobody has said yes to it yet.
 *
 *     Person::current(olivia());
 *     $wizard = Wizard::of(Actions::get('shape'), [], ['example' => 'forum.topic']);
 *     [$wizard->isSuggested('title'), $wizard->isSuggested('guests')]  →  [true, false]
 *     $wizard->sent = ['title' => 'Thread'];
 *     $wizard->isSuggested('title')  →  false
 *     $draft = make('page', ['title' => 'About us', 'state' => 'draft', '_example' => 'about.page', '_open' => ['text']], olivia());
 *     $wizard = Wizard::of(Actions::get('edit'), [$draft]);
 *     [$wizard->isSuggested('title'), $wizard->isSuggested('text')]  →  [false, true]
 */
return function (Wizard $wizard, string $name): bool {
    if (! $wizard->example || ! array_key_exists($name, $wizard->example['with'])) { return false; }
    return $wizard->keeps ? in_array($name, (array) ($wizard->ideas[0] ?? null)?->_open, true) : ! array_key_exists($name, $wizard->sent);
};
