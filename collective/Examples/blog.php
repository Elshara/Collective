<?php
namespace Collective;

/** Articles of a few, read by many. */
return ['title' => 'Blog', 'icon' => 'newspaper', 'group' => 'To show', 'order' => 210, 'about' => 'Articles that you write, with a picture, the newest first, and beside them the ones that are read most',
    'steps' => static fn (): array => [
        'article' => ['do' => 'shape',
            'why' => t('A blog is written by a few and read by many. That is what this format says.'),
            'with' => ['title' => t('Blog post'), 'parts' => ['new_picture', 'text'], 'display' => 'cards', 'sort' => 'newest', 'does' => ['talk', 'reacts', 'sharing', 'saving'], 'who' => 'administrator'],
            'because' => [
                'parts' => t('A picture makes people stop, and the text makes them stay.'),
                'does' => t('What can be shared travels further than your own page.'),
                'who' => t('Only those who look after the network write here. Everybody else can comment.')],
            'also' => ['text' => t('news and stories'), 'like' => 'post']],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('The page of the blog. Search engines read its first words as well.'),
            'with' => ['title' => t('Blog'), 'text' => '<p>' . t('What is going on here, and what we think about it.') . '</p>']],
        'newest' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'two_thirds'],
            'why' => t('The newest articles take most of the page.'),
            'with' => ['title' => t('The newest'), 'view' => ['kinds' => ['{article}'], 'sort' => 'newest', 'display' => 'cards', 'size' => 10]],
            'because' => ['view' => t('How wide something is on the page is a value like any other. This list takes two thirds, so something has room beside it.')]],
        'most' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'third'],
            'why' => t('Beside them stands what others found worth reading.'),
            'with' => ['title' => t('Read by most'), 'view' => ['kinds' => ['{article}'], 'sort' => 'viewed', 'display' => 'list', 'size' => 5]]],
        'link' => Example::link('idea:{page}'),
    ]];
