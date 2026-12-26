<?php
namespace Collective;

/**
 * Makes the bar at the top of every page: name of the network, search, something new, notices, one's own page.
 *
 *     str_contains(Page::top(Page::find('/')), 'href="/sign-in"')  →  true
 *     Person::current(ada());
 *     str_contains(Page::top(Page::find('/')), 'href="/@ada"')  →  true
 */
return function (Page $page): Html {
    $person = Person::current();
    $icon = (string) Setting::get('icon');
    $isClosed = ! $person->id && Setting::get('privacy') === 'members';
    $search = $isClosed ? null : Html::a(['href' => '/search', 'class' => 'button plain round only-narrow', 'aria-label' => t('Search')], Icon::show('search'));
    if ($person->id) {
        $notices = Notice::count($person);
        $letters = Chat::unread($person);
        $ways = [
            Html::a(['href' => '/do/publish', 'class' => 'button main-button small-button in-bottom', 'data-does' => 'ask'], Icon::show('plus'), t('New')),
            Html::a(['href' => '/messages', 'class' => 'button plain round', 'aria-label' => t('Messages')], Icon::show('mail'), Html::span($letters ?: '', ['class' => 'count', 'data-counts' => 'messages', 'hidden' => ! $letters])),
            Html::a(['href' => '/notices', 'class' => 'button plain round in-bottom', 'aria-label' => t('Notices')], Icon::show('bell'), Html::span($notices ?: '', ['class' => 'count', 'data-counts' => 'notices', 'hidden' => ! $notices])),
            Html::details(['class' => 'menu', 'data-does' => 'menu'], Html::summary(['class' => 'button plain round', 'aria-label' => t('My menu')], Idea::avatar($person, 'small', false)),
                Html::div(['class' => 'menu-list'], Html::div($person->title, ['class' => 'menu-title']), Html::a(['href' => $person->url()], Icon::show('user'), t('My page')), Html::a(['href' => '/me'], Icon::show('layout-dashboard'), t('Everything of mine')),
                    Html::a(['href' => '/me?tab=saved'], Icon::show('bookmark'), t('Saved')), Html::a(['href' => '/settings'], Icon::show('settings'), t('Settings')),
                    array_intersect(['moderator'], $person->rank()) ? Html::a(['href' => '/manage'], Icon::show('sliders'), t('Manage the network')) : null, Html::hr(),
                    Html::form(['method' => 'post', 'action' => '/do/sign_out'], Html::button(Icon::show('log-out'), t('Sign out'))))),
        ];
    } else {
        $ways = [Html::a(t('Sign in'), ['href' => '/sign-in', 'class' => 'button plain small-button']), Setting::get('joining') === 'nobody' ? null : Html::a(t('Join'), ['href' => '/sign-up', 'class' => 'button main-button small-button'])];
    }
    return Html::header(['class' => 'top'], Html::div(['class' => 'top-inner'],
        Html::a(['href' => '/', 'class' => 'brand', 'rel' => 'home'], Html::span(['class' => 'brand-mark', 'aria-hidden' => 'true'], $icon !== '' ? Html::img(['src' => File::resized($icon, 96, '1:1'), 'alt' => '', 'width' => 38, 'height' => 38]) : mb_strtoupper(mb_substr((string) Setting::get('name'), 0, 1))), Html::span((string) Setting::get('name'))),
        $isClosed ? Html::span() : Html::form(['class' => 'top-search', 'action' => '/search', 'role' => 'search', 'aria-label' => t('Whole network')], Icon::show('search'), Html::input(['type' => 'search', 'name' => 'words', 'aria-label' => t('Search the network'), 'placeholder' => t('Search'), 'value' => $page->word->name === 'search' ? (string) ($page->query['words'] ?? '') : null, 'data-does' => 'search', 'autocomplete' => 'off']), Html::kbd('/', ['aria-hidden' => 'true'])),
        Html::div(['class' => 'top-ways'], $search, $ways)));
};
