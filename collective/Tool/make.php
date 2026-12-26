<?php
namespace Collective;

/**
 * Makes what a tool puts into the text of what has been filled in: ['html' => …], ['sets' => attributes] for tools that
 * change an element, or ['problems' => …].
 *
 *     Tool::make('link', ['address' => 'roses.example', 'text' => 'Roses'])['html']  →  '<a href="https://roses.example" rel="nofollow ugc">Roses</a>'
 *     Tool::make('link', ['address' => '', '_form' => '1'])  →  ['problems' => ['address' => 'This is needed.']]
 *     Tool::make('columns', ['number' => '2'])['html']  →  '<div class="columns two"><div><p>{}</p></div><div><p></p></div></div>'
 */
return function (string $name, array $sent): array {
    $tool = Tools::get($name);
    [$values, $problems] = Form::read(Field::list($tool->fields), $sent);
    if ($problems) { return ['problems' => $problems]; }
    $values['selected'] = trim((string) ($sent['selected'] ?? ''));
    $values['selected_html'] = Markup::clean((string) ($sent['selected_html'] ?? ''));
    try { $made = $tool->make($values); } catch (Problem $problem) { return ['problems' => [$problem->field => $problem->getMessage()]]; }
    if ($tool->sets) {
        // The cleaner decides which attributes may stay
        $name = trim(explode(',', $tool->sets === '*' ? 'p' : $tool->sets)[0]);
        $around = ['td' => ['<table><tr>', '</tr></table>'], 'table' => ['', ''], 'ol' => ['', '']][$name] ?? ['', ''];
        $inside = ['table' => '<tr><td>x</td></tr>', 'ol' => '<li>x</li>', 'ul' => '<li>x</li>'][$name] ?? 'x';
        $find = Markup::find(Markup::tree(Markup::clean($around[0] . Html::join([Html::{$name}(array_filter($made, static fn ($value) => $value !== null && $value !== ''), Html::raw($inside))]) . $around[1])), $name);
        $sets = array_fill_keys(array_keys($made), null);
        foreach ($find->has ?? [] as $key => $value) { $sets[$key] = $value; }
        if (isset($sets['id'])) { $sets['id'] = preg_replace('/^t-/', '', $sets['id']); }
        return ['sets' => $sets];
    }
    return ['html' => Markup::clean((string) $made)];
};
