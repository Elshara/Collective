<?php
namespace Collective;

/**
 * Shows what is in an idea on its own page: the photos of an album, the steps of a project, the folder that is attached to a
 * post. Each part has a heading that says how much there is. Whoever may add something can do it here, and whoever may
 * change the idea can put everything in order.
 *
 *     $album = make('album', ['title' => 'Summer'], ada()); make('photo', ['title' => 'Our garden', 'place' => $album->id], ada()); make('photo', ['title' => 'Bees', 'place' => $album->id], ada());
 *     $html = (string) $album->shelf();
 *     [str_contains($html, '>2 photos</h2>'), str_contains($html, 'Our garden'), str_contains($html, 'data-does="arrange"')]  →  [true, true, false]
 *     Person::current(ada());
 *     $html = (string) $album->shelf();
 *     [str_contains($html, "/do/publish?kind=photo&amp;place=$album->id"), str_contains($html, 'data-does="arrange"')]  →  [true, true]
 *
 * An empty album says so. A post with nothing in it shows nothing, except to those who can attach something.
 *
 *     $post = make('post', [], ada());
 *     [str_contains(make('album')->shelf(), 'This album is still empty.'), str_contains($post->shelf(), "/do/attach?about=$post->id")]  →  [true, true]
 *     Person::current(ben());
 *     $post->shelf()->isEmpty()  →  true
 *
 * Steps can be added right below the others, one after the other, and that also to a project that has none yet.
 *
 *     $project = make('project', [], ada());
 *     str_contains($project->shelf(), 'class="quick"')  →  false
 *     Person::current(ada());
 *     $html = (string) $project->shelf();
 *     [str_contains($html, '>Steps</h2>'), str_contains($html, 'data-renews="list-step"'), str_contains($html, 'is still empty')]  →  [true, true, false]
 *     Person::current(false);
 *
 * On the page of a person or a space there is room for a few. The others have a page of their own, see tab.php.
 *
 *     foreach (range(1, 5) as $n) { make('folder', ['title' => "Plan $n", 'active' => $n], cora()); }
 *     $html = (string) cora()->shelf();
 *     [str_contains($html, '>5 folders</h2>'), substr_count($html, 'rel="bookmark"'), str_contains($html, 'href="/@cora/shelf"')]  →  [true, 4, true]
 */
return function (Idea $idea): Html {
    $kind = $idea->word();
    $person = Person::current();
    if ($kind->can('closed') && $kind->closed($idea, $person)) { return Html::raw(''); }
    $mayFill = $kind->attaches && $person->id && $person->may('fill', $idea);
    $mayChange = $person->id && $person->may('edit', $idea);
    $composer = $mayFill ? Idea::composer($idea) : null;
    $parts = $idea->parts();
    $shown = [];
    $isEmpty = true;
    foreach ((array) $kind->shows as $part => $facts) {
        $tally = $parts[$part] ?? [];
        // Below some lists there is a line for the next one, even if there is nothing yet
        $next = $mayFill && ! empty($facts['grows']) ? Kind::quick(Kinds::get($part), $idea, "list-$part") : null;
        if (! $tally && (! $next || $next->isEmpty())) { continue; }
        $isEmpty = false;
        // Only the last part follows what somebody has chosen in the address, and what is set for this idea
        $isMain = $part === '*';
        $number = array_sum($tally);
        $facts = ($isMain ? array_filter(['display' => $idea->display, 'sort' => $idea->sort]) : []) + (array) $facts;
        if (isset($facts['all'])) { $facts['all'] = $idea->url() . "/$facts[all]"; }
        $view = new View($idea->within($facts + ['kinds' => array_keys($tally) ?: [$part], 'title' => $tally ? Kind::amount($tally) : Kinds::get($part)->called('Many'), 'empty' => $tally ? null : '', 'heading' => true, 'id' => $isMain ? '' : "-$part", 'display' => 'cards', 'size' => $isMain ? 60 : 100, 'bar' => $isMain && $number > 12]), $isMain ? Page::current()?->query ?? [] : [], $idea->url());
        // An order made by hand can be changed by hand, as long as all of it is there
        $isWhole = ($view->find->view['sort'] ?? '') === 'placed' && ! array_filter(array_intersect_key($view->find->view, ['words' => 0, 'where' => 0, 'group' => 0, 'turn' => 0]));
        if ($mayChange && $isWhole && $number > 1) { $view->facts['moves'] = $idea->id; }
        // What somebody adds is seen right below
        if ($isMain) { $shown[] = $composer; $composer = null; }
        $shown[] = Html::div(['class' => 'shelf'], $view->show(), $next);
    }
    $shown[] = $composer;
    if ($isEmpty && $kind->attaches) {
        $shown[] = Html::div(['class' => 'card empty'], Icon::show($kind->icon), Html::p(t('{this} is still empty.', ['this' => $kind->called('This')])),
            $mayFill && $kind->refers ? Html::p(t('Everything on this network can be added to it: open the menu of an idea and choose “{action}”.', ['action' => Actions::get('collect')->called('Do')]), ['class' => 'muted']) : null);
    }
    if (! $kind->attaches && Action::fits(Actions::get('attach'), $idea, $person)) { $shown[] = Html::div(['class' => 'attaching'], Action::button('attach', $idea, ['class' => 'plain small-button'])); }
    return Html::join($shown);
};
