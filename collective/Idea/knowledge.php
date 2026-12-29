<?php
namespace Collective;

/**
 * Returns what is known about an idea, one thing after the other, each with the place to which it leads: what it is, who has made it and when, where it is, who can see it,
 * its tags, and how many have answered, reacted or looked. Pages/details.php shows it.
 *
 *     $album = make('album', ['title' => 'Summer'], ada());
 *     $photo = make('photo', ['title' => 'Rose', 'place' => $album->id, 'tags' => ['red', 'garden'], 'published' => 3600, 'replies' => 2, 'views' => 12], ada());
 *     Person::current(ben());
 *     $known = array_column(Idea::knowledge($photo), null, 'title');
 *     [$known['What it is']['is'], $known['Made by']['is'], $known['Published']['is'], $known['In']['is'], $known['Who can see it']['is']]  →  ['Photo', 'Ada', '1 January 1970, 01:00', 'Summer', 'Everyone who can see “Summer” can see it']
 *     [array_column($known['Tags']['holds'], 'title'), array_column($known['How many']['holds'], 'title')]  →  [['#red', '#garden'], ['2 comments', '12 views']]
 *     $known['Made by']['address']  →  '/@ada'
 *
 * Of a person or a space, it is how many follow them, or belong to it. What somebody must not see is not told.
 *
 *     array_column(Idea::knowledge(ada()), 'title')  →  ['What it is', 'Here since', 'Who can see it', 'How many']
 *     $secret = make('collection', ['title' => 'Secret', 'audience' => 'me'], ada()); $secret->add($photo);
 *     in_array('Secret', array_column(Idea::knowledge($photo), 'is'), true)  →  false
 */
return function (Idea $idea): array {
    $person = Person::current();
    $word = $idea->word();
    $isPerson = $idea instanceof Person;
    [$rows, $many] = [[], []];
    $say = static function (string $title, string $is, string $icon, ?string $address = null, array $more = []) use (&$rows): void { $rows[] = $more + array_filter(['title' => $title, 'is' => $is, 'icon' => $icon, 'address' => $address], static fn ($one) => $one !== null); };
    $say(t('What it is'), $word->called('One'), (string) $word->icon, Kind::leads($word));
    if (! $isPerson) { $say(t('Made by'), $idea->author()->title, 'user', $idea->author()->leads()); }
    if ($idea->state !== 'public') { $say(t('State'), View::nameOf('state', $idea->state), 'circle-dot'); }
    if ($idea->published || $isPerson) { $say($isPerson ? t('Here since') : t('Published'), Time::date($isPerson ? $idea->created : $idea->published, $isPerson ? 'j F Y' : null), 'calendar'); }
    if (! $isPerson && $idea->changed > $idea->published + 60) { $say(t('Changed'), Time::date($idea->changed), 'pencil'); }
    // Where it is: in its album or its space, and in the collections of others as far as this person can see them
    $holder = $idea->place ? Idea::get($idea->place) : null;
    $in = ($holder && $holder->leads() ? [$holder->id => $holder] : []) + array_slice($idea->homes(), 0, 6, true);
    foreach ($in as $one) { $say(array_key_first($in) === $one->id ? t('In') : t('Also in'), $one->headline(60), (string) $one->word()->icon, $one->leads()); }
    if ($idea->parent && ($about = Idea::get($idea->parent))?->leads()) { $say(t('An answer to'), $about->headline(60), 'reply', $about->leads()); }
    if (($who = Idea::shownTo($idea)) !== '') { $mayChange = $person->may('edit', $idea); $say(t('Who can see it'), $who, 'eye', $mayChange ? "/do/edit?about=$idea->id&step=audience&_alone=1" : null, $mayChange ? ['asks' => true] : []); }
    if ($tags = $idea->tags()) { $say(t('Tags'), implode(', ', $tags), 'tags', null, ['holds' => array_map(static fn ($tag) => ['title' => "#$tag"] + array_filter(['address' => Tag::address($tag, $idea)]), array_values($tags))]); }
    // How many
    $url = $idea->url();
    if ($isPerson) { $many[] = ['title' => $idea->followers ? Text::count($idea->followers, 'One person follows', '{n} people follow') : t('Nobody follows yet'), 'address' => "$url/followers"]; }
    if ($idea instanceof Space) { $many[] = ['title' => Text::count($idea->members, 'One member', '{n} members'), 'address' => "$url/members"]; }
    if ($amount = $word->holds && ! $isPerson ? $idea->amount() : '') { $many[] = ['title' => $amount]; }
    if ($idea->replies) { $many[] = ['title' => Actions::get('reply')->called('count', ['n' => $idea->replies], $idea), 'address' => "$url#talk"]; }
    if ($idea->reactions) { $many[] = ['title' => Text::count($idea->reactions, 'One reaction', '{n} reactions'), 'address' => "/reactions?of=$idea->id", 'asks' => true]; }
    if ($idea->shares) { $many[] = ['title' => Text::count($idea->shares, 'Shared once', 'Shared {n} times')]; }
    if ($idea->views) { $many[] = ['title' => Text::count($idea->views, 'One view', '{n} views')]; }
    if ($many) { $say(t('How many'), implode(', ', array_column($many, 'title')), 'hash', null, ['holds' => $many]); }
    return $rows;
};
