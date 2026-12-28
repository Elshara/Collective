<?php
namespace Collective;

/**
 * Shows what somebody can do with an idea: first what changes it, and folded below it everything else. What stands below the idea
 * itself, such as answering, is not repeated. An idea in an album can be taken out "in" there.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(ada()); $html = (string) Menu::deeds($post);
 *     [str_contains($html, '/do/edit?about='), str_contains($html, '/do/reply'), str_contains($html, '<summary>More that can be done with it</summary>')]  →  [true, false, true]
 *     str_contains($html, '<b>Who can see it</b> <small>Everyone can see it</small>')  →  true
 *     Person::current(ben());
 *     [str_contains((string) Menu::deeds($post), '/do/edit?about='), str_contains((string) Menu::deeds($post), '/do/report')]  →  [false, true]
 *     Person::current(Person::guest());
 *     Menu::deeds($post)->isEmpty()  →  true
 */
return function (Idea $idea, int $in = 0, int $most = 4): Html {
    $person = Person::current();
    if (! $person->id || ! $idea->id || ! $person->sees($idea)) { return Html::raw(''); }
    $values = array_filter(['in' => $in]);
    $offers = array_diff_key(Action::offers($idea, $person, null, $values), array_flip(['like', 'reply', 'fill', 'vote', 'attend']));
    $order = array_flip(['manage', 'use', 'make', 'members', 'people', 'moderate', 'react', 'safety']);
    // What somebody comes for, before what is rare or cannot be missed
    $rank = static fn (Word $action) => [$action->isDangerous && $action->group === 'manage' ? 1.5 : ($action->as ? 1 : $order[$action->group] ?? 9), $in && in_array($action->name, ['edit', 'arrange', 'take_out'], true) ? 0 : 1, $action->order, $action->name];
    uasort($offers, static fn ($a, $b) => $rank($a) <=> $rank($b));
    $buttons = array_map(static fn ($action) => Action::button($action, $idea, ['isAlone' => true, 'class' => $action->isDangerous ? 'way danger' : 'way', 'values' => array_intersect_key($values, array_flip((array) $action->takes))]), array_values($offers));
    $delete = array_search('delete', array_keys($offers), true);
    $first = array_slice($buttons, 0, $most, true) + ($delete === false ? [] : [$delete => $buttons[$delete]]);
    $more = array_diff_key($buttons, $first);
    // For whom it is stands there at once, because nothing else matters as much. A draft asks for it by itself
    $audience = isset($offers['edit']) && $idea->state !== 'draft' ? Field::askedIn($idea->kind, Idea::get($idea->place))['audience'] ?? null : null;
    if ($audience && ! $audience->isFixed) { array_splice($first, 1, 0, [['title' => t('Who can see it'), 'address' => "/do/edit?about=$idea->id&step=audience", 'icon' => 'eye', 'says' => Idea::shownTo($idea), 'asks' => true]]); }
    $more[] = Html::a(['href' => $idea->url(), 'class' => 'way', 'data-does' => 'copy', 'data-text' => $idea->url(true)], Icon::show('link'), Html::span(t('Copy the address')));
    if ($person->may('look_back', $idea)) { $more[] = ['title' => t('What has happened to it'), 'address' => "/history?idea=$idea->id", 'icon' => 'history']; }
    if ($person->may('make_key')) { $more[] = ['title' => t('The same in a terminal or a program'), 'address' => "/same?about=$idea->id", 'icon' => 'terminal', 'asks' => true]; }
    return Html::join([Menu::entries($first), Menu::entries($more, t('More that can be done with it'), true)]);
};
