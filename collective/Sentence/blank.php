<?php
namespace Collective;

/**
 * Reads what is written in a blank:
 *
 * {{flower}}                    something called flower
 * {{flower: rose | tulip | …}}  one of these; with … other answers as well
 * {{who: my teacher}}           a person. All questions can be asked like this
 * {{how much: km}}              a number of them
 * {{flower*}}                   has to be filled in
 * ___                           what it asks follows from the words around it
 *
 *     $blank = Sentence::blank('flower: rose | tulip | …');
 *     [$blank['name'], $blank['asks'], $blank['options'], $blank['isOpen']]  →  ['flower', 'which', ['rose', 'tulip'], true]
 *     $blank = Sentence::blank('Who: my teacher*');
 *     [$blank['name'], $blank['title'], $blank['asks'], $blank['isNeeded']]  →  ['my teacher', 'my teacher', 'who', true]
 *     $blank = Sentence::blank('how much: km = 42');
 *     [$blank['name'], $blank['unit'], $blank['value'], $blank['written'], $blank['label']]  →  ['km', 'km', '42', 'how much: km', 'How much? km']
 *     [Sentence::blank('who')['label'], Sentence::blank('flower')['label'], Sentence::blank('what: rose | tulip')['label'], Sentence::blank('what: rose | tulip')['name']]  →  ['Who?', 'flower', 'What?', 'what']
 *     Sentence::blank('', 3, 'I grow … in … and give them', '.')['title']  →  'and give them …'
 *     $blank = Sentence::blank('', 2, 'I live in', 'now');
 *     [$blank['name'], $blank['asks'], $blank['title']]  →  ['2', 'where', 'I live in …']
 */
return function (string $written, int $number = 1, string $before = '', string $after = ''): array {
    $written = trim($written);
    [$inside, $value] = preg_match('/^(.*?)\s*=\s*(.*)$/su', $written, $match) ? [$match[1], $match[2]] : [$written, null];
    $isNeeded = str_ends_with($inside, '*');
    $written = $inside;
    $inside = rtrim($inside, "* \n");
    [$head, $tail] = str_contains($inside, ':') ? array_map('trim', explode(':', $inside, 2)) : (str_contains($inside, '|') ? ['', $inside] : [$inside, '']);
    $options = str_contains($tail, '|') ? array_values(array_filter(array_map('trim', explode('|', $tail)), 'strlen')) : [];
    $asks = Sentence::asks($head);
    $title = $asks && $tail !== '' && ! $options ? $tail : $head;
    $unit = $asks === 'how_much' ? $tail : '';
    if ($options) { $asks = 'which'; }
    $question = $title !== $head ? Questions::get($asks) : null;
    // A blank that is only called "what" or "who" asks exactly that
    $isPlain = $title !== '' && Sentence::asks($title) !== null;
    $name = mb_substr(mb_strtolower(trim(preg_replace('/[\[\]"<>\s]+/u', ' ', $title) ?? '')), 0, 60);
    $asks ??= $name !== '' ? 'what' : Sentence::guess($before, $after);
    if ($title === '') {
        $since = trim((string) preg_replace('/^.*…/su', '', $before), " ,.;:");
        $words = array_slice(preg_split('/\s+/u', substr_count($since, ' ') ? $since : trim($before), -1, PREG_SPLIT_NO_EMPTY), -6);
        $title = $words ? implode(' ', $words) . ' …' : t((string) Questions::get($asks)->title);
    }
    if ($isPlain) { $title = t((string) Questions::get(Sentence::asks($title))->title); }
    // Whoever listens hears the question as well: "How much? km"
    $label = $question && ! $isPlain ? t((string) $question->title) . " $title" : $title;
    return ['name' => $name !== '' ? $name : (string) $number, 'title' => $title, 'label' => $label, 'asks' => $asks, 'options' => array_values(array_diff($options, ['…', '...'])), 'isOpen' => (bool) array_intersect($options, ['…', '...']), 'unit' => $unit, 'isNeeded' => $isNeeded, 'written' => $written, 'value' => $value, 'isNamed' => $name !== ''];
};
