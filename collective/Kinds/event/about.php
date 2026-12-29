<?php
return ['title' => 'Event', 'plural' => 'Events', 'about' => 'Something that takes place: with a time, a place and answers', 'heard' => static fn (array $signs): float => $signs['when'] ? .85 : 0, 'also' => ['activity', 'gathering', 'meeting', 'appointment'], 'icon' => 'calendar', 'address' => 'events', 'order' => 7, 'display' => 'agenda', 'sort' => 'upcoming', 'schema' => 'Event', 'activity' => 'Event', 'attend' => true,
    'fields' => [
        'title' => ['title' => 'Name', 'ask' => 'What is it called?', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Picture', 'show' => 'head', 'order' => 5, 'main' => true],
        'time' => ['type' => 'span', 'title' => 'When?', 'ask' => 'When does it take place?', 'why' => 'It stands in the calendar on that day.', 'required' => true, 'filter' => true, 'show' => 'facts', 'order' => 6, 'brief' => true],
        'where' => ['type' => 'choice', 'title' => 'Where?', 'options' => ['spot' => 'At a place', 'online' => 'Online', 'both' => 'Both', 'open' => 'Not yet known'], 'default' => 'spot', 'filter' => true, 'show' => 'none', 'order' => 7],
        'spot' => ['type' => 'spot', 'title' => 'Address', 'ask' => 'Where does it take place?', 'when' => [['where', 'in', ['spot', 'both']]], 'show' => 'facts', 'order' => 8, 'brief' => true],
        'online' => ['type' => 'web', 'title' => 'Address on the web', 'when' => [['where', 'in', ['online', 'both']]], 'show' => 'facts', 'order' => 9],
        'text' => ['title' => 'Description', 'ask' => 'What do you want to say about it?'],
        'seats' => ['question' => 'why', 'type' => 'number', 'title' => 'Places', 'help' => 'Leave it empty if there is no limit', 'least' => 1, 'show' => 'facts', 'order' => 40, 'group' => 'Guests'],
        'answers' => ['question' => 'who', 'type' => 'choice', 'title' => 'Who sees the guests?', 'options' => ['everyone' => 'Everyone who sees the event', 'guests' => 'Guests', 'host' => 'Only me'], 'default' => 'everyone', 'show' => 'none', 'order' => 41, 'group' => 'Guests'],
        'price' => ['type' => 'money', 'title' => 'Price', 'filter' => true, 'show' => 'facts', 'order' => 42, 'group' => 'Guests', 'brief' => true],
        'repeats' => ['question' => 'how', 'type' => 'choice', 'title' => 'Repeats', 'options' => ['' => 'Never', 'daily' => 'Every day', 'weekly' => 'Every week', 'fortnightly' => 'Every two weeks', 'monthly' => 'Every month', 'yearly' => 'Every year'], 'show' => 'facts', 'order' => 43, 'group' => 'More'],
    ]];
