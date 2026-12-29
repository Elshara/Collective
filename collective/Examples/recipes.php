<?php
namespace Collective;

/** Something to look up, with numbers and conditions, and a button that remembers who has done it. */
return ['title' => 'Recipe book', 'icon' => 'cooking-pot', 'group' => 'To collect', 'order' => 410, 'about' => 'Recipes with ingredients and time, a list of the quick ones, and a button that says who has tried it',
    'steps' => static fn (): array => [
        'recipe' => ['do' => 'shape',
            'why' => t('A recipe is more than a text: whatever stands in a field of its own can be searched, sorted and compared later.'),
            'with' => ['title' => t('Recipe'), 'parts' => ['new_picture', 'new_lines', 'text', 'new_duration'], 'display' => 'cards', 'sort' => 'best', 'does' => ['talk', 'reacts', 'sharing', 'saving']],
            'because' => ['parts' => t('A picture, the list of what is needed, how it is made, and how long it takes.')],
            'also' => ['text' => t('something good to eat'), 'who' => 'member', 'like' => 'post']],
        'level' => ['do' => 'shape_question', 'also' => ['kind' => '{recipe}'],
            'why' => t('One more question, so that beginners find what they can do.'),
            'with' => ['type' => 'choice', 'ask' => t('How difficult is it?'), 'options' => implode("\n", [t('Easy'), t('Needs a little practice'), t('For experts')])]],
        'tried' => ['do' => 'publish', 'also' => ['kind' => 'action', 'kinds' => ['{recipe}'], 'does' => 'keep', 'icon' => 'check'],
            'why' => t('This button stands on every recipe. It remembers who has pressed it, and says how many they are.'),
            'with' => ['title' => t('I have tried it'), 'after' => t('Tried')]],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('The book itself.'),
            'with' => ['title' => t('Recipe book'), 'text' => '<p>' . t('What do you like to cook? Write it down for the others.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'add', 'adds' => '{recipe}', 'style' => 'main', 'icon' => 'plus'],
            'why' => t('A book grows only if writing in it is easy.'),
            'with' => ['title' => t('Add a recipe')]],
        'best' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'two_thirds'],
            'why' => t('All recipes, below how difficult they are.'),
            'with' => ['title' => t('All recipes'), 'view' => ['kinds' => ['{recipe}'], 'sort' => 'best', 'display' => 'cards', 'group' => '{level?}']]],
        'easy' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'third'],
            'why' => t('A list with a condition: only what is easy, for the days when nobody feels like cooking.'),
            'with' => ['title' => t('For lazy days'), 'view' => ['kinds' => ['{recipe}'], 'where' => [['{level}', 'is', t('Easy')]], 'sort' => 'random', 'display' => 'list', 'size' => 5]],
            'because' => ['view' => t('It shows others each time. So also old recipes are found again.')]],
        'link' => Example::link('idea:{page}'),
    ]];
