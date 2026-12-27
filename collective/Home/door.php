<?php
namespace Collective;

/**
 * Says to visitors where they are: the name of the network and what it is for. $more is said below, for example that it is only for members.
 *
 *     Setting::set('description', 'People who love gardens');
 *     (string) Home::door()  →  '<header class="hero"><h1>Collective</h1><p class="summary">People who love gardens</p></header>'
 *     str_contains(Home::door('Only for members'), '<p>Only for members</p>')  →  true
 */
return function (string $more = ''): Html {
    $about = (string) Setting::get('description');
    return Html::header(['class' => 'hero'], Html::h1((string) Setting::get('name')), $about !== '' ? Html::p($about, ['class' => 'summary']) : null, $more !== '' ? Html::p($more) : null);
};
