<?php
namespace Collective;

/**
 * Two questions: which example it is, unless that is known already, and who can see what is built. In a network that only members can see, that is known, too.
 *
 *     Person::current(olivia());
 *     $fields = Reader::find('Actions/build_example', 'fields');
 *     [array_keys($fields([])), $fields([])['example']->options()['forum'], array_keys($fields([])['sees']->options())]  →  [['example', 'sees'], 'Forum', ['everyone', 'members']]
 *     array_keys(Wizard::of(Actions::get('build_example'), [], ['example' => 'forum'])->steps())  →  ['sees']
 *     Setting::set('privacy', 'members');
 *     array_keys($fields([], ['example' => 'forum']))  →  ['example']
 *     $fields([], ['example' => 'nonsense'])  →  throws
 *
 * Everybody is asked only about what they may build.
 *
 *     Person::current(ada());
 *     isset($fields([])['example']->options()['forum'])  →  false
 */
return function (array $ideas = [], array $values = []): array {
    $name = $values['example'] ?? '';
    if ($name !== '' && ! (is_string($name) && Example::find($name))) { throw new Problem(t('There is no such example, or you are not allowed to build all of it.'), '', 404); }
    $all = Example::all();
    return Field::list(array_filter([
        'example' => ['type' => 'choice', 'title' => 'Example', 'ask' => 'Which example shall be built?', 'why' => 'Each of them shows one way from the first step to the last.', 'required' => true, 'literal' => true, 'icon' => 'lightbulb',
            'options' => array_map(static fn ($one) => t((string) $one->title), $all), 'icons' => array_map(static fn ($one) => (string) $one->icon, $all), 'explains' => array_map(static fn ($one) => t((string) $one->about), $all)],
        'sees' => Network::isClosed() ? null : ['type' => 'choice', 'title' => 'Who can see it', 'ask' => 'Who can see what is built here?', 'help' => 'Nothing has been built yet. As soon as you choose, all steps are done as they are suggested.', 'required' => true,
            'options' => ['everyone' => 'Everyone', 'members' => 'Members'], 'icons' => ['everyone' => 'globe', 'members' => 'users'], 'explains' => ['everyone' => 'also people without an account', 'members' => 'everyone who has signed in']],
    ]));
};
