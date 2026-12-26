<?php
namespace Collective;

/**
 * Shows the sentences in which a word, or an idea, stands: each leads to those who have said it.
 *
 *     $grow = make('sentence', ['text' => 'I grow {{what}} in {{where}}'], ada());
 *     foreach ([ben(), cora()] as $one) { Action::run('fill_in', $grow, ['said' => ['what' => 'Roses']], $one); }
 *     $html = (string) Sentence::crossings('roses');
 *     [str_contains($html, '>I grow roses in ___</a>'), str_contains($html, '?said=what%3Droses#answers'), str_contains($html, '2 people')]  →  [true, true, true]
 *     (string) Sentence::crossings('daisies')  →  ''
 */
return function (Idea|string $word): Html {
    $found = Sentence::crossing($word);
    if (! $found) { return Html::raw(''); }
    $text = $word instanceof Idea ? $word->headline() : $word;
    return Html::section(['class' => 'card', 'aria-labelledby' => 'crossings'], Html::h2(['id' => 'crossings'], t('In sentences')), Html::ul(['class' => 'lines'], array_map(static function ($one) use ($text) {
        [$sentence, $said, $people] = $one;
        return Html::li(['class' => 'line'], Html::div(['class' => 'grow'], Html::a(Text::plain(Sentence::fill($sentence->text, [explode('=', $said)[0] => $text])), ['href' => $sentence->url() . '?said=' . rawurlencode($said) . '#answers', 'class' => 'title']), Html::div(Text::count($people, 'One person says that', '{n} people say that'), ['class' => 'muted'])));
    }, $found)));
};
