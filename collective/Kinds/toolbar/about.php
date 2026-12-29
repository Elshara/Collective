<?php
/** What it does stands in Toolbar/. Everybody can put one together for themselves; those that are for others are made by whoever looks after the network. */
return ['title' => 'Toolbar', 'plural' => 'Toolbars', 'also' => ['menu', 'bar'], 'about' => 'Functions that you put together: a row on every page, or a menu of your own', 'icon' => 'panel-top', 'address' => 'toolbars', 'order' => 66, 'group' => 'building', 'inner' => true, 'isPiece' => true, 'isTool' => true, 'schema' => '', 'talk' => false, 'reacts' => false, 'sharing' => false, 'saving' => false, 'ready' => 'Put it there',
    'who' => ['publish' => ['member']],
    'fields' => [
        'stands' => ['type' => 'choice', 'icon' => 'layout-template', 'title' => 'Where it stands', 'ask' => 'Where does it stand?', 'required' => true, 'order' => 1, 'question' => 'where', 'show' => 'none',
            'options' => ['top' => 'In a row below the menu', 'menu' => 'In the menu at the top', 'page' => 'On a page', 'foot' => 'At the end of every page', 'bar' => 'It is the menu at the top', 'inside' => 'Inside of another one'],
            'icons' => ['top' => 'panel-top', 'menu' => 'menu', 'page' => 'layout', 'foot' => 'panel-bottom', 'bar' => 'app-window', 'inside' => 'list-tree'],
            'explains' => ['top' => 'on every page, always at hand', 'menu' => 'as a menu of its own, like File and Edit', 'page' => 'as a part of it, like a text or a list', 'foot' => 'as links, for example to your rules', 'bar' => 'only what you put there stands there; everything else is behind one button', 'inside' => 'as a menu that opens there, wherever you put it']],
        'title' => ['title' => 'Name', 'ask' => 'What is it called?', 'help' => 'A menu shows its name. A row says it to whoever listens.', 'required' => true, 'most' => 40, 'order' => 2],
        'place' => ['title' => 'On which page does it stand?', 'ask' => 'On which page does it stand?', 'order' => 3],
        'entries' => ['type' => 'rows', 'title' => 'What stands in it', 'ask' => 'What stands in it?', 'help' => 'Type a word of what you are looking for, such as “new”, “search” or “settings”, and choose. Everything that stands in the menus can stand here, and whole menus as well.', 'required' => true, 'most' => 40, 'points' => true, 'isFlat' => true, 'row_title' => 'One more', 'order' => 4, 'question' => 'which', 'show' => 'none', 'fields' => [
            'what' => ['type' => 'entry', 'title' => 'Function', 'required' => true, 'points' => true],
            'title' => ['type' => 'line', 'title' => 'Other words on it', 'most' => 60, 'group' => 'More'],
            'keys' => ['type' => 'keys', 'title' => 'Key that takes it', 'help' => 'For example G, or Alt+Shift+G', 'group' => 'More'],
        ]],
        'style' => ['type' => 'choice', 'icon' => 'paintbrush', 'title' => 'How it looks', 'ask' => 'How does it look?', 'options' => ['both' => 'Pictures and words', 'words' => 'Only words', 'pictures' => 'Only pictures'], 'explains' => ['pictures' => 'the words are still read out, and appear below the mouse'], 'default' => 'both', 'order' => 20, 'group' => 'More', 'question' => 'how', 'show' => 'none'],
        'icon' => ['type' => 'icon', 'title' => 'Icon', 'ask' => 'Which picture stands for it?', 'order' => 21, 'group' => 'More'],
        'width' => \Collective\Field::width(), 'text' => null, 'tags' => null, 'language' => null,
    ]];
