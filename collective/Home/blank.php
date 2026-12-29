<?php
namespace Collective;

/**
 * Says that nothing stands on the first page yet: to whoever can build it, with the menus that help to begin; to everybody else in a few words.
 *
 *     Person::current(olivia());
 *     [str_contains(Home::blank(), 'so is everything else'), str_contains(Home::blank(), 'href="/menu/local/insert?of=%2F"')]  →  [true, true]
 *     Person::current(ada());
 *     (string) Home::blank()  →  '<p class="blank">There is nothing here yet.</p>'
 *     make('post');
 *     str_contains(Home::blank(), 'href="/menu/view/places?of=%2F"')  →  true
 *     Person::current(olivia());
 *     str_contains(Home::blank(), '“Show it first”')  →  true
 *     $page = make('page', ['title' => 'Welcome', 'state' => 'draft'], cora()); Setting::set('start', $page->url());
 *     str_starts_with(Home::blank(), '<p class="blank">Cora is building this page.')  →  true
 */
return function (): Html {
    $person = Person::current();
    $isEmpty = ! View::places(1);
    $menu = Menu::at('/');
    $door = static fn (string $branch) => Html::a(implode(' › ', array_unique([$menu->door(strtok($branch, '/'))[0], $menu->door($branch)[0]])), ['href' => $menu->address($branch), 'data-does' => 'ask']);
    return Html::p(['class' => 'blank'], match (true) {
        $person->may('shape') && ($begun = Home::begun()) !== null => t('{name} is building this page. It can be seen as soon as it has been published.', ['name' => $begun->author()->title]),
        $person->may('shape') && $isEmpty => Text::html('This page is blank, and so is everything else: it holds what you put there. {insert} puts a text, a list or a button on it, {new} makes a format of your own, and {settings} is where the network itself is decided.', ['insert' => $door('local/insert'), 'new' => $door('build/formats'), 'settings' => $door('settings')]),
        $person->may('shape') => Text::html('This page is blank: it holds what you put there. {insert} puts a text or a list on it. Any other page or list can stand here as well: while it is open, {edit} offers “Show it first”.', ['insert' => $door('local/insert'), 'edit' => $door('local/organise')]),
        $isEmpty => t('There is nothing here yet.'),
        default => Text::html('Nothing has been put on this page yet. What there is stands under {view}.', ['view' => $door('view/places')]),
    });
};
