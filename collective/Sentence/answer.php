<?php
namespace Collective;

/**
 * Returns how an answer stands in a text, and its exact value for programs if that is something else: a number, a time.
 * Addresses and numbers of ideas become links to them, so everything can be an answer: a person, a photo, a list, another
 * sentence.
 *
 *     [$shown, $exact] = Sentence::answer(Sentence::blank('how much: km'), 1200);
 *     [(string) $shown, $exact]  →  ['1,200 km', '1200']
 *     [$shown, $exact] = Sentence::answer(Sentence::blank('when'), '2027-01-05');
 *     [(string) $shown, $exact]  →  ['<time datetime="2027-01-05T00:00:00Z">2027-01-05</time>', '1799107200']
 *     [$shown, $exact] = Sentence::answer(Sentence::blank('link'), 'https://a.example/x?y=1&z');
 *     [(string) $shown, $exact]  →  ['<a href="https://a.example/x?y=1&amp;z">a.example/x?y=1&amp;z</a>', null]
 *     $rose = make('photo', ['title' => 'My rose', 'image' => File::add(picture(), 'a.png', ada())], ada());
 *     [(string) Sentence::answer(Sentence::blank('photo'), $rose->url())[0], (string) Sentence::answer(Sentence::blank('photo'), '/nowhere')[0]]  →  ["<a href=\"{$rose->url()}\">My rose</a>", '/nowhere']
 */
return function (array $blank, mixed $value): array {
    $question = Questions::get($blank['asks']);
    if ($blank['asks'] === 'how_much' && is_numeric($value)) { return [Html::join([Text::number((float) $value) . ($blank['unit'] === '' ? '' : " $blank[unit]")]), (string) ($value + 0)]; }
    $text = trim(is_scalar($value) ? (string) $value : '');
    if (preg_match('~^(#\d+|(https?:/)?/\S+)$~i', $text, $match)) {
        $idea = Idea::written($text);
        if ($idea && Person::current()->sees($idea)) { return [Html::a($idea->headline(), ['href' => $idea->url()]), null]; }
        if (! empty($match[2])) { return [Html::a(mb_strimwidth(rtrim(preg_replace('/^https?:\/\/(www\.)?/i', '', $text), '/'), 0, 60, '…'), ['href' => $text]), null]; }
    }
    $number = $question->number instanceof \Closure ? ($question->number)($text) : null;
    if ($number !== null) { return [Html::time(['datetime' => Time::iso((int) $number)], $text), (string) (int) $number]; }
    return [Html::join(array_map(static fn ($line, $n) => $n ? Html::join([Html::br(), $line]) : $line, $lines = Text::lines($text) ?: [''], array_keys($lines))), null];
};
