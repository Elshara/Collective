<?php
namespace Collective;

/**
 * Describes the question how wide something stands on a page. It is the same for everything that people put on one.
 *
 *     array_keys(Field::width()['options'])  →  ['three_quarters', 'two_thirds', 'half', 'third', 'quarter']
 *     isset(Field::all('view')['width'], Field::all('text')['width'])  →  true
 *
 * What stands on no page has no width.
 *
 *     $page = make('page', [], olivia());
 *     [isset(Field::askedIn('view', $page)['width']), isset(Field::askedIn('view')['width'])]  →  [true, false]
 */
return static fn (): array => ['type' => 'choice', 'icon' => 'columns-2', 'title' => 'How wide it is', 'ask' => 'How wide is it on the page?', 'help' => 'What has room beside it stands beside it, and what is equally wide stands below it. On a phone, everything stands one below the other.',
    'without' => 'The whole width', 'options' => ['three_quarters' => 'Three quarters', 'two_thirds' => 'Two thirds', 'half' => 'Half', 'third' => 'A third', 'quarter' => 'A quarter'], 'show' => 'none', 'order' => 45, 'group' => 'More', 'question' => 'how'];
