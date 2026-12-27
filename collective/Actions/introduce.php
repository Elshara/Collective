<?php
namespace Collective;

return ['title' => 'Introduce yourself', 'inPerson' => true, 'button' => 'Go on', 'said' => 'Kept', 'icon' => 'user', 'group' => 'account', 'on' => 'nothing', 'who' => ['member'], 'inner' => true, 'silent' => true, 'later' => '/welcome?step=2',
    'fields' => static function (array $ideas, array $values): array {
        $fields = array_intersect_key(Field::asked('person'), array_flip(['avatar', 'text', 'tags', 'city']));
        $popular = Suggest::tags(16, 365);
        if ($popular && isset($fields['tags'])) { $fields['tags'] = new Field('tags', ['help' => t('For example: {tags}', ['tags' => implode(', ', $popular)])] + $fields['tags']->facts); }
        return array_map(static fn ($field) => new Field($field->name, ['isAsked' => true] + $field->facts), $fields);
    },
    'before' => static fn (array $ideas): array => Person::current()->values(),
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): void { $person->set(array_intersect_key($values, array_flip(['avatar', 'text', 'tags', 'city']))); $person->save(); $outcome->go = '/welcome?step=2'; $outcome->message = t('Thank you.'); }];
