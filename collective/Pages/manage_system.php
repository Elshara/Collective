<?php
namespace Collective;

return ['title' => 'System', 'about' => 'Is the server well? E-mail, work in the background, errors', 'menu' => 'settings/server', 'icon' => 'activity', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'Behind it', 'order' => 59, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $found = Checkup::all('all');
    $of = static fn (string $group) => array_filter($found, static fn ($name) => Checkups::get($name)->group === $group, ARRAY_FILTER_USE_KEY);
    $path = Errors::logPath();
    $log = is_file($path) ? (string) @file_get_contents($path, false, null, max(0, filesize($path) - 12000)) : '';
    $post = static fn (string $action, string $title) => Html::form(['method' => 'post', 'action' => "/do/$action", 'data-does' => 'act'], Html::button($title));
    $cron = (string) \Collective_Config::get('cron_key');
    return Html::join([
        Html::section(['class' => 'card'], Html::h2(t('How the network is doing')), Checkup::shown($of('network'))),
        Html::section(['class' => 'card'], Html::h2(t('What this host offers')), Host::here()->is('any') ? null : Html::p(t('It runs with {name}.', ['name' => t((string) Host::here()->title)]), ['class' => 'muted']), Checkup::shown($of('host'))),
        Html::section(['class' => 'card', 'id' => 'work'], Html::h2(t('Work in the background')), Html::p(t('Notices, e-mail and connections with other networks are sent while people use the network. With a cron job, it also works when nobody is there.')), Html::p(Host::says('cron')),
            Html::pre(Html::code('php ' . NF_APP_BASE . '/cron.php')), $cron !== '' ? Html::pre(Html::code('curl -s "' . Request::origin() . '/cron.php?key=' . $cron . '"')) : null, Html::div(['class' => 'buttons'], $post('work_now', t('Do the work now')))),
        Html::section(['class' => 'card'], Html::h2(t('E-mail')), Html::p(t('Sends an e-mail to your own address, to see whether it arrives.')), Html::div(['class' => 'buttons'], $post('test_mail', t('Send me an e-mail')), Person::current()->may('set_mail') ? Html::a(t('Settings for e-mail'), ['href' => '/do/set_mail', 'class' => 'button', 'data-does' => 'ask']) : null)),
        Version::shown(),
        Html::section(['class' => 'card'], Html::h2(t('What has gone wrong')), $log === '' ? Html::p(t('Nothing.'), ['class' => 'muted']) : Html::details(Html::summary(t('Show the latest errors')), Html::pre(['class' => 'log', 'tabindex' => '0'], $log)), $log === '' ? null : Html::div(['class' => 'buttons'], $post('empty_log', t('Empty the list')))),
    ]);
}];
