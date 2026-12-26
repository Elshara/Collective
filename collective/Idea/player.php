<?php
namespace Collective;

/**
 * Returns the player of another website that an idea shows, or null.
 *
 *     Idea::player(make('video', ['title' => 'A film', 'from' => 'web', 'embed' => 'https://vimeo.com/76979871']))->provider  →  'Vimeo'
 *     Idea::player(make('video', ['title' => 'A film', 'from' => 'file', 'embed' => 'https://vimeo.com/76979871']))  →  null
 *     Idea::player(make('photo', ['title' => 'No film']))  →  null
 */
return function (Idea $idea): ?Embed {
    foreach (Field::all($idea->kind) as $name => $field) {
        $value = $field->type()->is('embed') ? $idea->data[$name] ?? '' : '';
        if (! is_string($value) || $value === '' || ! $field->applies($idea->data + $idea->row())) { continue; }
        return $value[0] === '<' ? Embed::fromCode($value) : Embed::fromUrl($value);
    }
    return null;
};
