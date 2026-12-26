<?php
// Every element of HTML has to survive the way to BBCode and to Markdown and back. Accepted differences: old elements for a
// text as it was typed get <code>, Markdown has one sign for <s> and <del>, and two elements get another form that looks the same.
$from = ['/>\s+</', '/\s+/', '@(<(?:li|td|dd|aside|div|figure|figcaption|details|summary|section|article|header|footer|fieldset|nav|address|blockquote)\b[^>]*>)<p>((?:(?!</?p\b).)*)</p>(?=</)@', '@<(/?)i>@', '@<(/?)b>@', '@^<p>(.*)</p>$@s', '@ <@', '@> @'];
$to = ['><', ' ', '$1$2', '<$1em>', '<$1strong>', '$1', '<', '>'];
$same = static fn (string $html): string => trim(preg_replace($from, $to, Markup::clean($html)));
$isLost = static fn (Word $element, string $format): bool => $same(Markup::html(Markup::written(Markup::clean($element->example), $format), $format)) !== $same($element->example);
array_keys(array_filter(Elements::all(), fn ($element) => $isLost($element, 'bbcode')))  →  ['center', 'font', 'listing', 'plaintext', 'xmp']
array_keys(array_filter(Elements::all(), fn ($element) => $isLost($element, 'markdown')))  →  ['listing', 'plaintext', 's', 'strike', 'xmp']
$text = "# Roses\n\nA *rose* is a **rose**[^1].\n\n- [x] cut\n- [ ] water\n  1. morning\n  2. evening\n\n> [!TIP]\n> Use \$x^2\$ litres.\n\n| a | b |\n| --- | --: |\n| 1 | 2 |\n\n```js\nlet a = '<b>';\n```\n\n[^1]: Says Gertrude.";
$html = Markup::clean(Markup::html($text, 'markdown'));
Markup::written($html, 'markdown')  →  $text
$again = Markup::clean(Markup::html(Markup::written($html, 'bbcode'), 'bbcode'));
[substr_count($again, '<li'), substr_count($again, '<math'), substr_count($again, 'type="checkbox"')]  →  [5, 1, 2]
// Attacks: nothing that could run, load a style or leave its place may be left
$attacks = ['<img src=x onerror=alert(1)>', '<svg onload=alert(1)>', '<svg><script>alert(1)</script></svg>', '<math><mi xlink:href="javascript:alert(1)">x', '<a href="\x01javascript:alert(1)">', '<a href="java&Tab;script:alert(1)">', '<iframe src="javascript:alert(1)">', '<iframe srcdoc="<script>alert(1)</script>">', '<svg><animate attributeName=href values=javascript:alert(1) /></svg>', '<svg><use href="data:image/svg+xml,<svg id=x onload=alert(1)>#x"></svg>', '<style>@import url(//x)</style>', '<link rel=stylesheet href=//x>', '<meta http-equiv=refresh content="0;url=//x">', '<base href=//x>', '<form action=//x><input name=password><button formaction=javascript:alert(1)>', '<div style="background:url(javascript:alert(1));position:fixed">x</div>', '<p style="width:expression(alert(1))">', '<noscript><p title="</noscript><img src=x onerror=alert(1)>">', '<svg></p><title><a id="</title><img src=x onerror=alert(1)>">', '<math><mtext><table><mglyph><style><!--</style><img title="--&gt;&lt;img src=x onerror=alert(1)&gt;">', '<template><img src=x onerror=alert(1)></template>', '<object data="javascript:alert(1)"></object>', '<embed src="data:text/html,<script>alert(1)</script>">', '<details open ontoggle=alert(1)>', '<video><source onerror=alert(1)>', '<xmp><p title="</xmp><img src=x onerror=alert(1)>">', '<!--><img src=x onerror=alert(1)>-->', '<![CDATA[><img src=x onerror=alert(1)>]]>', '<a target="_top" href="/x" style="z-index:99;position:FIXED">x</a>'];
$known = implode('|', [...Elements::names(), ...Elements::get('svg')->parts, ...Elements::get('math')->parts]);
$tags = static function (string $html): string { preg_match_all('/<[^>]*>?/', $html, $match); return implode('', $match[0]); };
$isBad = static fn (string $html): bool => preg_match("/<(?!\/?(?:$known)\b)|<\/?(script|style|link|meta|base|form|button|template|noscript|title)\b/i", $html) || preg_match('/<[^>]*\s(on\w+|srcdoc|formaction)=/i', preg_replace('/="[^"]*"/', '=""', $tags($html))) || preg_match('/="\s*(java\s*script|data|vbscript):|style="[^"]*(position:\s*fixed|expression\(|url\((?!&quot;\/|\/|https?:))/i', $tags($html));
array_values(array_filter($attacks, fn ($attack) => $isBad(Markup::clean($attack))))  →  []
array_values(array_filter($attacks, fn ($attack) => $isBad(Markup::clean(Markup::html($attack, 'markdown')))))  →  []
array_values(array_filter($attacks, fn ($attack) => $isBad(Markup::clean(Markup::html(strtr($attack, '<>', '[]'), 'bbcode')))))  →  []
$twice = static fn (string $attack): bool => Markup::clean(Markup::clean($attack)) === Markup::clean($attack);
array_values(array_filter($attacks, fn ($attack) => ! $twice($attack)))  →  []
