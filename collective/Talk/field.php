<?php
namespace Collective;

/**
 * Makes the line in which something is written and sent at once: an answer below an idea, a message in a conversation, or, without either, whatever
 * is on somebody's mind. It stands only where something is said. The paper clip leads to the form with everything else.
 *
 *     Person::current(ada()); $post = make('post');
 *     [str_contains(Talk::field('reply', $post), 'action="/do/reply"'), str_contains(Talk::field('reply', $post), "href=\"/do/reply?about=$post->id\"")]  →  [true, true]
 *     str_contains(Talk::field(), 'action="/do/build"')  →  true
 */
return function (string $purpose = 'build', ?Idea $idea = null): Html {
    $hide = static fn (string $name, mixed $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]);
    $line = static fn (string $title, string $name, string $button, int $most) => [Html::label($title, ['for' => 'talk-words', 'class' => 'only-heard']),
        Html::textarea(['id' => 'talk-words', 'name' => $name, 'rows' => 1, 'maxlength' => $most, 'dir' => 'auto', 'placeholder' => "$title …", 'autocomplete' => 'off', 'aria-describedby' => 'talk-hint']),
        Html::button(['class' => 'main-button', 'aria-label' => $button], Icon::show('send')),
        Html::span(t('Enter sends, Shift and Enter begin a new line.'), ['class' => 'only-heard', 'id' => 'talk-hint', 'data-only' => 'with-script', 'hidden' => true])];
    if ($purpose === 'build') {
        return Html::form(['method' => 'post', 'action' => '/do/build', 'class' => 'talk-field', 'data-does' => 'line'], $hide('draft', Talk::$draft?->id), $hide('ask', Talk::$ask), $hide('here', ''),
            $line(t('Write anything'), 'words', t('Send to {network}', ['network' => (string) Setting::get('name')]), 200000));
    }
    $isChat = $purpose === 'write_message';
    return Html::form(['method' => 'post', 'action' => "/do/$purpose", 'class' => 'talk-field', 'data-does' => 'line act', 'data-puts' => ($isChat ? '#chat-' : '#talk-') . $idea->id], $hide('_form', '1'), $hide('about', $idea->id),
        Html::a(['href' => "/do/$purpose?about=$idea->id", 'class' => 'button plain round', 'data-does' => 'ask', 'rel' => 'nofollow', 'aria-label' => t('With pictures, files or formatting')], Icon::show('paperclip')),
        $isChat ? $line(t('Write a message'), 'text', t('Send'), 100000) : $line(t('Write an answer'), 'text', Actions::get('reply')->called('Do', [], $idea), 100000));
};
