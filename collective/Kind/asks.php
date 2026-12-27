<?php
namespace Collective;

/**
 * Lets a format ask what the list says. Each question is checked, and gets a name in the program if it has none.
 *
 *     $rows = Field::placed(Kind::asIdea('photo')['fields'], 'camera', ['title' => 'Camera', 'ask' => 'With which camera?', 'type' => 'line', 'isAsked' => true]);
 *     Kind::asks(Kind::own(Kinds::get('photo'), olivia()), $rows)->save();
 *     [Field::asked('photo')['camera']->ask, Kinds::get('photo')->title]  →  ['With which camera?', 'Photo']
 *     Kind::asks(Kind::own(Kinds::get('photo'), olivia()), [['name' => 'size', 'title' => 'Size', 'type' => 'choice']])  →  throws
 */
return function (Idea $idea, array $rows): Idea {
    $facts = ['fields' => Field::asked('kind')['fields']];
    [$read, $problems] = Form::read($facts, ['fields' => $rows], ['fields' => $rows]);
    if ($problems) { throw new Problem(reset($problems)); }
    $idea->fields = $read['fields'];
    $idea->state = 'public';
    return $idea;
};
