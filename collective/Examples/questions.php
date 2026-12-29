<?php
namespace Collective;

/** One asks, others answer, and the best answer goes to the top. */
return ['title' => 'Questions and answers', 'icon' => 'circle-help', 'group' => 'To talk', 'order' => 120, 'about' => 'People ask, others answer, and the best answer stands at the top',
    'steps' => static fn (): array => [
        'question' => ['do' => 'shape',
            'why' => t('A question needs a format of its own, because it can be solved.'),
            'with' => ['title' => t('Question'), 'parts' => ['text'], 'display' => 'index', 'sort' => 'active', 'does' => ['talk', 'reacts', 'saving'], 'like' => 'question'],
            'because' => [
                'display' => t('One sees at once how many answers there are, and when the last one came.'),
                'like' => t('This brings along that whoever asks can mark an answer as the solution. It then stands at the top.')],
            'also' => ['text' => t('something you want to know'), 'who' => 'member']],
        'area' => ['do' => 'shape_question', 'also' => ['kind' => '{question}'],
            'why' => t('With areas, people find the questions that they can answer.'),
            'with' => ['type' => 'choice', 'ask' => t('What is it about?'), 'options' => implode("\n", [t('First steps'), t('How does it work?'), t('Something does not work'), t('Everything else')])]],
        'page' => ['do' => 'publish', 'also' => ['kind' => 'page'],
            'why' => t('On this page, those who ask and those who answer meet.'),
            'with' => ['title' => t('Questions'), 'text' => '<p>' . t('Nobody has to know everything. Ask, and somebody will know it.') . '</p>']],
        'button' => ['do' => 'publish', 'also' => ['kind' => 'action', 'place' => '{page}', 'does' => 'add', 'adds' => '{question}', 'style' => 'main', 'icon' => 'plus'],
            'why' => t('Whoever comes with a question wants to ask it, and not look for how.'),
            'with' => ['title' => t('Ask a question')]],
        'open' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'two_thirds'],
            'why' => t('What still waits for an answer comes first, so that nobody waits long.'),
            'with' => ['title' => t('Waiting for an answer'), 'view' => ['kinds' => ['{question}'], 'where' => [['replies', 'less', 1]], 'sort' => 'oldest', 'display' => 'list', 'size' => 10]],
            'because' => ['view' => t('A list can have conditions. This one takes only what has no comment yet, and whoever has waited longest stands first.')]],
        'answered' => ['do' => 'publish', 'also' => ['kind' => 'view', 'place' => '{page}', 'width' => 'third'],
            'why' => t('Beside it stands what has been answered: many a question is answered already.'),
            'with' => ['title' => t('Answered'), 'view' => ['kinds' => ['{question}'], 'where' => [['replies', 'more', 0]], 'sort' => 'active', 'display' => 'list', 'size' => 10]]],
        'link' => Example::link('idea:{page}'),
    ]];
