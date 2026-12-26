<?php
namespace Collective;

/**
 * Introduces those who have filled in the same sentence: what they have in common with this answer, and what they see
 * differently. Both are a reason to talk to each other.
 *
 *     $sentence = make('sentence', ['text' => 'I grow {{what}} in {{where}}'], ada());
 *     $mine = Action::run('fill_in', $sentence, ['said' => ['what' => 'Roses', 'where' => 'Rome']], ada())->made;
 *     (string) Sentence::company($mine)  →  ''
 *     Action::run('fill_in', $sentence, ['said' => ['what' => 'roses', 'where' => 'Lagos']], ben());
 *     Action::run('fill_in', $sentence, ['said' => ['what' => 'moss']], cora());
 *     $html = (string) Sentence::company($mine);
 *     [str_contains($html, 'In common: roses'), str_contains($html, 'Something different'), str_contains($html, 'All 3 answers')]  →  [true, true, true]
 */
return function (Idea $answer): Html {
    $kin = Sentence::kin($answer);
    if (! $kin) { return Html::raw(''); }
    $source = Idea::get((int) ((array) $answer->fills)[0]);
    $people = Sentence::people($source);
    Idea::warm(array_map(static fn ($one) => $one[0], $kin));
    $isMine = $answer->person === Person::current()->id;
    return Html::section(['class' => 'card company', 'aria-labelledby' => 'company'], Html::h2(['id' => 'company'], $isMine ? t('Others who have answered this as well') : t('What others say')),
        Html::ul(['class' => 'lines voices'], array_map(static fn ($one) => Idea::voice($one[0], $one[1] ? t('In common: {words}', ['words' => Text::list($one[1])]) : t('Something different')), $kin)),
        Person::current()->sees($source) ? Html::p(Html::a(Text::count($people, 'The only answer so far', 'All {n} answers'), ['href' => $source->url() . '#answers'])) : null);
};
