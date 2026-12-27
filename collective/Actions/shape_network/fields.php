<?php
namespace Collective;

/**
 * The blanks in the sentences about the network: its settings, the ones that everybody understands first.
 *
 *     array_keys((Actions::get('shape_network')->part('fields'))([], []))  →  ['name', 'theme', 'language', 'description', 'privacy', 'joining']
 */
return function (array $ideas = [], array $values = []): array {
    $settings = Setting::fields('network');
    $of = static fn (string $name, array $more) => $more + ['type' => $settings[$name]->type()->name, 'options' => $settings[$name]->type()->can('options') ? $settings[$name]->options() : null, 'literal' => true, 'default' => Setting::get($name)];
    return Field::list([
        'name' => ['title' => 'Name of the network', 'required' => true, 'most' => 64, 'default' => (string) Setting::get('name')],
        'theme' => ['type' => 'choice', 'title' => 'Its look', 'options' => (new Field('theme', ['type' => 'theme']))->options(), 'literal' => true, 'required' => true, 'default' => (string) (Setting::get('look')['theme'] ?? 'garden'), 'question' => 'how'],
        'language' => $of('language', ['title' => 'Its language', 'required' => true, 'type' => 'choice', 'question' => 'how']),
        'description' => ['title' => 'What it is for', 'most' => 300, 'example' => 'people who love gardens', 'default' => (string) Setting::get('description'), 'question' => 'why'],
        'privacy' => ['type' => 'choice', 'title' => 'Who can see it', 'options' => ['everyone' => 'Everyone', 'members' => 'Only members'], 'required' => true, 'default' => (string) Setting::get('privacy'), 'question' => 'who'],
        'joining' => ['type' => 'choice', 'title' => 'Who can join', 'options' => ['everyone' => 'everyone', 'ask' => 'whoever asks, if I agree,', 'invited' => 'people who have been invited', 'nobody' => 'nobody'], 'required' => true, 'default' => (string) Setting::get('joining'), 'question' => 'who'],
    ]);
};
