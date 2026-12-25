<?php
namespace Collective;

/**
 * Accepts an address, or the code that a website offers for embedding.
 *
 *     $field = new Field('embed', ['type' => 'embed']);
 *     $field->read('https://www.youtube.com/watch?v=dQw4w9WgXcQ')  →  'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
 *     $field->read('')  →  null
 *     $field->read('hello')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '') { return null; }
    if ($text[0] === '<') { return Embed::fromCode($text)?->html() ?? throw new Problem(t('This code cannot be used here. Please try the address of the page.'), $field->name); }
    return (Fields::get('web')->part('read'))($field, $text, $before);
};
