<?php
namespace Collective;

/** The dialog of a tool; with "_make", what it puts into the text; with "_show", how that will look. */
return ['title' => 'Tool', 'opens' => static fn (): bool => Kind::isWelcoming(), 'frame' => 'bare', 'show' => static function (Page $page): mixed {
    $name = strtr((string) ($page->rest[0] ?? ''), '-', '_');
    $tool = Tools::find($name);
    if (! $tool || ! $tool->fields) { throw new Problem(t('This page does not exist.'), '', 404); }
    if ($tool->may && ! Person::current()->may($tool->may)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $sent = $_POST;
    if (isset($sent['_make']) || isset($sent['_show'])) {
        $made = Tool::make($name, $sent);
        if (isset($sent['_show'])) { return ['shows' => isset($made['html']) ? Markup::shown(str_replace('{}', '…', $made['html'])) : '']; }
        $as = (string) ($sent['as'] ?? 'html');
        if (isset($made['html']) && in_array($as, ['markdown', 'bbcode'], true)) { $made['text'] = str_replace(['\{\}', '\_\_\_'], ['{}', '___'], Markup::written($made['html'], $as)); }
        return $made;
    }
    $values = [];
    $there = (string) ($sent['html'] ?? '');
    if ($there !== '' && $tool->can('read')) { $node = array_values(array_filter(Markup::tree(Markup::clean($there)), 'is_object'))[0] ?? null; if ($node) { $values = array_filter((array) $tool->read($node), static fn ($value) => $value !== null); } }
    $selected = trim((string) ($sent['selected'] ?? ''));
    if ($there === '' && $selected !== '') { foreach ((array) $tool->takes as $field) { $values[$field] = $selected; } if ($tool->can('guess')) { $values = (array) $tool->guess($selected) + $values; } }
    return Tool::form($tool, $values, [], $there !== '');
}];
