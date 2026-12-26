<?php
namespace Collective;

/**
 * Writes the attributes that an element may have, with values that are safe. Returns null if the element makes no sense
 * without something that is missing.
 *
 *     $of = fn ($name, $has) => Markup::attributes(Elements::get($name), $has, false);
 *     $of('a', ['href' => 'https://other.example/', 'onclick' => 'x()', 'target' => '_blank'])  →  ' href="https://other.example/" target="_blank" rel="nofollow ugc noopener"'
 *     $of('a', ['href' => 'https://network.example/photos'])  →  ' href="/photos"'
 *     $of('a', ['href' => '#top', 'rel' => 'license evil'])  →  ' href="#t-top" rel="license"'
 *     $of('p', ['id' => 'top', 'class' => 'lead password-form', 'style' => 'color:red;position:fixed'])  →  ' id="t-top" class="lead t-password-form" style="color:red"'
 *     $of('img', ['alt' => 'x'])  →  null
 *     $of('video', ['src' => '/a.mp4', 'autoplay' => ''])  →  ' src="/a.mp4" controls preload="metadata"'
 *     Markup::attributes(Elements::get('svg'), ['fill' => 'url(#g)', 'filter' => 'url(https://x.example/a)', 'viewbox' => '0 0 9 9'], false, 'rect')  →  ' fill="url(#t-g)" viewBox="0 0 9 9"'
 */
