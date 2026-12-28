<?php
namespace Collective;

/**
 * Connects two ideas. If they are connected already, the value is changed. Returns whether the link is new.
 *
 *     $post = make('post');
 *     Link::add(ada()->id, 'likes', $post->id, '👍')  →  true
 *     Link::add(ada()->id, 'likes', $post->id, '🎉')  →  false
 *     Link::value(ada()->id, 'likes', $post->id)  →  '🎉'
 */
return function (int $source, string $relation, int $target, string $value = '', ?float $number = null, ?array $data = null): bool {
    $row = ['value' => mb_substr($value, 0, 100), 'number' => $number, 'data' => $data === null ? null : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    $key = ['source' => $source, 'relation' => $relation, 'target' => $target];
    Person::forgetRoles();
    if (Step::$open) { Step::connects($source, $relation, $target); }
    Link::learn($source, $relation, $target, $row['value']);
    $isNew = Db::insertIgnore('link', $key + $row + ['created' => time()]);
    if (! $isNew) { Db::update('link', $row, $key); }
    if ($relation === 'holds') { Idea::$tallies = []; Idea::get($source)?->repaint(); }
    unset(Button::$counts[$target]);
    return (bool) $isNew;
};
