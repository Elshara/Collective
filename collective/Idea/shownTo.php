<?php
namespace Collective;

/**
 * Says in one sentence who can see an idea. Of a draft it says who will see it as soon as it is published, or nothing as long as
 * somebody still has to say it.
 *
 *     [Idea::shownTo(make('post')), Idea::shownTo(make('post', ['audience' => 'friends']))]  →  ['Everyone can see it', 'Friends can see it']
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada()); $photo = make('photo', ['place' => $album->id, 'state' => 'draft'], ada());
 *     Idea::shownTo($photo)  →  'Everyone who can see “Summer” can see it'
 *     $space = make('space', ['title' => 'Gardeners', 'contents' => 'insiders'], ada());
 *     Idea::shownTo(make('post', ['place' => $space->id, 'state' => 'draft'], ada()))  →  'Everyone in “Gardeners” can see it'
 *     Setting::set('privacy', 'chosen');
 *     $draft = make('post', ['state' => 'draft'], ada());
 *     [Idea::shownTo($draft), Idea::shownTo($draft->set(['audience' => 'members']))]  →  ['', 'Members can see it']
 */
return function (Idea $idea): string {
    if ($idea->state === 'draft') {
        if (isset(Talk::missing($idea)['audience'])) { return ''; }
        $idea = clone $idea;
        $idea->state = 'public';
        Idea::place($idea);
    }
    $holder = $idea->gate ? Idea::get($idea->gate) : null;
    if ($holder) { return t('Everyone who can see “{title}” can see it', ['title' => $holder->headline(50)]); }
    $space = $idea->audience === 'place' ? Space::around($idea) : null;
    return $space ? t('Everyone in “{title}” can see it', ['title' => $space->headline(50)]) : t((string) (Fields::get('audience')->says[$idea->audience] ?? ''));
};
