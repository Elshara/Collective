<?php
namespace Collective;

/**
 * Returns what gives a visitor an account, unless the page offers that already: it stands beside the menus. Whoever joins or signs in from here comes back to here.
 *
 *     Person::current(Person::guest());
 *     array_column(Menu::doors(new Page(Pages::get('kind'), '/photos', ['photo'])), 0)  →  ['/sign-up?go=%2Fphotos', '/sign-in?go=%2Fphotos']
 *     Setting::set('joining', 'nobody');
 *     array_column(Menu::doors(new Page(Pages::get('home'))), 0)  →  ['/sign-in']
 *     Person::current(ada());
 *     Menu::doors(new Page(Pages::get('home')))  →  []
 */
return function (Page $page): array {
    if (Person::current()->id || $page->isDoor) { return []; }
    $name = $page->word->name;
    $from = Page::back(is_string($page->query['go'] ?? null) ? $page->query['go'] : '', '') ?: (in_array($name, ['home', 'sign_in', 'sign_up', 'menu'], true) || ! in_array($page->status, [200, 401], true) ? '' : $page->address());
    $go = $from === '' ? '' : '?go=' . rawurlencode($from);
    return array_values(array_filter([in_array(Setting::get('joining'), ['everyone', 'ask'], true) ? ["/sign-up$go", t('Join'), 'user-plus'] : null, ["/sign-in$go", t('Sign in'), 'log-in']]));
};
