<?php
namespace Collective;

/**
 * What is asked for a key. Only what the person may do can be chosen.
 *
 *     $fields = Actions::get('make_key')->part('fields'); Person::current(ada());
 *     $offered = $fields([], [])['actions']->options();
 *     [isset($offered['publish']), isset($offered['edit']), isset($offered['configure']), isset($offered['make_key'])]  →  [true, true, false, false]
 */
return function (array $ideas = [], array $values = []): array {
    $kinds = static fn () => array_map(static fn ($kind) => $kind->called('Many'), Kind::offered() + ['person' => Kinds::get('person'), 'tag' => Kinds::get('tag')]);
    return Field::list([
        'title' => ['title' => 'What is it for?', 'help' => 'The name of the program or the device, so that you know it again', 'example' => 'Weather station', 'required' => true, 'most' => 100],
        'can' => ['type' => 'choice', 'title' => 'What may it do?', 'why' => 'A key opens as much as you allow here, and never more than you may do yourself.', 'options' => ['read' => 'Only read what I see', 'some' => 'Read, and do what I choose', 'all' => 'Everything that I may do'], 'default' => 'read', 'required' => true, 'isAsked' => true],
        'actions' => ['type' => 'choices', 'title' => 'These actions', 'ask' => 'Which actions may it do?', 'options' => static fn () => array_map(static fn ($action) => $action->called('Do'), array_filter(Command::possible(), static fn ($action) => $action->name !== 'undo')), 'help' => 'What it has done itself, it can always take back.', 'when' => [['can', 'is', 'some']]],
        'kinds' => ['type' => 'choices', 'title' => 'Only these kinds', 'ask' => 'For which kinds of content?', 'help' => 'Nothing chosen: all of them. Answers belong to what they answer. If it shall put something into an album or a space, choose that as well.', 'options' => $kinds, 'literal' => true, 'group' => 'Only for certain things'],
        'places' => ['type' => 'ideas', 'kinds' => ['space'], 'title' => 'Only in these spaces', 'ask' => 'In which spaces?', 'help' => 'Nothing chosen: everywhere, also in your messages', 'group' => 'Only for certain things'],
        'until' => ['type' => 'date', 'title' => 'Last day', 'ask' => 'Until which day?', 'help' => 'After that, it does not work any more. Without a day, it works until you take it back.'],
        'password' => ['type' => 'password', 'title' => 'Your password', 'ask' => 'What is your password?', 'why' => 'So nobody else can do it at a computer that you have left open.', 'help' => 'So that nobody else can make a key for your account', 'required' => true, 'fills' => 'current-password'],
    ]);
};
