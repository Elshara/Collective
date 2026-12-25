<?php
namespace Collective;

/**
 * Shows a link.
 *
 *     (new Field('web', ['type' => 'web']))->show('https://www.example.com/')  →  '<a href="https://www.example.com/" rel="nofollow ugc noopener">example.com</a>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    if (! is_string($value) || $value === '') { return Html::raw(''); }
    return Html::a(['href' => $value, 'rel' => 'nofollow ugc noopener' . ($thing?->kind === 'person' ? ' me' : '')], mb_strimwidth(preg_replace('@^https?://(www\.)?|/$@i', '', $value), 0, 60, '…'));
};
