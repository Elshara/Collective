<?php
namespace Collective;

/**
 * What the button "View" opens: two choices, how the present list looks and what one wants to see. Both count at once. The list
 * remembers how it was seen last, and what others post appears in the same way. Everything else is folded.
 */
return ['title' => 'View', 'about' => 'Choose what you see, and how', 'icon' => 'eye', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    $of = Page::back(is_string($page->query['of'] ?? null) ? $page->query['of'] : '', '');
    $view = $of === '' ? null : View::at($of);
    $how = $more = null;
    if ($view && ($displays = $view->displays())) {
        $is = $view->find->view;
        $hide = static fn (string $name, mixed $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]);
        $title = (string) ($view->facts['title'] ?? t('This list'));
        // A few are enough to choose from quickly, the present one among them; all of them stand under "More to choose"
        $now = $is['display'] ?? 'cards';
        $some = array_slice($displays, 0, 6, true);
        if (isset($displays[$now]) && ! isset($some[$now])) { $some = array_slice($some, 0, 5, true) + [$now => $displays[$now]]; }
        $how = Html::form(['method' => 'post', 'action' => '/do/set_view', 'data-does' => 'act', 'class' => 'looks'], $hide('of', $of), $hide('keep', 'usual'),
            Html::fieldset(Html::legend(t('How shall it look: {title}', ['title' => $title])), Html::div(['class' => 'look-row'], array_map(static fn ($display) => Html::button(['name' => 'display', 'value' => $display->name, 'class' => 'look-way', 'aria-pressed' => $display->name === $now ? 'true' : 'false'], Icon::show($display->icon ?? 'eye'), t((string) $display->title)), array_values($some)))));
        $more = Html::join([Action::form(Actions::get('set_view'), [], ['of' => $of], [], ['class' => '', 'asks' => ['what' => $view->conditions()->isEmpty() ? null : Html::fieldset(Html::legend(t('Only those of which this is true')), $view->conditions())]]), $view->same()]);
    }
    $counts = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state = \'public\' AND parent = 0 AND kind IN (' . Db::marks($names = array_keys(Kind::used())) . ') GROUP BY kind', $names);
    $own = array_map(static fn ($one) => [$one['address'], $one['title'], $one['icon'] ?? 'list-filter'], (array) $person->shortcuts);
    foreach (Find::kind('view', ['sort' => 'title'])->ideas(20) as $kept) { $own[] = [$kept->url(), $kept->title, 'list-filter']; }
    $kinds = $empty = [];
    foreach (Kind::used() as $kind) {
        if ($kind->places || ! $person->may('see', $kind->name)) { continue; }
        $n = (int) ($counts[$kind->name] ?? 0);
        if ($n) { $kinds[] = ["/$kind->address", $kind->called('Section'), $kind->icon, Text::number($n)]; } else { $empty[] = ["/$kind->address", $kind->called('Section'), $kind->icon, t('nothing yet')]; }
    }
    $spaces = array_map(static fn ($space) => [$space->url(), $space->title, Idea::avatar($space, 'small', false)], array_values(Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'])->ideas(12)));
    return Talk::pop($page, $how, Talk::tiles([...$own, ['/?tab=new', t('Everything new'), 'sparkles'], ...$kinds, ['/people', Kinds::get('person')->called('Section'), 'user'], ...$spaces], $how ? t('What do you want to see?') : ''),
        Html::details(['class' => 'more'], Html::summary(t('More to choose')), $more, Talk::tiles([['/?tab=you', t('For you'), 'sparkles', t('chosen from everything')], ['/?tab=following', t('Following'), 'user-check'], ['/discover', t('Discover'), 'compass'], [$person->url(), t('My page'), 'user'], ['/me?tab=todo', t('To do'), 'list-checks'], ['/me?tab=saved', t('Saved'), 'bookmark'], ['/spaces', t('All spaces'), 'users'], ['/tags', Kinds::get('tag')->called('Section'), 'hash'], ...$empty])));
}];
