<?php
namespace Collective;

return ['title' => 'System', 'about' => 'Is the server well? E-mail, work in the background, errors', 'icon' => 'activity', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'Behind it', 'order' => 59, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('Manage')];
    $words = Checkups::all();
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    $path = Errors::logPath();
    $log = is_file($path) ? (string) @file_get_contents($path, false, null, max(0, filesize($path) - 12000)) : '';
    $post = static fn (string $action, string $title) => Html::form(['method' => 'post', 'action' => "/do/$action", 'data-does' => 'act'], Html::button($title));
    $cron = (string) \Collective_Config::get('cron_key');
    return Html::join([
        Html::section(['class' => 'card'], Html::ul(['class' => 'lines'], array_map(static function ($word) {
            [$state, $text] = $word->do() + ['good', ''];
            return Html::li(['class' => 'line'], Icon::show($word->icon), Html::div(['class' => 'grow'], Html::b(t((string) $word->title)), Html::div($text, ['class' => 'muted'])), Html::span(['good' => t('good'), 'warn' => t('could be better'), 'bad' => t('has to be repaired')][$state], ['class' => "badge $state"]));
        }, $words))),
        Html::section(['class' => 'card'], Html::h2(t('Work in the background')), Html::p(t('Notices, e-mail and connections with other networks are sent while people use the network. With a cron job, it also works when nobody is there. In the panel of your host, choose “Cron jobs”, every five minutes, and enter one of these:')),
            Html::pre(Html::code('php ' . NF_APP_BASE . '/cron.php')), $cron !== '' ? Html::pre(Html::code('curl -s "' . Request::origin() . '/cron.php?key=' . $cron . '"')) : null, Html::div(['class' => 'buttons'], $post('work_now', t('Do the work now')))),
        Html::section(['class' => 'card'], Html::h2(t('E-mail')), Html::p(t('Sends an e-mail to your own address, to see whether it arrives.')), Html::div(['class' => 'buttons'], $post('test_mail', t('Send me an e-mail')))),
        Html::section(['class' => 'card'], Html::h2(t('What has gone wrong')), $log === '' ? Html::p(t('Nothing.'), ['class' => 'muted']) : Html::details(Html::summary(t('Show the latest errors')), Html::pre(['class' => 'log', 'tabindex' => '0'], $log)), $log === '' ? null : Html::div(['class' => 'buttons'], $post('empty_log', t('Empty the list')))),
    ]);
}];
