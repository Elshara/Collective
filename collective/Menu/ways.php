<?php
namespace Collective;

/**
 * Returns the parts of the menu on a page: [address, title, icon, whether it opens below its button]. Members find the same three
 * everywhere. Visitors find what gives them an account, unless the page offers that already, and what there is for them to see.
 *
 *     Person::current(ada());
 *     array_column(Menu::ways(new Page(Pages::get('kind'), '/photos', ['photo'])), 0)  →  ['/add?of=%2Fphotos', '/view?of=%2Fphotos', '/manage?of=%2Fphotos']
 *     Person::current(Person::guest());
 *     array_column(Menu::ways(new Page(Pages::get('kind'), '/photos', ['photo'])), 1)  →  ['Join', 'Sign in']
 *     make('photo', ['title' => 'Roses'], ada());
 *     array_column(Menu::ways(new Page(Pages::get('sign_in'), '/sign-in')), 0)  →  ['/view', '/sign-up', '/sign-in']
 *     Setting::set('joining', 'nobody');
 *     array_column(Menu::ways(new Page(Pages::get('home'))), 0)  →  ['/view?of=%2F', '/sign-in']
 */
return function (Page $page): array {
    $name = $page->word->name;
    $of = in_array($name, ['add', 'view', 'manage'], true) ? Menu::of($page) : ($page->status !== 200 || in_array($name, ['do', 'sign_in', 'sign_up'], true) ? '' : ($name === 'home' ? '/' : $page->address()));
    $more = $of === '' ? '' : '?of=' . rawurlencode($of);
    $ways = ['add' => ["/add$more", t('Add'), 'plus', true], 'view' => ["/view$more", t('View'), 'eye', true], 'manage' => ["/manage$more", t('Manage'), 'sliders', true]];
    if (Person::current()->id) { return array_values($ways); }
    // Whoever joins or signs in from here comes back to here
    $from = Page::back((string) (is_string($page->query['go'] ?? null) ? $page->query['go'] : ''), '') ?: (in_array($name, ['home', 'sign_in', 'sign_up'], true) || ! in_array($page->status, [200, 401], true) ? '' : $page->address());
    $go = $from === '' ? '' : '?go=' . rawurlencode($from);
    $begins = array_filter(Kind::offered(), static fn ($kind) => Action::begins(Actions::get('publish'), $kind->name));
    return array_values(array_filter([$begins ? $ways['add'] : null, View::places(1) ? $ways['view'] : null,
        ! $page->isDoor && in_array(Setting::get('joining'), ['everyone', 'ask'], true) ? ["/sign-up$go", t('Join'), 'user-plus', false] : null,
        ! $page->isDoor ? ["/sign-in$go", t('Sign in'), 'log-in', false] : null]));
};
