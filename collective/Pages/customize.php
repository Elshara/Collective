<?php
namespace Collective;

/** What the button "Customize" opens: everything that can be built, each as what it is now, in sentences. */
return ['title' => 'Customize', 'ask' => 'What do you want to build?', 'about' => 'The network, yourself, and every format, value by value', 'icon' => 'sliders', 'who' => ['member'], 'pops' => true, 'show' => static function (Page $page): Html {
    $person = Person::current();
    return Talk::pop($page, Talk::shapes(),
        Talk::besides([t('My settings') => '/settings'] + (in_array('moderator', $person->rank(), true) ? [t('The network, setting by setting') => '/manage'] : []) + ($person->may('switch_kind') && Kind::library() ? [t('Ready-made formats') => '/manage/kinds?ready=1#ready'] : []) + ($person->may('update') ? [t('Version {version}', ['version' => strtok(COLLECTIVE_VERSION, '+')]) => '/manage/news'] : [])),
        Html::form(['method' => 'post', 'action' => '/do/sign_out', 'class' => 'sign-out'], Html::button(Icon::show('log-out'), t('Sign out'), ['class' => 'plain'])));
}];
