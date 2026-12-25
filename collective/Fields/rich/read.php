<?php
namespace Collective;

/**
 * Checks a formatted text and removes everything dangerous from it. A text in Markdown or BBCode is kept as well, so that
 * it can be changed in the same way later.
 *
 *     $field = new Field('text', ['type' => 'rich']);
 *     $field->read('<p onclick="x()">Hello <script>x()</script></p>')  →  '<p>Hello </p>'
 *     $field->read('<p><br></p> &nbsp;')  →  null
 *     $field->read("Fish & chips")  →  '<p>Fish &amp; chips</p>'
 *     $field->read(['text' => 'Hello **you**', 'format' => 'markdown'])['html']  →  '<p>Hello <strong>you</strong></p>'
 */
return function (Field $field, mixed $sent, mixed $before = null): string|array|null {
    $format = is_array($sent) ? (string) ($sent['format'] ?? 'html') : 'html';
    $source = is_array($sent) ? ($sent['text'] ?? '') : $sent;
    // Programs may send a text without any formatting
    if (is_string($sent) && ! preg_match('/<[a-z!\/]|&\w+;|&#/i', $sent)) { $format = 'plain'; }
    if (! is_string($source)) { return null; }
    if ($format === 'auto') { $format = Markup::guess($source); }
    if (strlen($source) > (int) $field->most * 2) { throw new Problem(t('This text is too long.'), $field->name); }
    $html = trim(Markup::clean(Markup::html($source, $format)));
    if (Text::plain($html) === '' && ! preg_match('/<(img|video|audio|iframe|hr|picture|math|svg|input|meter|progress)\b/i', $html)) { return null; }
    return in_array($format, ['markdown', 'bbcode'], true) ? ['html' => $html, 'format' => $format, 'source' => $source] : $html;
};
