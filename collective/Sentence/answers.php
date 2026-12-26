<?php
namespace Collective;

/**
 * Shows what people have filled in, on the page of a sentence: what each blank has brought together, and everything that
 * has been made of it. With ?said=flower=roses only those who have said that; there they meet.
 *
 *     $sentence = make('sentence', ['text' => '<p>I like {{flower}} and ran {{how much: km}}</p>'], ada());
 *     foreach ([[ben(), 'Roses', 5], [cora(), 'Tulips', 7]] as [$one, $flower, $km]) { Action::run('fill_in', $sentence, ['said' => ['flower' => $flower, 'km' => $km]], $one); }
 *     $html = (string) Sentence::answers($sentence, Page::find($sentence->url()));
 *     [str_contains($html, 'Together: 12 km'), str_contains($html, '>tulips'), substr_count($html, 'class="voice"')]  →  [true, true, 2]
 *     $html = (string) Sentence::answers($sentence, Page::find($sentence->url(), ['said' => 'flower=roses']));
 *     [str_contains($html, 'One person has said “roses”'), substr_count($html, 'class="voice"')]  →  [true, 1]
 */
return function (Idea $sentence, Page $page): Html {
    $blanks = Sentence::blanks($sentence->text);
    if (! $blanks || ! ($all = Sentence::people($sentence))) { return Html::raw(''); }
    $said = is_string($page->query['said'] ?? null) && str_contains($page->query['said'], '=') ? mb_strtolower($page->query['said']) : '';
    [$of, $word] = explode('=', $said, 2) + ['', ''];
    $url = $sentence->url();
    $address = static fn (string $name, string $text) => $url . '?said=' . rawurlencode("$name=$text") . '#answers';
    $results = Sentence::results($sentence, 20);
    $rows = [];
    foreach ($blanks as $name => $blank) {
        if (! $here = $results[$name] ?? null) { continue; }
        $most = max(1, $here['people']);
        $inside = $blank['asks'] === 'how_much' && $here['numbers'] ? Html::p(t('Together: {sum}', ['sum' => trim(Text::number(round($here['sum'], 2)) . " $blank[unit]")]), ' · ', t('On average: {number}', ['number' => trim(Text::number(round($here['average'], 2)) . " $blank[unit]")]))
            : ($blank['options'] ? Html::ol(['class' => 'bars'], array_map(static fn ($value) => Html::li(['class' => "$name=$value[text]" === $said ? 'bar mine' : 'bar', 'style' => '--part:' . round(100 * $value['people'] / $most) . '%'], Html::a($value['text'], ['href' => $address((string) $name, $value['text'])]), Html::b(Text::number($value['people']))), $here['values']))
            : Html::ul(['class' => 'tags'], array_map(static fn ($value) => Html::li(Html::a(['href' => $address((string) $name, $value['text']), 'aria-current' => "$name=$value[text]" === $said ? 'true' : null, 'aria-label' => Text::count($value['people'], 'One person says “{word}”', '{n} people say “{word}”', ['word' => $value['text']])], $value['text'], $value['people'] > 1 ? Html::small(' ', Text::number($value['people'])) : null)), $here['values'])));
        $rows[] = Html::div(['class' => 'said-of'], count($blanks) > 1 || $blank['isNamed'] ? Html::h3($blank['title']) : null, $inside);
    }
    $where = [['fills', 'is', $sentence->id]];
    if ($said !== '') { $where[] = ['said', 'is', $said]; $page->isIndexed = false; }
    $view = new View(['where' => $where, 'sort' => 'newest', 'display' => 'voices', 'size' => 20, 'bar' => false, 'title' => t('What people have filled in')], ['page' => $page->query['page'] ?? 1], $url . ($said === '' ? '' : '?said=' . rawurlencode($said)));
    $word = $word !== '' && $word[0] === '#' ? (Idea::get((int) substr($word, 1))?->headline() ?? $word) : $word;
    $people = $said === '' ? $all : Sentence::people($sentence, $said);
    return Html::section(['class' => 'card answers', 'id' => 'answers', 'aria-labelledby' => 'answers-title'],
        Html::h2(['id' => 'answers-title'], $said === '' ? Text::count($all, 'One person has filled it in', '{n} people have filled it in') : Text::count($people, 'One person has said “{word}”', '{n} people have said “{word}”', ['word' => $word])),
        $said !== '' ? Html::p(Html::a(['href' => "$url#answers"], Icon::show('arrow-left'), ' ', t('All answers')), mb_strlen($word) <= 40 && $word !== '' ? [' · ', Html::a(t('Everything about {word}', ['word' => $word]), ['href' => '/tag/' . rawurlencode($word)])] : null) : $rows,
        $view->show());
};
