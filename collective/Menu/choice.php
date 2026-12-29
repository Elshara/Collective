<?php
namespace Collective;

/**
 * Makes the link or the button of one entry: the same in the menu that is pulled down and on the page with everything. What is sent works without scripts as
 * well.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     (string) $menu->choice(['title' => 'Search', 'address' => '/search'], 'Search')  →  '<a href="/search">Search</a>'
 *     (string) $menu->choice(['title' => 'Pin', 'address' => '/do/pin', 'sends' => ['about' => 5]], 'Pin')  →  '<form method="post" action="/do/pin" data-does="act"><input type="hidden" name="about" value="5"><button>Pin</button></form>'
 */
return function (Menu $menu, array $entry, mixed $inside, array $look = []): Html {
    if (! empty($entry['isOff'])) { return Html::span($look + ['aria-disabled' => 'true'], $inside); }
    if (isset($entry['runs'])) { return Html::button($look + ['type' => 'button', 'data-does' => 'run', 'data-runs' => $entry['runs'], 'data-with' => $entry['with'] ?? null], $inside); }
    if (! isset($entry['sends'])) { return Html::a(['href' => $entry['address']] + $look + ['data-does' => empty($entry['asks']) ? null : 'ask', 'rel' => empty($entry['asks']) ? null : 'nofollow'], $inside); }
    $hidden = array_map(static fn ($name, $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]), array_keys($entry['sends']), $entry['sends']);
    return Html::form(['method' => 'post', 'action' => $entry['address'], 'data-does' => 'act'], $hidden, Html::button($look, $inside));
};
