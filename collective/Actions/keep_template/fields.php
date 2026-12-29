<?php
namespace Collective;

/**
 * Asks for the name of a template, and what shall be asked anew each time. A time is usually another one.
 *
 *     $event = make('event', ['title' => 'Tea', 'time' => ['from' => 1893456000]], ada());
 *     $fields = Actions::get('keep_template')->part('fields');
 *     [$fields([$event], [])['title']->default, $fields([$event], [])['asks']->default, isset($fields([$event], ['only' => 'time'])['asks'])]  →  ['Tea', ['time'], false]
 */
return function (array $ideas, array $values): array {
    $idea = $ideas[0] ?? null;
    $only = is_string($values['only'] ?? null) ? $values['only'] : '';
    $parts = $idea ? Template::parts($idea) : [];
    $title = $only !== '' && isset($parts[$only]) ? trim(strip_tags((string) $parts[$only]->show($idea->$only, $idea))) : ($idea?->headline(80) ?? '');
    $fields = ['title' => ['title' => 'Name', 'ask' => 'What is the template called?', 'required' => true, 'most' => 100, 'default' => mb_substr($title, 0, 100), 'help' => 'It stands in the menu “File”, under “New”, and you can begin with it as often as you like.']];
    if ($only === '' && $parts) { $fields['asks'] = ['type' => 'choices', 'title' => 'What shall be asked anew each time?', 'options' => array_map(static fn ($field) => t((string) $field->title), $parts), 'literal' => true, 'default' => array_keys(array_filter($parts, static fn ($field) => $field->type()->group_of === 'Time'))]; }
    return Field::list($fields);
};
