<?php
namespace Collective;

/**
 * Makes conditions for a list of the choices in a command. A value alone means "is"; before it can stand any other way of
 * comparing: "after 2030-01-01", "more 3", "isnt roses", or only "followed".
 *
 *     $view = new View(['kinds' => ['event']]);
 *     Command::where($view, ['tags' => 'roses', 'time' => 'after 2030-01-01', 'replies' => 'more 3', 'person' => 'followed'])  →  [['tags', 'is', 'roses'], ['time', 'after', '2030-01-01'], ['replies', 'more', '3'], ['person', 'followed', '']]
 *     Command::where($view, ['tags' => ['roses', 'isnt red']])  →  [['tags', 'is', 'roses'], ['tags', 'isnt', 'red']]
 *     Command::where($view, ['colour' => 'red'])  →  throws
 */
return function (View $view, array $values): array {
    $fields = $view->fields();
    $where = [];
    foreach ($values as $name => $all) {
        if (! isset($fields[$name])) { throw new Problem(t('This list cannot be filtered by “{name}”. It knows: {list}.', ['name' => strtr($name, '_', '-'), 'list' => implode(', ', array_map(static fn ($one) => strtr($one, '_', '-'), array_keys($fields)))]), $name); }
        foreach ((array) $all as $value) {
            [$first, $rest] = explode(' ', trim((string) $value), 2) + ['', ''];
            $condition = Conditions::find(strtolower($first));
            $isOne = $condition && ($condition->takes ? $rest !== '' : $rest === '');
            $value = $isOne ? trim($rest) : trim((string) $value);
            // People, spaces and other ideas are meant by their number
            if ($value !== '' && $fields[$name]->type()->is('idea') && ! ctype_digit($value) && ($idea = Idea::written($value, (array) $fields[$name]->kinds))) { $value = (string) $idea->id; }
            $where[] = [$name, $isOne ? $condition->name : 'is', $value];
        }
    }
    return $where;
};
