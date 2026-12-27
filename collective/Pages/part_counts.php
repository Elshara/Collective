<?php
namespace Collective;

/** How many notices and messages are new, for the numbers in the bar at the top. */
return ['title' => 'New for me', 'isData' => true, 'who' => ['member'], 'show' => static fn (Page $page): array => ['notices' => Notice::count(Person::current()), 'messages' => Chat::unread(Person::current())]];
