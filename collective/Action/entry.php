<?php
namespace Collective;

/**
 * Describes an action as an entry of a menu (see Entry): with an idea, what can be done with that. What asks something leads to its questions, everything else
 * is done at once.
 *
 *     $post = make('post', ['title' => 'Tea'], ada());
 *     Person::current(ben());
 *     Action::entry(Actions::get('follow'), $post)['sends']  →  ['about' => $post->id]
 *     [Action::entry(Actions::get('report'), $post)['address'], Action::entry(Actions::get('report'), $post)['asks']]  →  ["/do/report?about=$post->id", true]
 *
 * What can be switched on and off says how it is:
 *
 *     Action::run('follow', $post, [], ben());
 *     [Action::entry(Actions::get('follow'), $post)['title'], Action::entry(Actions::get('follow'), $post)['isOn']]  →  ['Follow', true]
 */
return function (Word $action, ?Idea $idea = null, array $given = []): array {
    $isSwitch = $idea && ($action->relation || $action->switch);
    $title = $action->can('says') && $idea ? $action->says($idea, $given) : $action->called('Do', [], $idea);
    $known = ($idea ? ['about' => $idea->id] : []) + $given;
    $entry = ['title' => $title, 'icon' => (string) $action->icon, 'says' => t((string) $action->about)] + ($action->isDangerous ? ['isDangerous' => true] : []);
    if (Action::asks($action)) { return $entry + ['address' => "/do/$action->name" . ($known ? '?' . http_build_query($known, '', '&', PHP_QUERY_RFC3986) : ''), 'asks' => true]; }
    return $entry + ['address' => "/do/$action->name", 'sends' => $known] + ($isSwitch ? ['isOn' => Action::isOn($action, $idea)] : []);
};
