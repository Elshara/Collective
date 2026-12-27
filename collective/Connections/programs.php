<?php
namespace Collective;

return ['title' => 'Own programs', 'icon' => 'terminal', 'order' => 40, 'show' => static fn (Person $person): Html => Html::join([Html::p(t('Every list and every idea can be read by a program, and everything that has a button can be done by one: put “/api” in front of the address.')),
    Html::ul(Html::li(Html::a(t('Everything that programs can do here'), ['href' => '/api?as=text'])), $person->id && $person->may('make_key') ? Html::li(Html::a(t('My keys for programs'), ['href' => '/settings/keys'])) : null)])];
