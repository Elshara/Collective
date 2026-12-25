<?php
return ['title' => 'Person', 'plural' => 'People', 'icon' => 'user', 'address' => 'people', 'order' => 41, 'group' => 'people', 'named' => true, 'sort' => 'popular', 'display' => 'people', 'replies' => false, 'reactions' => false, 'schema' => 'Person', 'activity' => 'Person', 'who' => ['publish' => []],
    'fields' => [
        'title' => ['title' => 'Name', 'required' => true, 'most' => 100],
        'avatar' => ['type' => 'picture', 'title' => 'Picture', 'shape' => '1:1', 'show' => 'none', 'order' => 2, 'main' => true],
        'cover' => ['type' => 'picture', 'title' => 'Wide picture at the top', 'show' => 'none', 'order' => 3],
        'text' => ['title' => 'About you', 'size' => 'small', 'show' => 'about', 'order' => 4],
        'pronouns' => ['type' => 'line', 'title' => 'Pronouns', 'most' => 40, 'show' => 'facts', 'order' => 5],
        'city' => ['type' => 'line', 'title' => 'City', 'filter' => true, 'search' => true, 'show' => 'facts', 'order' => 6],
        'country' => ['type' => 'country', 'title' => 'Country', 'filter' => true, 'show' => 'facts', 'order' => 7],
        'birthday' => ['type' => 'date', 'title' => 'Birthday', 'who' => ['author', 'friend'], 'show' => 'facts', 'order' => 8],
        'web' => ['type' => 'web', 'title' => 'Website', 'show' => 'facts', 'order' => 9],
        'tags' => ['title' => 'Interests', 'help' => 'Others with the same interests find you more easily'],
        'more' => ['type' => 'pairs', 'title' => 'More about you', 'help' => 'Anything you like, such as "Favourite book" or "Mastodon"', 'most' => 10, 'show' => 'facts', 'order' => 50],
        'language' => ['title' => 'Your language'],
        'audience' => ['title' => 'Who can see your page?', 'options' => ['everyone', 'members', 'followers', 'friends', 'me']],
        'place' => null,
    ]];
