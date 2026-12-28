<?php
namespace Collective;

/**
 * Works out what an idea takes over from what it is in, or from what it answers:
 *
 *     around      the space in which it is, however deep; a space is around itself
 *     circle      whose friends and followers are meant
 *     audience    who may see it
 *     gate        the idea for which somebody has chosen this, and which it follows; 0 if it is chosen for this one
 *     state       "away" as long as what it is in cannot be seen: a draft, or something hidden or deleted
 *
 * Answers follow what they answer. What is in an album, a folder or any other idea follows it, unless its author has
 * chosen something else; what somebody has put into an idea of another person always follows. In a space everybody
 * chooses, but nobody can show more people what is in it than the space allows. An empty audience means that nobody has
 * chosen: then its format says it, or the space, or the network. In a draft it stays empty, until somebody chooses, also if it is
 * thrown away and fetched back.
 *
 * Both are rows of the table: the idea, and what it is in or what it answers.
 *
 *     $row = ['id' => 5, 'kind' => 'photo', 'person' => 1, 'parent' => 0, 'gate' => 0, 'circle' => 1, 'audience' => '', 'state' => 'public'];
 *     $album = ['id' => 4, 'kind' => 'album', 'person' => 1, 'around' => 0, 'gate' => 0, 'circle' => 1, 'audience' => 'friends', 'state' => 'draft'];
 *     Idea::inherit($row, $album)  →  ['around' => 0, 'circle' => 1, 'audience' => 'friends', 'gate' => 4, 'state' => 'away']
 *     Idea::inherit(['audience' => 'me'] + $row, $album)['audience']  →  'me'
 *     Idea::inherit(['audience' => 'everyone', 'person' => 2] + $row, $album)['audience']  →  'friends'
 *     Idea::inherit(['audience' => 'friends', 'person' => 2, 'gate' => 4] + $row, null)['audience']  →  'me'
 *     Idea::inherit($row, null)['audience']  →  'everyone'
 *     Idea::inherit(['state' => 'draft'] + $row, null)['audience']  →  ''
 *     Setting::set('privacy', 'chosen');
 *     Idea::inherit($row, null)['audience']  →  'members'
 */
return function (array $row, ?array $above): array {
    static $isSpace = null;
    $isSpace ??= static fn (?array $one): bool => $one && Kinds::find((string) $one['kind'])?->class === 'Space';
    $around = (int) ($isSpace($row) ? $row['id'] : ($isSpace($above) ? $above['id'] : ($above['around'] ?? 0)));
    $audience = (string) $row['audience'];
    $isInside = $above && ! $isSpace($above);
    if ($above && (int) $row['parent'] || $isInside && ((int) $row['gate'] || $audience === '' || (int) $row['person'] !== (int) $above['person'] && $audience !== 'me')) {
        [$circle, $audience, $gate] = [(int) ($above['circle'] ?: $above['person']), (string) $above['audience'], (int) ($above['gate'] ?: $above['id'])];
    } else {
        [$circle, $gate] = [(int) $row['person'], 0];
        // It followed something of somebody else: their friends are not the friends of its author
        if ((int) $row['gate'] && (int) $row['circle'] !== $circle && in_array($audience, ['followers', 'friends'], true)) { $audience = 'me'; }
        $space = Idea::get($isSpace($above) ? (int) $above['id'] : ($isSpace($row) ? 0 : $around));
        $limit = $space instanceof Space ? $space->limit() : 'everyone';
        if ($audience === '' && ! in_array($row['state'], ['draft', 'deleted'], true)) { $audience = Kind::sees((string) $row['kind']) ?: ($space instanceof Space ? $limit : Network::audience()); }
        if ($limit === 'place' && in_array($audience, ['everyone', 'members', 'followers', 'friends'], true)) { $audience = 'place'; }
        if ($limit === 'members' && $audience === 'everyone') { $audience = 'members'; }
        if ($audience === 'place' && ! $around && ! $isSpace($row)) { $audience = 'me'; }
    }
    $state = (string) $row['state'];
    if ($state === 'away' && (! $above || $above['state'] === 'public')) { $state = 'public'; }
    elseif ($state === 'public' && $above && $above['state'] !== 'public') { $state = 'away'; }
    return ['around' => $around, 'circle' => $circle, 'audience' => $audience, 'gate' => $gate, 'state' => $state];
};
