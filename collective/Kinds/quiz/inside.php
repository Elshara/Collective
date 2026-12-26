<?php
namespace Collective;

/**
 * Asks the questions, and shows afterwards what was right.
 *
 *     $quiz = make('quiz', ['quiz' => [['question' => 'Which is red?', 'answers' => ['*Roses', 'Grass']]]], ada()); Person::current(ben());
 *     $html = (string) $quiz->word()->inside($quiz, true);
 *     [str_contains($html, 'name="q1"'), str_contains($html, '*Roses')]  →  [true, false]
 *     Action::run('check', $quiz, ['q1' => '2'], ben());
 *     str_contains($quiz->word()->inside($quiz, true), '0 of 1')  →  true
 */
return function (Thing $quiz, bool $isWhole = false): Html {
    $questions = $quiz->questions();
    if (! $questions) { return Html::raw(''); }
    $person = Person::current();
    if (! $isWhole) { return Html::p(Html::a(['href' => $quiz->url(), 'class' => 'button small-button'], Icon::show('check-square'), Text::count(count($questions), 'One question', '{n} questions'))); }
    $row = $person->id ? Db::row('SELECT value, data FROM {link} WHERE source = ? AND relation = \'solved\' AND target = ?', [$person->id, $quiz->id]) : null;
    if (! $row || Input::text('again') !== '') {
        if (Action::fits(Actions::get('check'), $quiz, $person)) { return Action::form(Actions::get('check'), [$quiz], [], [], ['class' => 'quiz']); }
        return Html::join([Html::ol(['class' => 'quiz-answers'], array_map(static fn ($one) => Html::li(Html::b($one['question']), Html::ul(array_map(static fn ($answer) => Html::li($answer), $one['answers']))), $questions)), $person->id ? null : Html::p(Html::a(t('Sign in to answer'), ['href' => '/sign-in?go=' . rawurlencode($quiz->url()), 'class' => 'button']))]);
    }
    $given = (array) (json_decode((string) $row['data'], true)['answers'] ?? []);
    return Html::section(['class' => 'quiz-answers'], Html::p(Html::b(t('{n} of {all} right', ['n' => (int) $row['value'], 'all' => count($questions)]))),
        Html::ol(array_map(static fn ($one, $n) => Html::li(Html::b($one['question']), Html::ul(array_map(static function ($answer, $number) use ($one, $given, $n) {
            $isRight = in_array($number, $one['right'], true); $isChosen = in_array($number, (array) ($given[$n] ?? []), true);
            return Html::li(['class' => $isRight ? 'is-right' : ($isChosen ? 'is-wrong' : null)], Icon::show($isRight ? 'circle-check' : ($isChosen ? 'circle-x' : 'circle')), Html::span($answer), $isChosen ? Html::small(t('your answer'), ['class' => 'muted']) : null);
        }, $one['answers'], array_keys($one['answers'])))), $questions, array_keys($questions))),
        Html::p(Html::a(t('Try again'), ['href' => $quiz->url() . '?again=1', 'class' => 'button small-button', 'rel' => 'nofollow'])));
};
