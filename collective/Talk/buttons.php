<?php
namespace Collective;

/**
 * Returns the four buttons below every page: address, title, icon, what it does, and whether it opens above the page. Visitors have
 * those that make sense for them.
 *
 *     Person::current(ada());
 *     array_column(Talk::buttons(), 1)  →  ['View', 'Add', 'Manage', 'Customize']
 *     Person::current(Person::guest());
 *     array_column(Talk::buttons(), 1)  →  ['View', 'Add', 'Join', 'Sign in']
 *     Setting::set('joining', 'nobody');
 *     array_column(Talk::buttons(), 1)  →  ['View', 'Sign in']
 *     Setting::set('privacy', 'members');
 *     array_column(Talk::buttons(), 1)  →  ['Sign in']
 */
return function (string $of = '', string $from = ''): array {
    $go = $from === '' ? '' : '?go=' . rawurlencode($from);
    $more = $of === '' ? '' : '?of=' . rawurlencode($of);
    [$view, $add] = [["/view$more", t('View'), 'eye', t('What do you want to see?'), true], ["/add$more", t('Add'), 'plus', t('What do you want to add?'), true]];
    if (Person::current()->id) { return [$view, $add, ['/mine', t('Manage'), 'layers', t('What do you want to change?'), true], ['/customize', t('Customize'), 'sliders', t('What do you want to build?'), true]]; }
    $canBegin = array_filter(Kind::used(), static fn ($kind) => Action::begins(Actions::get('publish'), $kind->name));
    return array_values(array_filter([Setting::get('privacy') === 'members' ? null : $view, $canBegin ? $add : null,
        in_array(Setting::get('joining'), ['everyone', 'ask'], true) ? ["/sign-up$go", t('Join'), 'user-plus', t('Become a member'), false] : null, ["/sign-in$go", t('Sign in'), 'log-in', t('For members'), false]]));
};