return function (Word $element, array $given, bool $isTrusted = false, string $part = ''): ?string {
    static $types = null, $everywhere = null, $classes = null;
    if ($types === null) {
        $any = Elements::get('any');
        foreach ($any->values as $type => $names) { foreach ($names as $name) { $types[$name] = $type; } }
        [$everywhere, $classes] = [$any->everywhere, array_flip($any->classes)];
    }
    $isDrawing = (bool) $element->parts;
    $names = [];
    foreach ([...$everywhere, ...($element->has ?? [])] as $name) { $names[strtolower($name)] = $name; }
    $written = $element->becomes ?? $element->name;
    // References within a text get a sign in front, so that they cannot mean a part of the page around it
    $mark = static fn ($id) => preg_match('/^t\d*-/', $id) ? $id : "t-$id";
    $kept = [];
    foreach ($given as $name => $value) {
        if (! isset($names[$name])) {
            // Own data for own rules; the sign in front keeps it away from what our scripts read
            if (preg_match('/^data-(t-)?([a-z][a-z0-9-]{0,40})$/', $name, $match) && ! $isDrawing) { $kept["data-t-$match[2]"] = mb_substr($value, 0, 500); }
            continue;
        }
        $name = $names[$name];
        $type = $isDrawing && ! in_array($name, ['href', 'id', 'aria-describedby', 'aria-labelledby'], true) ? null : ($types[$name] ?? null);
        if ($type === 'address') { $value = $name === 'href' && ($value[0] ?? '') === '#' ? (strlen($value) > 1 ? '#' . $mark(substr($value, 1)) : '#') : Text::own(\Collective_Html::address($value, $name === 'href' ? ['http', 'https', 'mailto', 'tel', 'sms', 'ftp', 'webcal', 'geo', 'xmpp', 'matrix', 'magnet'] : ['http', 'https'])); }
        elseif ($type === 'addresses') { $value = implode(', ', array_filter(array_map(static fn ($one) => preg_match('/^(\S+)(\s+[\d.]+[wx])?$/', trim($one), $match) && ($address = Text::own(\Collective_Html::address($match[1], ['http', 'https']))) !== '' ? $address . ($match[2] ?? '') : '', preg_split('/,\s+/', $value)))); }
        elseif ($type === 'number') { $value = preg_match('/^\s*(-?\d{1,6}(?:\.\d+)?%?)/', $value, $match) ? $match[1] : ''; }
        elseif ($type === 'yes') { $value = true; }
        elseif ($type === 'name') { $value = implode(' ', array_map(static fn ($one) => ($name === 'usemap' ? '#' : '') . $mark(ltrim($one, '#')), preg_split('/\s+/', preg_match('/^[#\w:.\s-]{1,200}$/u', trim($value)) ? trim($value) : '', -1, PREG_SPLIT_NO_EMPTY))); }
        elseif ($name === 'class') { $value = implode(' ', array_filter(preg_split('/\s+/', $value), 'strlen')); $value = implode(' ', array_unique(array_filter(array_map(static fn ($one) => isset($classes[$one]) || preg_match('/^(language-[\w+#.-]{1,30}|t-[\p{L}\p{N}_-]{1,60})$/u', $one) ? $one : (preg_match('/^[\p{L}_-][\p{L}\p{N}_-]{0,60}$/u', $one) ? "t-$one" : ''), explode(' ', $value))))); }
        elseif ($name === 'style') { $value = Markup::style($value); }
        elseif ($name === 'target') { $value = strtolower($value) === '_blank' ? '_blank' : ''; }
        elseif ($name === 'rel') { $value = implode(' ', array_intersect(preg_split('/\s+/', strtolower($value)), ['license', 'author', 'tag', 'bookmark', 'next', 'prev', 'sponsored', 'nofollow', 'help'])); }
        elseif ($name === 'role') { $value = preg_match('/^(img|note|math|presentation|none|group|list|listitem|doc-[a-z]+)$/', $value) ? $value : ''; }
        elseif ($name === 'tabindex') { $value = (string) max(-1, min(0, (int) $value)); }
        elseif ($name === 'hidden') { $value = strtolower($value) === 'until-found' ? 'until-found' : true; }
        elseif ($name === 'spellcheck' || $name === 'draggable') { $value = strtolower($value) === 'true' ? 'true' : 'false'; }
        elseif ($name === 'dir') { $value = preg_match('/^(ltr|rtl|auto)$/i', $value) ? strtolower($value) : ''; }
        elseif ($name === 'lang' || $name === 'srclang' || $name === 'hreflang') { $value = preg_match('/^[a-z]{2,8}(-[a-z0-9]{1,8})*$/i', $value) ? $value : ''; }
        elseif ($isDrawing) {
            // url() only for parts of the same drawing, and nothing that could run
            $value = preg_replace_callback('/url\(\s*["\']?#([\w:.-]+)["\']?\s*\)/', static fn ($match) => 'url(#' . $mark($match[1]) . ')', $value);
            if (preg_match('/url\((?!#t)|[\\\\]|script\s*:|expression|&/i', $value) || $name === 'attributeName' && ! in_array($value, $element->moves ?? [], true)) { $value = ''; }
        }
        if ($value !== '') { $kept[$name] ??= $value; } elseif ($name === 'alt' || $name === 'value') { $kept[$name] = ''; }
    }
    if ($element->needs && ! isset($kept[$element->needs])) { return null; }
    if ($element->class) { $kept = ['class' => trim($element->class . ' ' . ($kept['class'] ?? ''))] + $kept; }
    if ($isDrawing) {
        // Parts of a drawing refer to other parts of it; only pictures come from elsewhere
        foreach (['href', 'xlink:href'] as $name) { if (isset($kept[$name]) && ($part === 'image') === ($kept[$name][0] === '#')) { unset($kept[$name]); } }
        if (str_starts_with($part, 'animate') && $part !== 'animateMotion' && ! isset($kept['attributeName'])) { $kept = []; }
    } elseif ($written === 'img') { $kept += ['alt' => '']; $kept = $kept + ['loading' => 'lazy', 'decoding' => 'async']; }
    elseif ($written === 'video' || $written === 'audio') {
        if (! isset($kept['muted'])) { unset($kept['autoplay']); }
        unset($kept['controls'], $kept['preload']);
        $kept += ['controls' => true, 'preload' => 'metadata'];
    } elseif ($written === 'input') { $kept = ['type' => 'checkbox'] + (isset($kept['checked']) ? ['checked' => true] : []) + ['disabled' => true]; }
    elseif ($written === 'a') {
        // Tells search engines that a member, not the network, recommends the page
        $relation = array_filter(explode(' ', $kept['rel'] ?? ''));
        unset($kept['rel']);
        if (isset($kept['href']) && \Collective_Html::isForeign($kept['href']) && ! $isTrusted) { array_push($relation, 'nofollow', 'ugc'); }
        if (isset($kept['target'])) { $relation[] = 'noopener'; }
        if ($relation) { $kept['rel'] = implode(' ', array_unique($relation)); }
        if (isset($kept['name'])) { $kept += ['id' => $kept['name']]; unset($kept['name']); }
    } elseif ($element->name === 'font') {
        $sizes = [1 => '.7em', '.85em', '1em', '1.2em', '1.5em', '2em', '3em'];
        $size = $kept['size'] ?? '';
        if ($size !== '') { $size = $sizes[max(1, min(7, in_array($size[0], ['+', '-'], true) ? 3 + (int) $size : (int) $size))]; }
        $style = Markup::style((isset($kept['color']) ? "color:$kept[color];" : '') . (isset($kept['face']) ? "font-family:$kept[face];" : '') . ($size !== '' ? "font-size:$size" : '') . ';' . ($kept['style'] ?? ''));
        $kept = array_diff_key($kept, ['color' => 1, 'face' => 1, 'size' => 1, 'style' => 1]) + ($style === '' ? [] : ['style' => $style]);
    }
    $html = '';
    foreach ($kept as $name => $value) { $html .= " $name" . ($value === true ? '' : '="' . htmlspecialchars((string) $value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"'); }
    return $html;
};
