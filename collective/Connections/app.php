<?php
namespace Collective;

return ['title' => 'As an app', 'icon' => 'smartphone', 'order' => 5, 'show' => static fn (Person $person): Html => Html::join([Html::p(t('The network can stand next to your other apps, without a shop. It opens faster, can tell you what is new, and your phone can share pictures and addresses into it.')),
    Html::p(['data-does' => 'install'], Html::button(['type' => 'button', 'class' => 'main-button', 'hidden' => true], Icon::show('download'), t('Install'))),
    Html::ul(Html::li(Html::b('iPhone, iPad: '), t('open this website in Safari, then “Share” and “Add to Home Screen”')), Html::li(Html::b('Android: '), t('open the menu of the browser, then “Install app” or “Add to home screen”')), Html::li(Html::b(t('Computer') . ': '), t('Chrome and Edge show a small button in the address field; in Safari choose “File” and “Add to Dock”'))),
    $person->id ? Html::p(Html::a(t('Notices on this device'), ['href' => '/settings/notices'])) : null])];
