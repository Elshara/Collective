<?php
namespace Collective;

/** What the button "View" opens: the list on which somebody is, with the four questions about it; shortcuts; and everything else that can be seen. */
return ['title' => 'View', 'about' => 'Choose what is shown, and how', 'icon' => 'eye', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
    $view = $of === '' ? null : View::at($of);
    $here = null;
    if ($view) {
        $title = (string) ($view->facts['title'] ?? t('This list'));
        $here = Html::section(['class' => $page->frame === 'bare' ? '' : 'card'], Html::h3($title, ['class' => 'group-title']), Action::form(Actions::get('set_view'), [], ['of' => $of], [], ['class' => '', 'asks' => ['what' => $view->conditions()->isEmpty() ? null : Html::fieldset(Html::legend(t('Only those of which this is true')), $view->conditions())]]));
    }
    $usual = (string) $person->starts;
    $own = array_map(static fn ($one) => [$one['address'], $one['title'], $one['icon'] ?? 'list-filter'], (array) $person->shortcuts);
    if ($usual !== '') { array_unshift($own, ['/', t('What I see first'), 'home', '']); }
    $kinds = [];
    foreach (Kind::used() as $kind) { if (! $kind->places && $person->may('see', $kind->name)) { $kinds[] = ["/$kind->address", $kind->called('Section'), $kind->icon]; } }
    foreach (Find::kind('view', ['sort' => 'title'])->ideas(20) as $kept) { $own[] = [$kept->url(), $kept->title, 'list-filter', $kept->person === $person->id ? '' : $kept->author()->title]; }
    $spaces = array_map(static fn ($space) => [$space->url(), $space->title, Idea::avatar($space, 'small', false)], array_values(Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'])->ideas(12)));
    return Talk::pop($page, $here, Html::div(['data-does' => 'sieve'], $view ? Html::h3(t('Something else'), ['class' => 'group-title']) : null,
        Html::label(['class' => 'sieve', 'data-only' => 'with-script', 'hidden' => true], Html::span(t('What are you looking for?'), ['class' => 'only-heard']), Html::input(['type' => 'search', 'placeholder' => t('What are you looking for?')])),
        Talk::tiles($own, t('My shortcuts')),
        Talk::tiles([['/', t('The conversation'), 'message-circle'], ['/?tab=you', t('For you'), 'sparkles', t('chosen from everything')], ['/?tab=following', t('Following'), 'user-check'], ['/?tab=new', t('Newest'), 'clock'], ['/discover', t('Discover'), 'compass']], t('What is new')),
        Talk::tiles([[$person->url(), t('My page'), 'user'], ['/notices', t('Notices'), 'bell', ($n = Notice::count($person)) ? Text::count($n, 'one new', '{n} new') : ''], ['/messages', t('Messages'), 'mail'], ['/me?tab=todo', t('To do'), 'list-checks'], ['/me?tab=saved', t('Saved'), 'bookmark']], t('Mine')),
        Talk::tiles([...$spaces, ['/spaces', t('All spaces'), 'users']], t('Spaces')),
        Talk::tiles([...$kinds, ['/people', Kinds::get('person')->called('Section'), 'user'], ['/tags', Kinds::get('tag')->called('Section'), 'hash']], t('Everything, by what it is'))));
}];
