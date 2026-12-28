<?php
namespace Collective;

/** What somebody can change: first what they are looking at, then what the network consists of, and what is their own. Everything opens as questions, one after the other. */
return ['title' => 'Manage', 'ask' => 'What do you want to change?', 'about' => 'Choose what you want to change', 'icon' => 'sliders', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    $idea = Menu::here($page)?->idea;
    $deeds = $idea?->id ? Menu::deeds($idea) : null;
    return Menu::panel($page,
        $deeds && ! $deeds->isEmpty() ? Html::section(['class' => 'entries'], Html::h3($idea->headline(60), ['class' => 'group-title']), $deeds) : null,
        Menu::entries(Menu::built($page), t('What this network consists of')),
        Menu::entries(Menu::own(), Person::current()->title),
        Menu::entries(Menu::keeps(), t('Looking after the network'), true));
}];
