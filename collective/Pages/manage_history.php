<?php
namespace Collective;

return ['title' => 'History', 'about' => 'Everything that has been done, by whom, and what it was before', 'icon' => 'history', 'who' => ['moderator'], 'part' => 'manage', 'level' => 'system', 'group' => 'Behind it', 'order' => 50, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('The network')];
    $given = array_filter(array_intersect_key($page->query, ['action' => 0, 'name' => 0, 'changes' => 0]), 'is_string');
    $person = ($given['name'] ?? '') === '' ? null : Idea::called('person', ltrim($given['name'], '@'));
    $where = ['for' => Person::current(), 'action' => $given['action'] ?? '', 'changes' => $given['changes'] ?? ''] + (($given['name'] ?? '') === '' ? [] : ['person' => $person?->id ?? -1]);
    $number = max(1, (int) ($page->query['page'] ?? 1));
    $rows = History::of($where, 51, ($number - 1) * 50);
    $actions = [];
    foreach (Db::column('SELECT DISTINCT action FROM {history}') as $name) { if (($action = Actions::find($name)) && ! Action::isPrivate($action)) { $actions[$name] = $action->called('Do'); } }
    asort($actions);
    return Html::join([
        Html::form(['class' => 'view-bar', 'action' => '/manage/history', 'data-does' => 'sift'], Html::label(['class' => 'view-words'], Html::span(t('Name of a person'), ['class' => 'only-heard']), Icon::show('user'), Html::input(['name' => 'name', 'value' => $given['name'] ?? '', 'placeholder' => t('Name of a person')])),
            Html::label(Html::span(t('What'), ['class' => 'only-heard']), Html::select(['name' => 'action'], Html::option(t('Everything'), ['value' => '']), array_map(static fn ($name, $title) => Html::option($title, ['value' => $name, 'selected' => $name === ($given['action'] ?? '')]), array_keys($actions), $actions))),
            Html::label(['class' => 'choice'], Html::input(['type' => 'checkbox', 'name' => 'changes', 'value' => '1', 'checked' => ! empty($given['changes'])]), Html::span(t('Only changes'))), Html::button(t('Show this'), ['class' => 'small-button'])),
        Html::section(['class' => 'card'], History::show(array_slice($rows, 0, 50), true, true)),
        Html::nav(['class' => 'pages', 'aria-label' => t('Pages')], $number > 1 ? Html::a(t('Newer'), ['href' => $page->address(['page' => $number - 1]), 'class' => 'button', 'rel' => 'prev']) : null, count($rows) > 50 ? Html::a(t('Older'), ['href' => $page->address(['page' => $number + 1]), 'class' => 'button', 'rel' => 'next']) : null),
    ]);
}];
