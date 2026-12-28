<?php
namespace Collective;

/**
 * Describes an idea for search engines, in the words of schema.org. A kind can add what only it knows ("describes").
 *
 *     $facts = Idea::described(make('article', ['title' => 'Winter', 'text' => '<p>Snow</p>'], ada()));
 *     [$facts['@type'], $facts['headline'], $facts['author']['name']]  →  ['Article', 'Winter', 'Ada']
 *     Idea::described(make('event', ['title' => 'Picnic', 'time' => ['from' => 1800000000], 'spot' => ['address' => 'Park']]))['startDate']  →  '2027-01-15T08:00:00Z'
 *
 * What is in it belongs to it, as far as everybody may see it. Nothing but photos make a gallery.
 *
 *     $folder = make('folder'); make('post', ['title' => 'Bees', 'place' => $folder->id]); make('post', ['title' => 'Secret', 'place' => $folder->id, 'audience' => 'me']);
 *     array_column(Idea::described($folder)['hasPart'], 'name')  →  ['Bees']
 *     $album = make('album'); make('photo', ['title' => 'Our garden', 'place' => $album->id, 'image' => ['url' => '/files/a.jpg', 'type' => 'image/jpeg']]);
 *     [Idea::described($album)['@type'], Idea::described($album)['associatedMedia'][0]['name']]  →  ['ImageGallery', 'Our garden']
 */
return function (Idea $idea): array {
    $kind = $idea->word();
    $origin = Request::origin();
    $full = static fn (string $url) => str_starts_with($url, '/') ? $origin . $url : $url;
    if ($idea->kind === 'person') {
        return ['@type' => 'ProfilePage', 'dateCreated' => Time::iso($idea->created), 'mainEntity' => array_filter(['@type' => 'Person', 'name' => $idea->title, 'alternateName' => "@$idea->name", 'identifier' => (string) $idea->id, 'url' => $idea->url(true), 'description' => Text::excerpt($idea->text, 300), 'image' => $idea->picture === '' ? null : $full($idea->picture), 'sameAs' => $idea->web ? [$idea->web] : null,
            'interactionStatistic' => ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/FollowAction', 'userInteractionCount' => $idea->followers]])];
    }
    $author = $idea->author();
    $facts = array_filter(['@type' => (string) $kind->schema, '@id' => $idea->url(true), 'url' => $idea->url(true), in_array($kind->schema, ['Article', 'SocialMediaPosting', 'DiscussionForumPosting', 'JobPosting'], true) ? 'headline' : 'name' => $idea->headline(110),
        'description' => $idea->summary ?: Text::excerpt($idea->text, 300), 'image' => $idea->picture === '' ? null : [$full($idea->picture)], 'inLanguage' => $idea->language ?: null, 'keywords' => $idea->tags() ? implode(', ', $idea->tags()) : null,
        'author' => $author->id ? array_filter(['@type' => 'Person', 'name' => $author->title, 'url' => $author->isOpen() ? $author->url(true) : null]) : null, 'datePublished' => $idea->published ? Time::iso($idea->published) : null, 'dateModified' => $idea->edited ? Time::iso((int) $idea->edited) : null,
        'aggregateRating' => $idea->rating ? ['@type' => 'AggregateRating', 'ratingValue' => round($idea->rating, 1), 'ratingCount' => array_sum(Link::count($idea->id, 'rates')), 'bestRating' => 5] : null,
        'interactionStatistic' => array_values(array_filter([$idea->reactions ? ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/LikeAction', 'userInteractionCount' => $idea->reactions] : null, $idea->replies ? ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/CommentAction', 'userInteractionCount' => $idea->replies] : null]))], static fn ($value) => $value !== null && $value !== '' && $value !== []);
    if (in_array($kind->schema, ['DiscussionForumPosting', 'SocialMediaPosting'], true)) { $facts['text'] = Text::excerpt($idea->text, 5000); if ($idea->replies) { $facts['commentCount'] = $idea->replies; } }
    if (isset($idea->time['from'])) {
        $facts['startDate'] = Time::iso((int) $idea->time['from']);
        if (! empty($idea->time['to'])) { $facts['endDate'] = Time::iso((int) $idea->time['to']); }
        $facts['eventStatus'] = 'https://schema.org/EventScheduled';
        $facts['eventAttendanceMode'] = 'https://schema.org/' . (['online' => 'OnlineEventAttendanceMode', 'both' => 'MixedEventAttendanceMode'][$idea->where] ?? 'OfflineEventAttendanceMode');
    }
    if (is_array($idea->spot) && ! empty($idea->spot['address'])) { $facts[$kind->schema === 'Event' ? 'location' : 'contentLocation'] = ['@type' => 'Place', 'name' => $idea->spot['address'], 'address' => $idea->spot['address']]; }
    elseif ($kind->schema === 'Event' && $idea->online) { $facts['location'] = ['@type' => 'VirtualLocation', 'url' => $idea->url(true)]; }
    if (is_array($idea->price)) { $facts['offers'] = ['@type' => 'Offer', 'price' => $idea->price['amount'], 'priceCurrency' => $idea->price['currency'], 'url' => $idea->url(true), 'availability' => 'https://schema.org/' . ($idea->stock === 0 ? 'SoldOut' : 'InStock')]; }
    // Works can have parts; events, products, jobs and undertakings cannot, in the words of schema.org. A button is no work: it has no such word
    $tally = in_array($kind->schema, ['Event', 'Product', 'JobPosting', 'Project', 'Organization', 'Action'], true) ? [] : array_merge(...array_values($idea->parts()));
    $tally = array_filter($tally, static fn ($name) => (string) Kinds::get($name)->schema !== '', ARRAY_FILTER_USE_KEY);
    if ($tally && ($parts = (new Find($idea->within(['kinds' => array_keys($tally)]), Person::guest()))->ideas(20))) {
        $isGallery = $kind->schema === 'Collection' && ! array_filter($parts, static fn ($one) => $one->picture === '' || ! $one->word()->is('photo'));
        if ($isGallery) { $facts['@type'] = 'ImageGallery'; }
        $facts[$isGallery ? 'associatedMedia' : 'hasPart'] = array_values(array_map(static fn ($one) => array_filter(['@type' => (string) $one->word()->schema, 'name' => $one->headline(110), 'url' => $one->url(true), 'contentUrl' => $isGallery ? $full($one->picture) : null]), $parts));
    }
    if ($kind->can('describes')) { $facts = array_filter($kind->describes($idea, $full) + $facts, static fn ($value) => $value !== null); }
    return $facts;
};
