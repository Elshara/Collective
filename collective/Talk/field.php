<?php
namespace Collective;

/**
 * Makes the field in which one writes anything. It knows on which page it stands, so that "like" or "delete" mean what is there.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Person::current(ada());
 *     $html = (string) Talk::field(Page::find($post->url()));
 *     [str_contains($html, 'id="talk-words"'), str_contains($html, 'name="here" value="' . $post->id . '"')]  →  [true, true]
 */
return function (?Page $page = null): Html {
    $hide = static fn (string $name, mixed $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => (string) $value]);
    return Html::form(['method' => 'post', 'action' => '/do/build', 'class' => 'talk-field'], $hide('draft', Talk::$draft?->id), $hide('ask', Talk::$ask), $hide('here', $page?->idea?->id ?: ''),
        Html::label(t('Write anything'), ['for' => 'talk-words', 'class' => 'only-heard']),
        Html::textarea(['id' => 'talk-words', 'name' => 'words', 'rows' => 1, 'maxlength' => 200000, 'dir' => 'auto', 'placeholder' => t('Write anything …'), 'autocomplete' => 'off', 'aria-describedby' => 'talk-hint']),
        Html::button(['class' => 'main-button', 'aria-label' => t('Send to {network}', ['network' => (string) Setting::get('name')])], Icon::show('send')),
        Html::span(t('Enter sends, Shift and Enter begin a new line.'), ['class' => 'only-heard', 'id' => 'talk-hint', 'data-only' => 'with-script', 'hidden' => true]));
};
