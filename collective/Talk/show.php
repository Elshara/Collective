<?php
namespace Collective;

/**
 * Shows the conversation: what has been said, the field for writing, and beside it what is being built. Without scripts, each
 * answer is a page of its own.
 *
 *     Person::current(ada());
 *     $html = (string) Talk::show(Talk::greet(ada()));
 *     [substr_count($html, '<textarea'), str_contains($html, 'role="log"'), str_contains($html, 'data-does="talk"')]  →  [1, true, true]
 */
return function (Html $said, ?Idea $draft = null, string $ask = ''): Html {
    return Html::section(['class' => 'talk', 'data-does' => 'talk', 'data-person' => Person::current()->id, 'aria-label' => t('Your conversation with {network}', ['network' => (string) Setting::get('name')])],
        Html::div(['class' => 'talk-main'],
            Html::div(['class' => 'talk-log', 'role' => 'log', 'aria-live' => 'polite', 'aria-relevant' => 'additions'], $said),
            Html::form(['method' => 'post', 'action' => '/do/build', 'class' => 'talk-field'],
                Html::input(['type' => 'hidden', 'name' => 'draft', 'value' => $draft?->id]), Html::input(['type' => 'hidden', 'name' => 'ask', 'value' => $ask]),
                Html::label(t('Write anything'), ['for' => 'talk-words', 'class' => 'only-heard']),
                Html::textarea(['id' => 'talk-words', 'name' => 'words', 'rows' => 1, 'maxlength' => 200000, 'placeholder' => t('Write anything …'), 'autocomplete' => 'off', 'aria-describedby' => 'talk-hint']),
                Html::button(['class' => 'main-button', 'aria-label' => t('Send')], Icon::show('send'))),
            Html::p(t('Enter sends, Shift and Enter begin a new line.'), ['class' => 'muted small', 'id' => 'talk-hint', 'data-only' => 'with-script', 'hidden' => true])),
        Html::div(['class' => 'talk-beside', 'data-beside' => true], $draft ? Talk::built($draft) : null));
};
