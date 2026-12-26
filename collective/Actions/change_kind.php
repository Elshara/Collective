<?php
namespace Collective;

return ['title' => 'Change a kind of content', 'said' => 'Kept', 'button' => 'Keep', 'icon' => 'shapes', 'group' => 'network', 'on' => 'nothing', 'who' => ['administrator'], 'inner' => true, 'isNetwork' => true, 'takes' => ['kind'],
    'fields' => static fn (array $ideas, array $values): array => array_diff_key(Field::asked('kind'), ['name' => 0]),
    'before' => static fn (array $ideas, array $values = []): array => Kind::asIdea((string) ($values['kind'] ?? '')),
    'do' => static function (mixed $nothing, array $values, Person $person, Outcome $outcome): Idea {
        $kind = Kinds::find((string) ($values['kind'] ?? '')) ?? throw new Problem(t('There is no such kind of content.'), '', 404);
        $idea = Idea::get((int) ($kind->facts['idea'] ?? 0)) ?? Idea::called('kind', $kind->name) ?? Idea::make('kind', ['name' => $kind->name], $person);
        $idea->set(array_diff_key($values, ['kind' => 0]));
        $idea->state = 'public';
        $outcome->go = '/manage/kinds';
        return $idea;
    }];
