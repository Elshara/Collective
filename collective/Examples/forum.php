<?php
namespace Collective;

/** Topics and answers, as forums have had them for decades. */
return ['title' => 'Forum', 'icon' => 'messages', 'group' => 'To talk', 'order' => 110, 'about' => 'Topics that people start, with the answers below each of them',
    'steps' => static fn (): array => [
        'topic' => ['do' => 'shape',
            'why' => t('A format says what people can add. In a forum, that is a topic.'),
            'with' => ['title' => t('Topic'), 'parts' => ['text'], 'display' => 'index', 'sort' => 'active', 'does' => ['talk', 'reacts', 'saving']],
            'because' => [
                'parts' => t('A name and a text are enough to start a conversation. Whatever else you want to know can be asked in the next step.'),
                'display' => t('An index is what forums have: many topics have room, and one sees at once where something is going on.'),
                'sort' => t('A topic with a new answer comes to the top again. That keeps conversations alive.'),
                'does' => t('What people comment are the answers. They can react to each of them, and keep a topic for later.')],
            'also' => ['text' => t('asking, telling and discussing'), 'who' => 'member', 'like' => 'post']],
        'about' => ['do' => 'shape_question', 'also' => ['kind' => '{topic}'],
            'why' => t('A question of your own makes the forum yours. This one divides it into areas.'),
            'with' => ['type' => 'choice', 'ask' => t('What is it about?'), 'options' => implode("\n", [t('News'), t('Help'), t('Ideas'), t('Everything else')])],
            'because' => ['type' => t('With one of several answers, the topics can be sorted into areas by themselves.'), 'options' => t('Few areas are better than many: an empty one looks sad. More can be added later.')]],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('The page is the entrance. What you have built comes together on it.'),
            'with' => ['title' => t('Forum'), 'text' => '<p>' . t('Ask what you want to know, and tell what you know.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'add', 'adds' => '{topic}', 'style' => 'main', 'icon' => 'plus'],
            'why' => t('With a button at the top, nobody has to look for how to begin.'),
            'with' => ['title' => t('Start a topic')]],
        'list' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}'],
            'why' => t('A list keeps itself up to date: each new topic appears here by itself.'),
            'with' => ['title' => t('All topics'), 'view' => ['kinds' => ['{topic}'], 'sort' => 'active', 'display' => 'index', 'group' => '{about?}', 'size' => 50]],
            'because' => ['view' => t('It is divided by what the topics are about, and in each area what has been answered last comes first.')]],
        'quiet' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}'],
            'why' => t('A second list from the same topics, with another look at them: here nobody is forgotten.'),
            'with' => ['title' => t('Nobody has answered yet'), 'view' => ['kinds' => ['{topic}'], 'sort' => 'quiet', 'display' => 'list', 'size' => 5]]],
        'link' => Example::link('idea:{page}'),
    ]];
