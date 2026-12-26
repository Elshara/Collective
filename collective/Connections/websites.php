<?php
namespace Collective;

return ['title' => 'On other websites', 'icon' => 'code', 'order' => 20, 'show' => static function (Person $person): ?Html {
    if (Setting::get('privacy') === 'members') { return null; }
    $code = (string) Page::embedding(Request::origin() . '/', (string) Setting::get('name'), 600, 600);
    return Html::join([Html::p(t('Everything that is public can be shown on other websites. WordPress, Discourse, Notion and many others do it by themselves when somebody pastes an address from here. Elsewhere, use a code like this; every thing, person, space and list has one: add “/embed” to the address.')),
        Html::pre(Html::code($code)), Html::p(Html::button(['type' => 'button', 'class' => 'small-button', 'data-does' => 'copy', 'data-text' => $code, 'data-only' => 'with-script', 'hidden' => true], Icon::show('copy'), t('Copy')), ' ', Html::a(t('Have a look'), ['href' => '/embed', 'class' => 'button small-button']))]);
}];
