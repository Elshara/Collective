<?php
namespace Collective;

return ['title' => 'Reports and approvals', 'about' => 'What has been reported, what is waiting, who would like to join', 'menu' => 'people', 'icon' => 'flag', 'who' => ['moderator'], 'part' => 'manage', 'group' => 'Content', 'order' => 13, 'view' => static fn (Page $page): ?View => ($page->rest[0] ?? '') !== 'waiting' ? null
    : new View(['title' => t('Waiting for approval'), 'kinds' => [], 'states' => ['waiting'], 'answers' => true, 'where' => [['kind', 'isnt', 'person']], 'sort' => 'oldest', 'display' => 'table', 'displays' => ['table', 'feed'], 'bulk' => true, 'columns' => ['title', 'person', 'place', 'published', 'menu'], 'size' => 50, 'icon' => 'circle-check', 'empty' => 'Nothing is waiting. Well done!'], $page->query, '/manage/reports/waiting'), 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $tab = (string) ($page->rest[0] ?? '');
    $counts = Db::pairs('SELECT CASE WHEN kind = \'person\' THEN \'people\' ELSE \'waiting\' END AS what, COUNT(*) FROM {idea} WHERE state = \'waiting\' GROUP BY what');
    $open = 'FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.relation = \'reports\' AND l.value <> \'settled\' AND t.state <> \'deleted\'';
    $page->views = ['/manage/reports' => [t('Reported'), 'flag', (int) Db::value("SELECT COUNT(DISTINCT l.target) $open") ?: null], '/manage/reports/waiting' => [t('Waiting for approval'), 'hourglass', (int) ($counts['waiting'] ?? 0) ?: null], '/manage/reports/people' => [t('Would like to join'), 'user-plus', (int) ($counts['people'] ?? 0) ?: null]];
    if ($tab === 'waiting') { return $page->view()->show(); }
    $button = static fn (string $action, Idea $idea, string $class = '') => Person::current()->may($action, $idea) && Action::fits(Actions::get($action), $idea, Person::current()) ? Action::button($action, $idea, ['class' => "small-button $class", 'inside' => Actions::get($action)->called('Do')]) : null;
    if ($tab === 'people') {
        $people = Find::kind('person', ['states' => ['waiting'], 'sort' => 'oldest'])->ideas(100);
        return $people ? Html::ul(['class' => 'lines card'], array_map(static fn ($one) => Html::li(['class' => 'line', 'data-idea' => $one->id], $one->avatar(), Html::div(['class' => 'grow'], Html::a($one->title, ['href' => $one->url(), 'class' => 'title']), Html::div("@$one->name · " . ($one->account()['email'] ?? '') . ' · ', Time::show($one->created), ['class' => 'muted small']), $one->hello ? Html::p((string) $one->hello) : null, $one->begun ? Html::p(t('Has begun: {what}', ['what' => Actions::get($one->begun['action'])->called('Do') . ' “' . Text::excerpt((string) Action::preview(Actions::get($one->begun['action']), array_values(Idea::many($one->begun['ideas'])), (array) $one->begun['values']), 200) . '”']), ['class' => 'small']) : null), $button('approve', $one, 'main-button'), $button('suspend', $one), $button('erase', $one)), $people))
            : Html::section(['class' => 'card empty'], Icon::show('circle-check'), Html::p(t('Nobody is waiting.')));
    }
    if ($tab !== '') { throw new Problem(t('This page does not exist.'), '', 404); }
    $from = max(0, ((int) ($page->query['page'] ?? 1) - 1)) * 20;
    $ids = array_map('intval', Db::column("SELECT l.target $open GROUP BY l.target ORDER BY COUNT(*) DESC, MAX(l.created) DESC LIMIT 20 OFFSET $from"));
    if (! $ids) { return Html::section(['class' => 'card empty'], Icon::show('circle-check'), Html::p(t('Nothing has been reported. All is well!'))); }
    $why = array_map(static fn ($text) => t((string) $text), (array) Actions::get('report')->fields['why']['options']);
    $reports = [];
    foreach (Db::all('SELECT source, target, value, data, created FROM {link} WHERE relation = \'reports\' AND value <> \'settled\' AND target IN (' . Db::marks($ids) . ') ORDER BY created', $ids) as $row) { $reports[(int) $row['target']][] = $row; }
    return Html::join(array_map(static function ($id) use ($reports, $why, $button) {
        $idea = Idea::get($id);
        if (! $idea) { return null; }
        $author = $idea->author();
        return Html::article(['class' => 'card', 'data-idea' => $id], Html::ul(['class' => 'lines'], $idea->line()),
            Html::ul(['class' => 'lines small'], array_map(static function ($row) use ($why) { $by = Idea::get((int) $row['source']); return Html::li(['class' => 'line'], Icon::show('flag'), Html::div(['class' => 'grow'], Html::b($why[$row['value']] ?? $row['value']), ($text = json_decode((string) $row['data'], true)['text'] ?? '') ? Html::p($text) : null, Html::div($by ? Html::a($by->title, ['href' => $by->url()]) : t('Somebody'), ' · ', Time::show((int) $row['created']), ['class' => 'muted']))); }, $reports[$id] ?? [])),
            Html::div(['class' => 'buttons'], $button('settle', $idea), $button('hide', $idea, 'main-button'), $button('delete', $idea), $author->id && $author->id !== $idea->id ? $button('write', $author) : null, $button('suspend', $author->id ? $author : $idea, 'danger')));
    }, $ids));
}];
