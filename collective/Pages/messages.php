<?php
namespace Collective;

return ['title' => 'Messages', 'icon' => 'mail', 'door' => 3, 'counts' => static fn (Person $person): array => [Chat::unread($person), 'one new message', '{n} new messages'], 'who' => ['member'], 'show' => static function (Page $page): ?Html {
    $person = Person::current();
    $page->isIndexed = false;
    [$first, $second] = $page->rest + ['', ''];
    if ($first === 'with') {
        $other = Idea::called('person', $second);
        if (! $other instanceof Person || ! $person->sees($other)) { throw new Problem(t('This person does not exist.'), '', 404); }
        if ($other->id !== $person->id && ! Action::fits(Actions::get('write'), $other, $person)) { throw new Problem(t('This person does not want messages from you.'), '', 403); }
        return $page->go(Chat::between([$person, $other])->url());
    }
    $page->buttons[] = Html::a(['href' => '/do/start_chat', 'class' => 'button main-button', 'data-does' => 'ask'], Icon::show('plus'), t('New conversation'));
    $number = max(1, (int) ($page->query['page'] ?? 1));
    $chats = Find::kind('chat', ['sort' => 'active', 'where' => [['replies', 'more', 0]]])->ideas(31, 30 * ($number - 1));
    if (! $chats) { return Html::section(['class' => 'card empty'], Icon::show('mail'), Html::p(t('You have no messages yet.'))); }
    $last = [];
    foreach (Db::all('SELECT * FROM {idea} WHERE id IN (SELECT MAX(id) FROM {idea} WHERE kind = \'message\' AND state = \'public\' AND parent IN (' . Db::marks($chats) . ') GROUP BY parent)', array_keys($chats)) as $row) { $last[(int) $row['parent']] = Idea::from($row); }
    $read = Db::pairs('SELECT target, number FROM {link} WHERE source = ? AND relation = \'reads\'', [$person->id]);
    return Html::join([Html::ul(['class' => 'lines card'] + Pulse::listen($person, 'page'), array_map(static function ($chat) use ($person, $last, $read) {
        $others = array_values(array_filter(Chat::people($chat), static fn ($one) => $one->id !== $person->id));
        $isNew = $chat->active > (float) ($read[$chat->id] ?? 0);
        return Html::li(['class' => ['line', $isNew ? 'is-new' : '']], Idea::avatar($others[0] ?? $person, '', false), Html::div(['class' => 'grow'], Html::a(Chat::title($chat, $person), ['href' => $chat->url(), 'class' => 'title']), isset($last[$chat->id]) ? Html::div($last[$chat->id]->person === $person->id ? t('You: {text}', ['text' => $last[$chat->id]->headline(90)]) : $last[$chat->id]->headline(100), ['class' => 'muted']) : null), Html::span(Time::show($chat->active), ['class' => 'muted numbers']), $isNew ? Html::span(t('New'), ['class' => 'badge']) : null);
    }, array_slice($chats, 0, 30, true))), (new View([], ['page' => $number], '/messages'))->pages(count($chats) > 30)]);
}];
