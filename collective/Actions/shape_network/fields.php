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
        'name' => ['icon' => 'signpost', 'title' => 'Name of the network', 'ask' => 'What is your network called?', 'required' => true, 'most' => 64, 'default' => (string) Setting::get('name')],
        'theme' => ['type' => 'choice', 'icon' => 'palette', 'title' => 'Its look', 'ask' => 'Which look do you like?', 'options' => (new Field('theme', ['type' => 'theme']))->options(), 'literal' => true, 'required' => true, 'default' => (string) (Setting::get('look')['theme'] ?? 'garden'), 'question' => 'how'],
        'language' => $of('language', ['icon' => 'languages', 'title' => 'Its language', 'ask' => 'Which language does it speak?', 'required' => true, 'type' => 'choice', 'question' => 'how']),
        'description' => ['icon' => 'target', 'title' => 'What it is for', 'ask' => 'What is your network for?', 'help' => 'One sentence is enough. Visitors read it first, and so do search engines.', 'most' => 300, 'example' => 'people who love gardens', 'default' => (string) Setting::get('description'), 'question' => 'why'],
        'privacy' => $of('privacy', ['icon' => 'eye', 'title' => 'Who can see it', 'ask' => 'Who can see what is in your network?', 'explains' => $settings['privacy']->explains, 'icons' => $settings['privacy']->icons, 'required' => true, 'question' => 'who']),
        'joining' => ['type' => 'choice', 'icon' => 'user-plus', 'title' => 'Who can join', 'ask' => 'Who can join it?', 'options' => ['everyone' => 'Everyone', 'ask' => 'Whoever asks and gets my yes', 'invited' => 'People who have been invited', 'nobody' => 'Nobody'], 'required' => true, 'default' => (string) Setting::get('joining'), 'question' => 'who'],
    ]);
};
