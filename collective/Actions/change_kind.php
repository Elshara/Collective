<?php
namespace Collective;

return ['title' => 'Change a kind of content', 'said' => 'Kept', 'button' => 'Keep', 'icon' => 'shapes', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true, 'takes' => ['kind'],
    'fields' => static fn (array $things, array $values): array => array_diff_key(Field::asked('kind'), ['name' => 0]),
    'before' => static fn (array $things, array $values = []): array => Kind::asThing((string) ($values['kind'] ?? '')),
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): Thing {
        $kind = Kinds::find((string) ($values['kind'] ?? '')) ?? throw new Problem(t('There is no such kind of content.'), '', 404);
        $thing = Thing::called('kind', $kind->name) ?? Thing::make('kind', ['name' => $kind->name], $person);
        $thing->set(array_diff_key($values, ['kind' => 0]));
        $thing->state = 'public';
        $outcome->go = '/manage/kinds';
        return $thing;
    }];
