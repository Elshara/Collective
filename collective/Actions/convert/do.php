<?php
namespace Collective;

/**
 * Changes the kind. Fields with the same name stay; values for which there is no field are kept, but not shown. An
 * answer becomes something of its own, and takes its answers along.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     Action::run('convert', $post, ['kind' => 'article'], ada());
 *     [$post->kind, $post->title, Idea::get($post->id)->kind]  →  ['article', 'Roses', 'article']
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    if (! $person->may('publish', (string) $values['kind'])) { throw new Problem(t('You are not allowed to post this.'), 'kind', 403); }
    if ($idea->parent) { Idea::detach($idea); }
    $idea->kind = (string) $values['kind'];
    if ($idea->title === '') { $idea->title = Text::excerpt($idea->text, 80); }
    $idea->save();
    $outcome->go = $idea->url();
};
