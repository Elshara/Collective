<?php
namespace Collective;
return ['title' => 'Another post', 'icon' => 'link-2', 'group' => 'insert', 'order' => 18, 'about' => 'Shows a post, a person, an event or a space of this network as a card', 'words' => 'reference relation embed idea thing item', 'is' => 'a.card',
    'fields' => ['idea' => ['title' => 'Which one?', 'type' => 'idea', 'required' => true]],
    'make' => static function (array $values): Html {
        $idea = Idea::get((int) (is_array($values['idea']) ? $values['idea'][0] ?? 0 : $values['idea'])) ?? throw new Problem(t('It does not exist any more.'), 'idea');
        return Html::p(Html::a(['class' => 'card', 'href' => $idea->url()], $idea->headline()));
    }];
