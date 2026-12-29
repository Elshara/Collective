<?php
/* Before the first question stands what is going to be asked, for everybody who may begin: also for visitors, once something has been opened for them. */

require_once NF_APP_BASE . '/test/visit.php';
$see = static function (string $path, Person $person): string { [$status, $text] = visit($path, $person); return "$status " . trim((string) preg_replace('~\s+~', ' ', html_entity_decode(strip_tags((string) preg_replace(['~(?=<)~', '~^.*<main\b[^>]*>~s', '~</main>.*$~s', '~<svg.*?</svg>~s'], ' ', $text))))); };
$has = static fn (string $text, string ...$parts): array => array_values(array_filter($parts, static fn ($part) => ! str_contains($text, $part)));

// A member: what it is, what is asked and why, where one goes on, the way back, and how to do without it
$has($see('/do/publish?kind=event', ada()), '200 File › New New event', '2 questions', 'Start Back to the menu', 'What is it called?', 'Needed', 'Always begin with the first question')  →  []

// Nothing is asked before somebody goes on, and then it is the first question
[str_contains($see('/do/publish?kind=event', ada()), 'Next'), str_contains($see('/do/publish?kind=event&step=title', ada()), 'Next')]  →  [false, true]

// Whoever does not want it begins with the first question
$quick = person_called('Emil'); Choice::set($quick, 'reading', ['starts' => false]);
str_contains($see('/do/publish?kind=event', $quick), 'Question 1 of 2')  →  true

// Visitors get nothing that has not been opened for them, and the same as everybody where it has. They keep no choices of their own
substr($see('/do/publish?kind=event', Person::guest()), 0, 3)  →  '401'
welcomes('event', 'publish');
$text = $see('/do/publish?kind=event', Person::guest());
$has($text, '200 File › New New event', '2 questions', 'Start Back to the menu')  →  []
str_contains($text, 'Always begin with the first question')  →  false
