<?php
namespace Collective;

/**
 * What stands above every page in the conversation: the name of the network, which leads back to its beginning, and what is new
 * for somebody. Nothing else.
 *
 *     str_contains(Talk::top(Page::find('/')), 'top-ways')  →  false
 *     Person::current(ada());
 *     $html = (string) Talk::top(Page::find('/'));
 *     [str_contains($html, 'href="/notices"'), str_contains($html, 'href="/@ada"'), str_contains($html, '<nav')]  →  [true, true, false]
 */
return function (Page $page): Html {
    $person = Person::current();
    $icon = (string) Setting::get('icon');
    [$notices, $letters] = $person->id ? [Notice::count($person), Chat::unread($person)] : [0, 0];
    return Html::header(['class' => 'top is-slim'], Html::div(['class' => 'top-inner'],
        Html::a(['href' => '/', 'class' => 'brand', 'rel' => 'home'], Html::span(['class' => 'brand-mark', 'aria-hidden' => 'true'], $icon !== '' ? Html::img(['src' => File::resized($icon, 96, '1:1'), 'alt' => '', 'width' => 38, 'height' => 38]) : mb_strtoupper(mb_substr((string) Setting::get('name'), 0, 1))), Html::span((string) Setting::get('name'))),
        ! $person->id ? null : Html::div(['class' => 'top-ways'],
            Html::a(['href' => '/messages', 'class' => 'button plain round', 'aria-label' => t('Messages')], Icon::show('mail'), Html::span($letters ?: '', ['class' => 'count', 'data-counts' => 'messages', 'hidden' => ! $letters])),
            Html::a(['href' => '/notices', 'class' => 'button plain round', 'aria-label' => t('Notices')], Icon::show('bell'), Html::span($notices ?: '', ['class' => 'count', 'data-counts' => 'notices', 'hidden' => ! $notices])),
            Html::a(['href' => $person->url(), 'class' => 'button plain round', 'aria-label' => t('My page')], Idea::avatar($person, 'small', false)))));
};
