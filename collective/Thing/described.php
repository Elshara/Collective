<?php
namespace Collective;

/**
 * Describes a thing for search engines, in the words of schema.org. A kind can add what only it knows ("describes").
 *
 *     $facts = Thing::described(make('article', ['title' => 'Winter', 'text' => '<p>Snow</p>'], ada()));
 *     [$facts['@type'], $facts['headline'], $facts['author']['name']]  →  ['Article', 'Winter', 'Ada']
 *     Thing::described(make('event', ['title' => 'Picnic', 'time' => ['from' => 1800000000], 'spot' => ['address' => 'Park']]))['startDate']  →  '2027-01-15T08:00:00Z'
 */
return function (Thing $thing): array {
    $kind = $thing->word();
    $origin = Request::origin();
    $full = static fn (string $url) => str_starts_with($url, '/') ? $origin . $url : $url;
    if ($thing->kind === 'person') {
        return ['@type' => 'ProfilePage', 'dateCreated' => Time::iso($thing->created), 'mainEntity' => array_filter(['@type' => 'Person', 'name' => $thing->title, 'alternateName' => "@$thing->name", 'identifier' => (string) $thing->id, 'url' => $thing->url(true), 'description' => Text::excerpt($thing->text, 300), 'image' => $thing->picture === '' ? null : $full($thing->picture), 'sameAs' => $thing->web ? [$thing->web] : null,
            'interactionStatistic' => ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/FollowAction', 'userInteractionCount' => $thing->followers]])];
    }
    $author = $thing->author();
    $facts = array_filter(['@type' => (string) $kind->schema, '@id' => $thing->url(true), 'url' => $thing->url(true), in_array($kind->schema, ['Article', 'SocialMediaPosting', 'DiscussionForumPosting', 'JobPosting'], true) ? 'headline' : 'name' => $thing->headline(110),
        'description' => $thing->summary ?: Text::excerpt($thing->text, 300), 'image' => $thing->picture === '' ? null : [$full($thing->picture)], 'inLanguage' => $thing->language ?: null, 'keywords' => $thing->tags() ? implode(', ', $thing->tags()) : null,
        'author' => $author->id ? ['@type' => 'Person', 'name' => $author->title, 'url' => $author->url(true)] : null, 'datePublished' => $thing->published ? Time::iso($thing->published) : null, 'dateModified' => $thing->edited ? Time::iso((int) $thing->edited) : null,
        'aggregateRating' => $thing->rating ? ['@type' => 'AggregateRating', 'ratingValue' => round($thing->rating, 1), 'ratingCount' => array_sum(Link::count($thing->id, 'rates')), 'bestRating' => 5] : null,
        'interactionStatistic' => array_values(array_filter([$thing->reactions ? ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => $thing->reactions] : null, $thing->replies ? ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/CommentAction', 'userInteractionCount' => $thing->replies] : null]))], static fn ($value) => $value !== null && $value !== '' && $value !== []);
    if (in_array($kind->schema, ['DiscussionForumPosting', 'SocialMediaPosting'], true)) { $facts['text'] = Text::excerpt($thing->text, 5000); if ($thing->replies) { $facts['commentCount'] = $thing->replies; } }
    if (isset($thing->time['from'])) {
        $facts['startDate'] = Time::iso((int) $thing->time['from']);
        if (! empty($thing->time['to'])) { $facts['endDate'] = Time::iso((int) $thing->time['to']); }
        $facts['eventStatus'] = 'https://schema.org/EventScheduled';
        $facts['eventAttendanceMode'] = 'https://schema.org/' . (['online' => 'OnlineEventAttendanceMode', 'both' => 'MixedEventAttendanceMode'][$thing->where] ?? 'OfflineEventAttendanceMode');
    }
    if (is_array($thing->spot) && ! empty($thing->spot['address'])) { $facts[$kind->schema === 'Event' ? 'location' : 'contentLocation'] = ['@type' => 'Place', 'name' => $thing->spot['address'], 'address' => $thing->spot['address']]; }
    elseif ($kind->schema === 'Event' && $thing->online) { $facts['location'] = ['@type' => 'VirtualLocation', 'url' => $thing->url(true)]; }
    if (is_array($thing->price)) { $facts['offers'] = ['@type' => 'Offer', 'price' => $thing->price['amount'], 'priceCurrency' => $thing->price['currency'], 'url' => $thing->url(true), 'availability' => 'https://schema.org/' . ($thing->stock === 0 ? 'SoldOut' : 'InStock')]; }
    if ($kind->can('describes')) { $facts = array_filter($kind->describes($thing, $full) + $facts, static fn ($value) => $value !== null); }
    return $facts;
};
