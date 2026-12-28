<?php
namespace Collective;

/**
 * Puts something on a page. A text stands there at once; everything else has questions of its own, and comes when they are answered. The first
 * page of the network begins with the first thing that is put on it: nobody else sees it until somebody has said who can.
 *
 *     $page = make('page', ['title' => 'Welcome', 'text' => ''], olivia()); $say = static fn (array $values, Person $person) => Action::run('build', null, $values + ['add' => '1'], $person);
 *     $outcome = $say(['onto' => 'text', 'page' => $page->id, 'words' => 'Come on **Sunday**'], olivia());
 *     [$outcome->message, $outcome->go]  →  ['Added to “Welcome”.', $page->url() . '#idea-' . $page->held()[0]]
 *     Idea::get($page->held()[0])->text  →  '<p>Come on <strong>Sunday</strong></p>'
 *     $say(['onto' => 'text', 'page' => $page->id], olivia())->go === "/do/publish?kind=text&place=$page->id"  →  true
 *     $say(['onto' => 'view', 'page' => $page->id, 'words' => 'Red things'], olivia())->go === "/do/publish?kind=view&place=$page->id&title=Red%20things"  →  true
 *     $say(['onto' => 'text', 'page' => $page->id, 'words' => 'Me too'], ada())->isGood()  →  false
 *
 *     $outcome = $say(['onto' => 'text', 'page' => 'first', 'words' => 'Hello'], olivia()); $first = Home::begun();
 *     [$first->title === Setting::get('name'), count($first->held()), $outcome->message]  →  [true, 1, "Added to “{$first->title}”. Nobody else can see this page yet."]
 *     $say(['onto' => 'text', 'page' => 'first', 'words' => 'Hello'], ada())->isGood()  →  false
 */
return static function (string $name, ?Idea $page, string $words, array $files, Person $person, Outcome $outcome): void {
    $kind = Kind::pieces()[$name] ?? null;
    if (! $kind || ! $page || $page->id && ($page->kind !== 'page' || ! $person->may('fill', $page))) { throw new Problem(t('This is not possible here.'), 'words'); }
    if (! $page->id) {
        $page->save();
        History::add($person, 'publish', $page, ['_made' => [$page->id]]);
        Setting::change(['start' => $page->url()], $first = new Outcome(Actions::get('start_with')));
        History::add($person, 'start_with', null, $first->was, $first->became);
    }
    if ($name !== 'text' || $words === '' && ! $files) {
        $first = (string) strtok($words, "\n");
        $outcome->go = '/do/publish?' . http_build_query(array_filter(['kind' => $name, 'place' => $page->id, 'title' => mb_strlen($first) < 100 ? $first : '']), '', '&', PHP_QUERY_RFC3986);
        return;
    }
    $done = Action::run('publish', null, ['kind' => $name, 'text' => Markup::html($words, Markup::guess($words)), 'files' => $files, 'place' => $page->id], $person);
    if (! $done->isGood()) { throw new Problem($done->message ?: implode(' ', $done->problems), 'words'); }
    [$outcome->step, $outcome->go, $outcome->message] = [$done->step, $done->go, $done->message . ($page->state === 'draft' ? ' ' . t('Nobody else can see this page yet.') : '')];
};
