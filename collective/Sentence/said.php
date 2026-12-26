<?php
namespace Collective;

/**
 * Returns what has been filled into the blanks of a text: name => [text, number or null, number of the idea or 0].
 *
 *     Sentence::said('<p>I ran <data class="filled" value="how much: km = 42">42 km</data> with <data class="filled" value="who">Ben</data></p>')  →  ['km' => ['42 km', 42.0, 0], 'who' => ['Ben', null, 0]]
 *     $rose = make('photo', ['title' => 'Rose']);
 *     Sentence::said("<data class=\"filled\" value=\"flower\"><a href=\"{$rose->url()}\">Rose</a></data>")  →  ['flower' => ['Rose', null, $rose->id]]
 *     Sentence::said('<data class="filled" value="who">@ada</data>')  →  ['who' => ['@ada', null, ada()->id]]
 */
return function (string $text): array {
    if (! str_contains($text, 'class="filled"')) { return []; }
    $said = [];
    foreach (Sentence::parts($text) as $part) {
        if (! is_array($part) || ! $part['isFilled'] || isset($said[$part['name']])) { continue; }
        $plain = Text::plain($part['html']);
        if ($plain === '') { continue; }
        // Somebody may have changed the number in the text since it was filled in
        $number = $part['asks'] === 'how_much' ? Text::amount($plain) : (is_numeric($part['value']) ? (float) $part['value'] : null);
        $idea = preg_match('/^@[\p{L}\p{N}_.-]+$/u', $plain) ? Idea::called('person', substr($plain, 1)) : (preg_match('~<a\b[^>]*\shref="(/[^"]+)"~', $part['html'], $link) ? Idea::at(html_entity_decode($link[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')) : null);
        $said[$part['name']] = [mb_substr($plain, 0, 500), $number, (int) $idea?->id];
    }
    return $said;
};
