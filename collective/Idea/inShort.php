<?php
namespace Collective;

/**
 * Says in a few words what an idea is, and how much is in it or around it.
 *
 *     $album = make('album'); make('photo', ['place' => $album->id]); make('photo', ['place' => $album->id]);
 *     [$album->inShort(), make('folder')->inShort(), make('post')->inShort()]  →  ['Album · 2 photos', 'Folder', 'Post']
 *     [ada()->inShort(), make('space', [], ada())->inShort()]  →  ['@ada', 'Space · One member']
 *     $question = make('question'); Action::run('reply', $question, ['text' => '<p>With water</p>'], ben());
 *     $question->refresh()->inShort()  →  'Question · 1 answer'
 */
return function (Idea $idea): string {
    if ($idea instanceof Person) { return "@$idea->name"; }
    $kind = $idea->word();
    $many = $idea instanceof Space ? Text::count($idea->members, 'One member', '{n} members')
        : ($kind->attaches ? Kind::amount($idea->tally()) : ($idea->replies ? Actions::get('reply')->called('count', ['n' => $idea->replies], $idea) : ''));
    return $kind->called('One') . ($many === '' ? '' : " · $many");
};
