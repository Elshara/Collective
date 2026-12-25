<?php
namespace Collective;

return ['title' => 'Conversation', 'inner' => true, 'who' => ['member'], 'show' => static function (Page $page): Html {
    $chat = $page->thing;
    $person = Person::current();
    $page->isIndexed = false;
    $page->title = Chat::title($chat, $person);
    $page->trail = ['/messages' => t('Messages')];
    $page->buttons[] = $chat->menu();
    $people = Chat::people($chat);
    $number = max(1, (int) ($page->query['page'] ?? 1));
    $messages = array_reverse(Find::kind('message', ['parent' => $chat->id, 'sort' => 'newest'])->things(51, 50 * ($number - 1)), true);
    $hasMore = count($messages) > 50;
    if ($hasMore) { array_shift($messages); }
    Chat::read($chat, $person);
    if (count($people) > 2) { $page->beside[] = Html::section(['class' => 'card'], Html::h2(t('In this conversation')), Html::ul(['class' => 'lines'], array_map(static fn ($one) => Thing::line($one), $people))); }
    return Html::section(['class' => 'card chat'], $hasMore ? Html::p(Html::a(t('Earlier messages'), ['href' => $chat->url() . '?page=' . ($number + 1)]), ['class' => 'small']) : null,
        Html::ol(['class' => 'bubbles', 'id' => "chat-$chat->id", 'data-does' => 'pulse', 'data-beat' => Pulse::file($chat->id), 'data-for' => 'chat'], array_map(static fn ($message) => Html::li(Chat::bubble($message)), $messages)),
        Action::form(Actions::get('write_message'), [$chat], [], [], ['class' => 'reply-form', 'avatar' => $person, 'puts' => "#chat-$chat->id", 'button' => 'Send']));
}];
