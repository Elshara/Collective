<?php
namespace Collective;

/**
 * Changes the kind. Fields with the same name stay; values for which there is no field are kept, but not shown. An
 * answer becomes something of its own, and takes its answers along.
 *
 *     $post = make('post', ['title' => 'Roses'], ada());
 *     Action::run('convert', $post, ['kind' => 'article'], ada());
 *     [$post->kind, $post->title, Thing::get($post->id)->kind]  →  ['article', 'Roses', 'article']
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    if (! $person->may('publish', (string) $values['kind'])) { throw new Problem(t('You are not allowed to post this.'), 'kind', 403); }
    if ($thing->parent) { Thing::detach($thing); }
    $thing->kind = (string) $values['kind'];
    if ($thing->title === '') { $thing->title = Text::excerpt($thing->text, 80); }
    $thing->save();
    $outcome->go = $thing->url();
};
