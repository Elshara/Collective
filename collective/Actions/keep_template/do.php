<?php
namespace Collective;

/**
 * Keeps something as a template.
 *
 *     $event = make('event', ['title' => 'Tea', 'time' => ['from' => 1893456000]], ada());
 *     $outcome = Action::run('keep_template', $event, ['title' => 'Tea time', '_form' => '1', 'asks' => ['time']], ada());
 *     [$outcome->made->title, $outcome->made->_asks, str_contains($outcome->message, 'Tea time')]  →  ['Tea time', ['time'], true]
 *     Action::run('keep_template', $event, ['title' => 'Mine now'], ben())->isGood()  →  false
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): Idea {
    $made = Template::keep($idea, (string) $values['title'], (array) ($values['asks'] ?? []), is_string($values['only'] ?? null) ? $values['only'] : '');
    $outcome->message = t('Kept as “{name}”. Write this name in the conversation, and you begin with it.', ['name' => $made->title]);
    return $made;
};
