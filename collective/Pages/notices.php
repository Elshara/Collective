<?php
namespace Collective;

return ['title' => 'Notices', 'icon' => 'bell', 'door' => 4, 'counts' => static fn (Person $person): array => [Notice::count($person), 'one new notice', '{n} new notices'], 'who' => ['member'], 'show' => static function (Page $page): ?Html {
    $person = Person::current();
    $page->isIndexed = false;
    $number = max(1, (int) ($page->query['page'] ?? 1));
    $rows = Notice::of($person, 31, ($number - 1) * 30);
    $hasMore = count($rows) > 30;
    $page->buttons[] = Html::a(['href' => '/settings/notices', 'class' => 'button plain'], Icon::show('settings'), t('What do I hear about?'));
    if (array_filter($rows, static fn ($row) => ! $row['seen'])) { $page->buttons[] = Html::form(['method' => 'post', 'action' => '/do/see_all'], Html::button(Icon::show('check'), t('I have seen all'))); }
    $html = $rows ? Html::ul(['class' => 'lines card notices'] + Pulse::listen($person, 'page'), array_map(static function ($row) {
        $actor = $row['actor'] ? Idea::get($row['actor']) : null;
        return Html::li(['class' => ['line', $row['seen'] ? '' : 'is-new']], $actor ? Idea::avatar($actor) : Html::span(['class' => 'thumbnail'], Icon::show(Notices::get($row['type'])->icon)), Html::div(['class' => 'grow'], Html::a(Notice::text($row, true), ['href' => "/notices/open/$row[id]", 'class' => 'title', 'rel' => 'nofollow']), isset($row['data']['text']) ? Html::div(Text::excerpt(htmlspecialchars((string) $row['data']['text']), 160), ['class' => 'muted']) : null, Html::div(['class' => 'muted'], Time::show($row['created']))), $row['seen'] ? null : Html::span(t('New'), ['class' => 'badge']));
    }, array_slice($rows, 0, 30))) : Html::section(['class' => 'card empty'], Icon::show('bell'), Html::p(t('Nothing has happened yet. You get notices when somebody answers, mentions or follows you.')));
    if (($page->rest[0] ?? '') === 'open') {
        $row = Db::row('SELECT * FROM {notice} WHERE id = ? AND person = ?', [(int) ($page->rest[1] ?? 0), $person->id]);
        if (! $row) { throw new Problem(t('This page does not exist.'), '', 404); }
        Notice::seen($person, null, (int) $row['id']);
        $row['data'] = (array) json_decode((string) $row['data'], true);
        foreach (['idea', 'actor', 'others', 'person'] as $name) { $row[$name] = (int) $row[$name]; }
        return $page->go(Notice::url($row));
    }
    return Html::join([$html, (new View([], ['page' => $number], '/notices'))->pages($hasMore)]);
}];
