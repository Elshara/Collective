<?php
namespace Collective;

/**
 * Puts answers into the blanks of a text. Blanks without an answer stay open for others. With $isPlain for texts that are
 * not HTML, such as titles.
 *
 *     Sentence::fill('<p>I like {{flower}} and ___ &amp; ran {{how much: km}}</p>', ['flower' => 'red & white roses', 'km' => 42])  →  '<p>I like <data class="filled" value="flower">red &amp; white roses</data> and ___ &amp; ran <data class="filled" value="how much: km = 42">42 km</data></p>'
 *     Sentence::fill('Me & {{who}}', ['who' => '@ben'], true)  →  'Me & @ben'
 *     $rose = make('photo', ['title' => 'My rose']);
 *     Sentence::fill('Look: ___', ['1' => "#$rose->id"]) === "Look: <data class=\"filled\" value=\"\"><a href=\"/photos/$rose->id-my-rose\">My rose</a></data>"  →  true
 */
return function (string $text, array $values, bool $isPlain = false): string {
    $result = '';
    foreach (Sentence::parts($isPlain ? htmlspecialchars($text, ENT_NOQUOTES) : $text) as $part) {
        if (is_string($part)) { $result .= $part; continue; }
        if ($part['isFilled']) { $result .= '<data class="filled" value="' . htmlspecialchars($part['written'] . ($part['value'] === null ? '' : ' = ' . $part['value'])) . "\">$part[html]</data>"; continue; }
        $value = $values[$part['name']] ?? null;
        if ($value === null || $value === '' || $value === []) { $result .= $part['written'] === '' ? '___' : '{{' . htmlspecialchars($part['written'], ENT_NOQUOTES) . '}}'; continue; }
        [$shown, $exact] = Sentence::answer($part, $value);
        $result .= $isPlain ? Text::plain($shown) : Html::data(['class' => 'filled', 'value' => trim($part['written'] . ($exact === null ? '' : " = $exact"))], $shown);
    }
    return $isPlain ? html_entity_decode($result, ENT_QUOTES | ENT_HTML5, 'UTF-8') : $result;
};
