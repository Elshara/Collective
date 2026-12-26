<?php
namespace Collective;

/**
 * Shows the sentence with the words of whoever fills it in.
 *
 *     (string) Actions::get('fill_in')->shows([make('post', ['text' => '<p>I like {{flower}} and ___</p>'])], ['said' => ['flower' => 'roses']])  →  '<p>I like <span class="filled">roses</span> and <span class="blank" role="img" aria-label="blank"></span></p>'
 */
return function (array $ideas, array $values): Html {
    $sentence = reset($ideas);
    return Html::raw($sentence ? Markup::shown(Sentence::shown(Sentence::fill($sentence->text, (array) ($values['said'] ?? [])))) : '');
};
