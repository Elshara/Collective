<?php
namespace Collective;

/**
 * Shows the tags as links to everything with the same tag.
 *
 *     (new Field('tags', ['type' => 'tags']))->show(['winter garden'])  →  '<span class="tags"><a href="/tag/winter%20garden" rel="tag">#winter garden</a></span>'
 */
return function (Field $field, mixed $value, ?Idea $idea = null): Html {
    return $value ? Html::span(['class' => 'tags'], array_map(static fn ($tag) => Html::a(['href' => Tag::address((string) $tag, $idea), 'rel' => 'tag'], "#$tag"), (array) $value)) : Html::raw('');
};
