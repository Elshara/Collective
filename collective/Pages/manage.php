<?php
namespace Collective;

/** What somebody can change: first what they are looking at and what stands on it, then what the network consists of, and what is their own. Everything opens as questions, one after the other. */
return ['title' => 'Manage', 'ask' => 'What do you want to change?', 'about' => 'Choose what you want to change', 'icon' => 'sliders', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    $idea = Menu::about($page) ?? Menu::here($page)?->idea;
    $part = $idea ? Menu::part($page, $idea) : null;
    $section = static fn (Idea $of, Html $deeds) => $deeds->isEmpty() ? null : Html::section(['class' => 'entries'], Html::h3($of->headline(60), ['class' => 'group-title']), $deeds);
    if ($part) { return Menu::panel($page, $section($part, Menu::deeds($part, $idea->id)), Menu::entries([['title' => t('The whole page'), 'address' => '/manage?only=1&of=' . rawurlencode(strtok(Menu::of($page), '?#')), 'icon' => $idea->word()->icon, 'says' => $idea->headline(60), 'asks' => true]])); }
    $here = [$idea?->id ? $section($idea, Menu::deeds($idea)) : null, $idea?->id ? Menu::entries(Menu::parts($page, $idea), t('What stands on it')) : null];
    if ($idea && ! empty($page->query['only'])) { return Menu::panel($page, ...$here); } // chosen from the list below
    return Menu::panel($page, ...$here, ...[
        Menu::entries(Menu::built($page), t('What this network consists of')),
        Menu::entries(Menu::own(), Person::current()->title),
        Menu::entries(Menu::keeps(), t('Looking after the network'), true)]);
}];
