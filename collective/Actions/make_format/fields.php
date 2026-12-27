<?php
namespace Collective;

/**
 * The four questions about a new format: what goes in, how it is seen, what it does, who can use it.
 *
 *     $fields = (Actions::get('make_format')->part('fields'))([], []);
 *     [array_keys($fields), isset($fields['parts']->options()['time']), isset($fields['like']->options()['event'])]  →  [['title', 'parts', 'display', 'sort', 'text', 'like', 'talk', 'reacts', 'who'], true, true]
 */
return function (array $ideas = [], array $values = []): array {
    // It works like something that exists: this brings its actions and interactions along
    $does = ['post' => 'It is read, and people talk about it', 'event' => 'It takes place: people say whether they come, and are reminded', 'question' => 'It asks: the best answer goes to the top', 'poll' => 'It is voted on', 'project' => 'It is worked on: with steps to tick off', 'album' => 'It holds other things', 'sentence' => 'It has blanks that others fill in'];
    return Field::list([
        'title' => ['title' => 'What is one of them called?', 'help' => 'For example “Recipe”', 'required' => true, 'most' => 40],
        'parts' => ['type' => 'choices', 'title' => 'What goes in it, besides a name and a text?', 'options' => ['picture' => 'A picture', 'files' => 'Pictures and files', 'time' => 'A time', 'spot' => 'A place on the map', 'web' => 'A link', 'money' => 'A price', 'number' => 'A number', 'lines' => 'A list', 'person' => 'A person', 'yes' => 'Yes or no']],
        'display' => ['type' => 'display', 'title' => 'How are they shown in lists?', 'default' => 'cards', 'required' => true],
        'sort' => ['type' => 'measure', 'title' => 'What comes first?', 'default' => 'newest', 'required' => true],
        'text' => ['type' => 'line', 'title' => 'What is it for?', 'help' => 'One sentence, which others see when they choose it', 'question' => 'why', 'most' => 200],
        'like' => ['type' => 'choice', 'title' => 'What does it do?', 'options' => array_filter($does, static fn ($name) => Kinds::exists($name), ARRAY_FILTER_USE_KEY), 'default' => 'post', 'required' => true, 'question' => 'why'],
        'talk' => ['type' => 'yes', 'title' => 'People can comment', 'default' => true],
        'reacts' => ['type' => 'yes', 'title' => 'People can react', 'default' => true],
        'who' => ['type' => 'choice', 'title' => 'Who can make one?', 'options' => ['member' => 'Every member', 'moderator' => 'Moderators and administrators', 'administrator' => 'Only administrators'], 'default' => 'member', 'required' => true, 'question' => 'who'],
    ]);
};
