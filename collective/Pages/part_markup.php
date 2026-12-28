<?php
namespace Collective;

/** Turns a text from one way of writing into another: from and to are html, markdown, bbcode, plain; "pasted" tidies up what comes from other programs. */
return ['title' => 'Formatted text', 'opens' => static fn (): bool => Kind::isWelcoming(), 'isData' => true, 'starts' => false, 'show' => static function (Page $page): array {
    $text = (string) ($_POST['text'] ?? '');
    $from = (string) ($_POST['from'] ?? 'html');
    $to = (string) ($_POST['to'] ?? 'html');
    if (strlen($text) > 4000000) { throw new Problem(t('This text is too long.'), 'text', 413); }
    $html = match (true) {
        $from === 'pasted' || $from === 'exact' => Markup::pasted($text, $from === 'exact'),
        default => Markup::clean(Markup::html($text, $from === 'auto' ? Markup::guess($text) : $from)),
    };
    if (isset($_POST['shows'])) { return ['text' => Markup::shown(Sentence::shown($html))]; }
    return ['text' => match ($to) { 'markdown', 'bbcode' => Markup::written($html, $to), 'plain' => Markup::written($html, 'plain'), default => $html }];
}];
