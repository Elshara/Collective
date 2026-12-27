<?php
namespace Collective;

/**
 * Describes all tools that a person may use, in the order in which the editor shows them. For everything that puts HTML
 * around the marked text, the same is given for Markdown and BBCode, with {} in the place of the text.
 *
 *     Tool::list(ada())['bold']['signs']  →  ['html' => '<strong>{}</strong>', 'markdown' => '**{}**', 'bbcode' => '[b]{}[/b]']
 *     Tool::list(ada())['heading_2']['signs']['markdown']  →  '## {}'
 *     [isset(Tool::list(ada())['program']), isset(Tool::list(Person::guest())['program'])]  →  [true, false]
 */
return function (?Person $person = null): array {
    $person ??= Person::current();
    $off = (array) (Setting::get('tools_off') ?: []);
    $list = [];
    foreach (Tools::all() as $name => $tool) {
        if (in_array($name, $off, true) || $tool->may && ! $person->may($tool->may) || $tool->isThere && ! ($tool->isThere)()) { continue; }
        $one = ['title' => t($tool->title), 'about' => $tool->about ? t($tool->about) : '', 'words' => implode(' ', array_unique([(string) $tool->words, $tool->title])), 'icon' => $tool->icon, 'group' => $tool->group, 'bar' => (int) ($tool->bar ?: 3)];
        foreach (['keys', 'mark', 'also', 'style', 'line', 'block', 'around', 'list', 'html', 'script', 'needs', 'is', 'on', 'pick', 'wraps', 'sets', 'after', 'reads', 'everywhere'] as $fact) { if ($tool->$fact) { $one[$fact] = $tool->$fact; } }
        // Both are lists of [what is put in, title]
        if ($tool->choices) { $one['choices'] = array_map(static fn ($title, $value) => [$value, t((string) $title)], array_keys($tool->choices), $tool->choices); }
        if ($tool->puts) { $puts = $tool->puts instanceof \Closure ? ($tool->puts)() : $tool->puts; $one['puts'] = array_map(static fn ($html, $title) => [(string) $html, t((string) $title)], array_keys($puts), $puts); }
        if ($tool->fields) { $one['asks'] = true; }
        if ($signs = Tool::signs($tool)) { $one['signs'] = $signs; }
        $list[$name] = $one;
    }
    $groups = array_keys(Tool::groups());
    $order = static fn ($name) => [array_search($list[$name]['group'], $groups, true), Tools::get($name)->order];
    uksort($list, static fn ($a, $b) => $order($a) <=> $order($b));
    return $list;
};
