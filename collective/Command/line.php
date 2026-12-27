<?php
namespace Collective;

/**
 * Says an idea in one line, with its number in front, because that is what the next command needs.
 *
 *     $post = make('post', ['title' => 'The roses are out'], ada()); Action::run('reply', $post, ['text' => 'Nice'], ben());
 *     str_replace((string) $post->id, '17', Command::line(Idea::get($post->id)))  →  '17  The roses are out · Ada · just now · 1 comment'
 *     str_replace((string) ada()->id, '3', Command::line(ada()))  →  '3  Ada · @ada'
 */
return function (Idea $idea): string {
    $states = ['draft' => 'Draft', 'waiting' => 'Waiting for approval', 'scheduled' => 'Scheduled', 'hidden' => 'Hidden', 'deleted' => 'Deleted'];
    return implode(' · ', array_filter(["$idea->id  " . $idea->headline(90), html_entity_decode(strip_tags((string) $idea->brief()), ENT_QUOTES | ENT_HTML5, 'UTF-8'), isset($states[$idea->state]) ? t($states[$idea->state]) : '']));
};
