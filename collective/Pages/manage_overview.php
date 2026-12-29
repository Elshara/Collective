<?php
namespace Collective;

return ['title' => 'The network at a glance', 'about' => 'Numbers, tasks, and everything about it in one place', 'menu' => 'settings/overview', 'icon' => 'sliders', 'who' => ['moderator'], 'part' => 'manage', 'group' => '', 'order' => 1, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    if ($page->rest) { throw new Problem(t('This page does not exist.'), '', 404); }
    $tasks = Network::tasks();
    $recent = History::of(['for' => Person::current()], 8);
    return Html::join([
        Html::ul(['class' => 'numbers'], array_map(static fn ($one) => Html::li(Html::a(['href' => $one[3], 'class' => 'number-tile'], Icon::show($one[4]), Html::b(Text::number($one[1])), Html::span($one[0]), Html::small($one[2] ? t('{n} new this week', ['n' => $one[2]]) : t('nothing new this week'), ['class' => 'muted']))), array_values(Network::numbers()))),
        $tasks ? Html::section(['class' => 'card'], Html::h2(t('To do')), Html::ul(['class' => 'lines'], array_map(static fn ($task) => Html::li(['class' => 'line'], Icon::show($task[2], ''), Html::a($task[0], ['href' => $task[1], 'class' => $task[3] === 1 ? 'grow title' : 'grow'])), $tasks))) : null,
        Page::overview($page, 'manage'),
        $recent ? Html::section(['class' => 'card'], Html::div(['class' => 'row'], Html::h2(t('What has happened'), ['class' => 'grow']), Html::a(t('Everything'), ['href' => '/manage/history', 'class' => 'button small-button'])), History::show($recent, false, true)) : null,
    ]);
}];
