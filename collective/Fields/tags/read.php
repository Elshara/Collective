<?php
namespace Collective;

/**
 * Splits what has been typed into tags.
 *
 *     $field = new Field('tags', ['type' => 'tags']);
 *     $field->read('Roses, #winter garden,, roses')  →  ['Roses', 'winter garden']
 *     $field->read(['a', 'b'])  →  ['a', 'b']
 *     $field->read(' , ')  →  null
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $tags = [];
    foreach (is_array($sent) ? $sent : preg_split('/[,;\n]+/', (string) (is_scalar($sent) ? $sent : '')) as $tag) {
        $tag = is_scalar($tag) ? mb_substr(trim(preg_replace('/\s+/u', ' ', \Collective_Text::clean((string) $tag)) ?? '', " #\"'"), 0, 60) : '';
        if ($tag !== '') { $tags[mb_strtolower($tag)] ??= $tag; }
    }
    if (count($tags) > (int) $field->most) { throw new Problem(t('These are too many tags. {most} are enough.', ['most' => (int) $field->most]), $field->name); }
    return array_values($tags) ?: null;
};
