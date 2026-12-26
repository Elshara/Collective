<?php
namespace Collective;
return ['title' => 'Another post', 'icon' => 'link-2', 'group' => 'insert', 'order' => 18, 'about' => 'Shows a post, a person, an event or a space of this network as a card', 'words' => 'reference relation embed thing', 'is' => 'a.card',
    'fields' => ['thing' => ['title' => 'Which one?', 'type' => 'thing', 'required' => true]],
    'make' => static function (array $values): Html {
        $thing = Thing::get((int) (is_array($values['thing']) ? $values['thing'][0] ?? 0 : $values['thing'])) ?? throw new Problem(t('It does not exist any more.'), 'thing');
        return Html::p(Html::a(['class' => 'card', 'href' => $thing->url()], $thing->headline()));
    }];
