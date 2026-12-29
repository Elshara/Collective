<?php /* What a thing is, and what a function does, stands on a page of its own; and nobody learns there what they must not see. */

require_once NF_APP_BASE . '/test/visit.php';
$album = make('album', ['title' => 'Summer'], ada());
$photo = make('photo', ['title' => 'Rose', 'place' => $album->id, 'tags' => ['red'], 'replies' => 2, 'views' => 12], ada());
$secret = make('post', ['title' => 'Only mine', 'audience' => 'me'], ada());
$see = static function (string $path, Person $person): string { [$status, $text] = visit($path, $person); return "$status " . trim((string) preg_replace('~\s+~', ' ', html_entity_decode(strip_tags((string) preg_replace(['~(?=<)~', '~^.*<main\b[^>]*>~s', '~</main>.*$~s', '~<svg.*?</svg>~s'], ' ', $text))))); };
$has = static fn (string $text, string ...$parts): array => array_values(array_filter($parts, static fn ($part) => ! str_contains($text, $part)));

// The details of a thing: the way in the menu, its name, and what is known about it
$has($see("/details?about=$photo->id", ben()), '200 Local › Information Rose', 'What it is Photo', 'In Summer', '2 comments', '12 views')  →  []
$has($see('/details?of=%2Fphotos', Person::guest()), '200 Photos', 'How many 1')  →  []
array_map(static fn ($path) => substr($see($path, ben()), 0, 3), ["/details?about=$secret->id", '/details?about=987654', '/details?of=%2Fsettings'])  →  ['404', '404', '404']

// What a function does: before it is done, with the function itself at hand
$says = static fn (string $what, Person $person, string $more = '') => $see('/function?what=' . rawurlencode($what) . $more, $person);
$has($says('deed:pin', ada(), "&about=$photo->id"), '200 Local › Organise Pin', 'It works at once. “Undo” takes it back.', 'The same in a terminal')  →  []
(bool) Idea::get($photo->id)->pinned  →  false
$has($says('add:event', ada()), '200 File › New Event', 'It asks first')  →  []
$has($says('deed:pin', ada()), 'where something is open')  →  []

// What somebody cannot know of does not exist
array_map(static fn ($what) => substr($says($what, ben()), 0, 3), ["idea:$secret->id", 'do:shape_network', 'rubbish', ''])  →  ['404', '404', '404', '404']
substr($says("idea:$secret->id", Person::guest()), 0, 3)  →  '404'
