<?php
namespace Collective;

/**
 * What is to belong to it: something that the person has already, or something new with a name. To an album or a folder,
 * everything that fits can be added; it is found by its title.
 *
 *     Person::current(ada()); $list = make('collection', ['title' => 'Best roses'], ada()); $post = make('post', [], ada());
 *     Action::fields(Actions::get('attach'), [$post])['what']->options()  →  [$list->id => 'Best roses']
 *     array_keys(Action::fields(Actions::get('attach'), [ada()]))  →  ['new', 'as']
 *     $what = Action::fields(Actions::get('attach'), [make('album', [], ada())])['what'];
 *     [$what->type()->name, in_array('photo', $what->kinds, true), in_array('post', $what->kinds, true)]  →  ['ideas', true, false]
 *     $on = Action::fields(Actions::get('attach'), [make('page', [], olivia())]);
 *     [array_keys($on), $on['what']->required, in_array('person', $on['what']->kinds, true)]  →  [['what'], true, true]
 */
return function (array $ideas, array $values): array {
    $idea = $ideas[0] ?? null;
    if (! $idea) { return []; }
    $new = array_map(static fn ($kind) => $kind->called('One'), array_intersect_key(Kind::shelves(), array_flip($idea->holds())));
    $what = null;
    if ($idea->word()->attaches || $idea->word()->refers) { $what = ['type' => 'ideas', 'title' => 'Which ideas?', 'help' => 'Type the beginning of a title', 'kinds' => $idea->holds(true)]; }
    elseif (! $idea instanceof Space && ! $idea instanceof Person) {
        $before = (Actions::get('attach')->part('before'))([$idea], $values);
        $have = array_diff_key(Idea::many($before['what']) + Person::current()->shelves(array_keys($new), true, 60), [$idea->id => 0] + $idea->above());
        if ($have) { $what = ['type' => 'choices', 'title' => 'Something you have', 'literal' => true, 'options' => array_map(static fn ($one) => $one->headline(60), $have), 'explains' => array_map(static fn ($one) => $one->context(), $have), 'icons' => array_map(static fn ($one) => $one->word()->icon, $have)]; }
    }
    if (! $new) { return Field::list(['what' => ['ask' => 'What shall stand here as well?', 'required' => true] + (array) $what]); }
    return Field::list(($what ? ['what' => $what] : []) + [
        'new' => ['title' => $what ? 'Or something new, with this name' : 'Something new, with this name', 'ask' => 'What is the new one called?', 'most' => 100, 'required' => ! $what],
        'as' => ['type' => 'choice', 'title' => 'What shall it be?', 'literal' => true, 'options' => $new, 'default' => array_key_first($new), 'required' => true, 'when' => [['new', 'filled']]],
    ]);
};
