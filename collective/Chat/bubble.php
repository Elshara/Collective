<?php
namespace Collective;

/**
 * Shows one message of a conversation.
 *
 *     $chat = Chat::between([ada(), ben()]); $message = Chat::write($chat, ada(), ['text' => '<p>Hello</p>']);
 *     Person::current(ada());
 *     str_contains(Chat::bubble($message), 'class="bubble mine"')  →  true
 */
return function (Thing $message): Html {
    $isMine = $message->person === Person::current()->id;
    return Html::article(['class' => ['bubble', $isMine ? 'mine' : ''], 'id' => "thing-$message->id", 'data-thing' => $message->id], $isMine ? null : Thing::avatar($message->author(), 'small'),
        Html::div(['class' => 'bubble-body'], $isMine ? null : Html::b($message->author()->title, ['class' => 'small']), $message->contents('body'), Html::small(Time::show($message->published), $message->edited ? ' · ' . t('edited') : null, ['class' => 'muted'])), $message->menu());
};
