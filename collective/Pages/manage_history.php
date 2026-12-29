<?php
namespace Collective;

return ['title' => 'History', 'doors' => ['' => ['What everybody has done', 'history']], 'about' => 'Everything that has been done, by whom, and what it was before', 'menu' => 'file/past', 'icon' => 'history', 'who' => ['moderator'], 'part' => 'manage', 'group' => 'Behind it', 'order' => 50, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $given = array_filter(array_intersect_key($page->query, ['action' => 0, 'name' => 0, 'changes' => 0]), 'is_string');
    $person = ($given['name'] ?? '') === '' ? null : Idea::called('person', ltrim($given['name'], '@'));
    $where = ['for' => Person::current(), 'action' => $given['action'] ?? '', 'changes' => $given['changes'] ?? ''] + (($given['name'] ?? '') === '' ? [] : ['person' => $person?->id ?? -1]);
    $number = max(1, (int) ($page->query['page'] ?? 1));
    $rows = History::of($where, 51, ($number - 1) * 50);
    // Only some of it: what has been done, by whom, and only what has changed something. Each choice is a link that takes the others along
    $link = static fn (string $title, array $more) => Html::li(Html::a($title, ['href' => $page->address($more + ['page' => null]), 'aria-current' => array_diff_assoc(array_filter($more), $given) || array_filter($more) === [] ? null : 'true']));
    $done = $people = [];
    foreach (Db::all('SELECT action, COUNT(*) AS times FROM {history} GROUP BY action ORDER BY times DESC') as $row) { if (($action = Action::known($row['action'])) && ! Action::isPrivate($action)) { $done[] = $link($action->called('Do') . ' (' . Text::number((int) $row['times']) . ')', ['action' => $action->name]); } }
    foreach (Idea::many(Db::column('SELECT person FROM {history} WHERE person > 0 GROUP BY person ORDER BY MAX(id) DESC LIMIT 40')) as $one) { $people[] = $link($one->title, ['name' => $one->name]); }
    $only = array_filter([! empty($given['changes']) ? [t('Only changes'), 'changes'] : null, isset($given['action']) ? [Action::known($given['action'])?->called('Do') ?? $given['action'], 'action'] : null, isset($given['name']) ? [$person?->title ?? $given['name'], 'name'] : null]);
    return Html::join([
        $only ? Html::ul(['class' => 'chips'], array_map(static fn ($one) => Html::li(Html::a(['href' => $page->address([$one[1] => null, 'page' => null]), 'aria-label' => t('Remove the filter: {text}', ['text' => $one[0]])], $one[0], Icon::show('close'))), array_values($only))) : null,
        Html::details(['class' => 'more'], Html::summary(t('Only some of it')), empty($given['changes']) ? Html::ul(['class' => 'chips'], $link(t('Only changes'), ['changes' => '1'])) : null,
            $people ? Html::section(Html::h2(t('Who')), Html::ul(['class' => 'chips'], $people)) : null, Html::section(Html::h2(t('What')), Html::ul(['class' => 'chips'], $done))),
        Html::section(['class' => 'card'], History::show(array_slice($rows, 0, 50), true, true)),
        Html::nav(['class' => 'pages', 'aria-label' => t('Pages')], $number > 1 ? Html::a(t('Newer'), ['href' => $page->address(['page' => $number - 1]), 'class' => 'button', 'rel' => 'prev']) : null, count($rows) > 50 ? Html::a(t('Older'), ['href' => $page->address(['page' => $number + 1]), 'class' => 'button', 'rel' => 'next']) : null),
    ]);
}];
