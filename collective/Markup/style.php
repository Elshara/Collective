<?php
namespace Collective;

/**
 * Keeps the harmless parts of a style attribute: known properties, and values that neither load anything except pictures
 * nor leave the place of the text.
 *
 *     Markup::style('color: red; position: fixed; behavior: url(x); --x: 1')  →  'color:red'
 *     Markup::style('background-image: url(javascript:x); width: calc(100% - 2em)')  →  'width:calc(100% - 2em)'
 *     Markup::style('background: linear-gradient(45deg, #fff, rgb(0 0 0 / .5)); font-family: "Times New Roman", serif')  →  'background:linear-gradient(45deg, #fff, rgb(0 0 0 / .5));font-family:"Times New Roman", serif'
 *     Markup::style('background:url("/files/a.png") center/cover')  →  'background:url("/files/a.png") center/cover'
 */
return function (string $style): string {
    static $known = null;
    $known ??= array_flip(Elements::get('any')->styles);
    $kept = [];
    // Semicolons in quotation marks or brackets do not end a rule
    preg_match_all('/(?:"[^"]*"|\'[^\']*\'|\([^()]*(?:\([^()]*\)[^()]*)*\)|[^;"\'()])+/', $style, $rules);
    foreach ($rules[0] as $rule) {
        [$property, $value] = array_map('trim', explode(':', $rule, 2)) + ['', ''];
        $property = strtolower($property);
        $isKnown = isset($known[$property]) || preg_match('/^([a-z]+)-/', $property, $match) && isset($known["$match[1]-*"]) || str_starts_with($property, 'page-break-');
        if (! $isKnown || $value === '' || strlen($value) > 500 || preg_match('/[<>\\\\{}@]|\/\*|expression\s*\(|script\s*:/i', $value)) { continue; }
        if ($property === 'position' && ! preg_match('/^(static|relative|absolute|sticky)$/i', $value)) { continue; }
        // Functions: only those that calculate something, colours, shapes, and pictures with a harmless address
        preg_match_all('/([\w-]+)\s*\(/', $value, $functions);
        foreach ($functions[1] as $function) {
            if (strtolower($function) === 'url') { if (! preg_match_all('/url\(\s*(["\']?)(https?:\/\/|\/(?!\/))[^"\'()\s]*\1\s*\)/i', $value, $urls) || count($urls[0]) !== preg_match_all('/url\s*\(/i', $value)) { continue 2; } }
            elseif (! preg_match('/^(rgba?|hsla?|hwb|lab|lch|oklab|oklch|color|color-mix|light-dark|calc|min|max|clamp|round|abs|sign|sin|cos|tan|(repeating-)?(linear|radial|conic)-gradient|translate[xyz]?|translate3d|scale[xyz]?|rotate[xyz]?|skew[xy]?|matrix|perspective|blur|brightness|contrast|drop-shadow|grayscale|hue-rotate|invert|opacity|saturate|sepia|circle|ellipse|inset|polygon|path|minmax|repeat|fit-content|counters?|symbols|attr|var|image-set)$/i', $function)) { continue 2; }
        }
        $kept[] = "$property:$value";
    }
    return implode(';', $kept);
};
