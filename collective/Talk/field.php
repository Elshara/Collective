<?php
namespace Collective;

/**
 * Makes the one line in which one writes at the bottom of a page: an answer, a message, or anything to the network.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); $post->locked = 1; $post->save(); Person::current(ada());
 *     $html = (string) Talk::field(Page::find($post->url()));
 *     [str_contains($html, 'id="talk-words"'), str_contains($html, 'name="here" value="' . $post->id . '"')]  →  [true, true]
 *     $html = (string) Talk::field(Page::find(make('post')->url()));
 *     [str_contains($html, 'action="/do/reply"'), str_contains($html, 'name="text"'), str_contains($html, 'Write an answer')]  →  [true, true, true]
 */
return function (?Page $page = null): Html {
    $hide = static fn (string $name, mixed $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]);
    $purpose = Talk::purpose($page);
    if ($purpose === '') { return Html::raw(''); }
    $line = static fn (string $title, string $name, string $button, string $icon, int $most) => [Html::label($title, ['for' => 'talk-words', 'class' => 'only-heard']),
        Html::textarea(['id' => 'talk-words', 'name' => $name, 'rows' => 1, 'maxlength' => $most, 'dir' => 'auto', 'placeholder' => "$title …", 'autocomplete' => 'off', 'aria-describedby' => 'talk-hint']),
        Html::button(['class' => 'main-button', 'aria-label' => $button], Icon::show($icon)),
        Html::span(t('Enter sends, Shift and Enter begin a new line.'), ['class' => 'only-heard', 'id' => 'talk-hint', 'data-only' => 'with-script', 'hidden' => true])];
    if ($purpose === 'build') {
        return Html::form(['method' => 'post', 'action' => '/do/build', 'class' => 'talk-field', 'data-does' => 'line'], $hide('draft', Talk::$draft?->id), $hide('ask', Talk::$ask), $hide('here', $page?->idea?->id ?: ''),
            $line(t('Write anything'), 'words', t('Send to {network}', ['network' => (string) Setting::get('name')]), 'send', 200000));
    }
    $idea = $page->idea;
    $isChat = $purpose === 'write_message';
    return Html::form(['method' => 'post', 'action' => "/do/$purpose", 'class' => 'talk-field', 'data-does' => 'line act', 'data-puts' => ($isChat ? '#chat-' : '#talk-') . $idea->id], $hide('_form', '1'), $hide('about', $idea->id),
        Html::a(['href' => "/do/$purpose?about=$idea->id", 'class' => 'button plain round', 'data-does' => 'ask', 'rel' => 'nofollow', 'aria-label' => t('With pictures, files or formatting')], Icon::show('paperclip')),
        $isChat ? $line(t('Write a message'), 'text', t('Send'), 'send', 100000) : $line(t('Write an answer'), 'text', Actions::get('reply')->called('Do', [], $idea), 'send', 100000));
};
