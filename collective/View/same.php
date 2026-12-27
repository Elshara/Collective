<?php
namespace Collective;

/**
 * Says how a program or a terminal gets the list as it is now: with the same words, filters and order.
 *
 *     Person::current(cora()); Pass::make(cora(), 'Script');
 *     $html = html_entity_decode((string) View::same(new View(['kinds' => ['photo']], ['sort' => 'best', 'where' => [['tags', 'is', 'roses'], ['published', 'after', '2026-01-01']]], '/photos')));
 *     [str_contains($html, "/api/photos?sort=best&tags=roses&published=after%202026-01-01'"), str_contains($html, 'collective.php photos --sort=best --tags=roses --published="after 2026-01-01"')]  →  [true, true]
 *     View::same(new View(['kinds' => ['photo']], [], ''))->isEmpty()  →  true
 */
return function (View $view): Html {
    if ($view->path === '' || $view->path[0] !== '/') { return Html::raw(''); }
    parse_str((string) parse_url($view->path, PHP_URL_QUERY), $values);
    $values += array_diff_key(array_filter($view->chosen, static fn ($value) => is_scalar($value) && (string) $value !== '' || is_array($value) && $value), ['where' => 0, 'display' => 0, 'page' => 0, 'part' => 0]);
    foreach ((array) ($view->chosen['where'] ?? []) as $condition) {
        [$name, $is, $value] = array_values((array) $condition) + ['', '', ''];
        if (! is_string($name) || $name === '' || ! is_scalar($value) || ! is_string($is) || ! Conditions::exists($is)) { continue; }
        $said = $is === 'is' ? (string) $value : trim("$is $value");
        if ($said !== '') { $values[$name] = isset($values[$name]) ? [...(array) $values[$name], $said] : $said; }
    }
    $path = (string) strtok($view->path, '?');
    $query = http_build_query($values, '', '&', PHP_QUERY_RFC3986);
    return Api::same(Api::request(($path === '/' ? '/home' : $path) . ($query === '' ? '' : "?$query")), Command::spoken($path === '/' ? 'home' : (substr_count($path, '/') === 1 && $path[1] !== '@' ? substr($path, 1) : $path), [], $values));
};
