<?php
namespace Collective;

/**
 * Says what has become of something that somebody has just published: where it is now, and who can see it.
 *
 *     $say = static fn (array $values) => Idea::arrived(make('post', $values, ada()));
 *     [$say([]), $say(['audience' => 'friends']), $say(['audience' => 'me'])]  →  ['Published. Everyone can see it.', 'Published. Friends can see it.', 'Saved. Only you can see it.']
 *     [$say(['state' => 'draft']), $say(['state' => 'waiting'])]  →  ['Saved as a draft.', 'Thank you. It appears as soon as somebody has looked at it.']
 *     $album = make('album', ['title' => 'Summer'], ada());
 *     Idea::arrived(make('photo', ['place' => $album->id], ada()), $album)  →  'Added to “Summer”.'
 */
return function (Idea $idea, ?Idea $holder = null): string {
    return match (true) {
        $idea->state === 'waiting' => t('Thank you. It appears as soon as somebody has looked at it.'),
        $idea->state === 'draft' => t('Saved as a draft.'),
        $idea->audience === 'me' => t('Saved. Only you can see it.'),
        $idea->state === 'scheduled' => t('It appears on {time}.', ['time' => Time::date($idea->published)]),
        $holder && ! $holder instanceof Space && ! $holder instanceof Person => t('Added to {titles}.', ['titles' => Text::titles([$holder])]),
        default => ($who = Idea::shownTo($idea)) === '' ? t('Published.') : t('Published. {who}.', ['who' => $who]),
    };
};
