<?php
namespace Collective;

/**
 * Writes the HTML of parts that Markup::tree() has taken apart.
 *
 *     Markup::untree(Markup::tree('<p class="a&quot;b">A &amp; <b>B</b><br>C</p>'))  →  '<p class="a&quot;b">A &amp; <b>B</b><br>C</p>'
 */
return function (array $nodes): string {
    $html = '';
    foreach ($nodes as $node) {
        if (is_string($node)) { $html .= htmlspecialchars($node, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'); continue; }
        $html .= "<$node->name";
        foreach ($node->has as $name => $value) { $html .= " $name" . ($value === '' && $name !== 'alt' && $name !== 'value' ? '' : '="' . htmlspecialchars($value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"'); }
        $html .= '>' . (Elements::find($node->name)?->isEmpty ? '' : Markup::untree($node->in) . "</$node->name>");
    }
    return $html;
};
