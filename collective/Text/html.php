<?php
namespace Collective;

/**
 * Returns a translated text with links or other elements in it. The text itself is escaped.
 *
 *     Text::html('Read {rules} & enjoy', ['rules' => Html::a('the rules', ['href' => '/rules'])])  →  'Read <a href="/rules">the rules</a> &amp; enjoy'
 *     Text::html('Hello {name}', ['name' => '<b>'])  →  'Hello &lt;b&gt;'
 */
return function (string $text, array $values = []): Html {
    $parts = preg_split('/\{(\w+)\}/', Text::of($text), -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $part) { if ($i % 2) { $parts[$i] = $values[$part] ?? '{' . $part . '}'; } }
    return Html::join($parts);
};
