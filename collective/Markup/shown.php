<?php
namespace Collective;

/**
 * Prepares a clean text for a page: names and tags become links, references are told apart from those of other texts on the
 * page, and what comes from other websites or runs as a program waits for a click.
 *
 *     $thing = make('post', ['title' => 'A']);
 *     Markup::shown('<p id="t-a">@nobody <a href="#t-a">up</a> t-shirt</p>', $thing)  →  "<p id=\"t$thing->id-a\">@nobody <a href=\"#t$thing->id-a\">up</a> t-shirt</p>"
 *     str_contains(Markup::shown('<iframe class="program" title="Clock" srcdoc="x"></iframe>', $thing), "data-frame=\"/program/$thing->id/1\"")  →  true
 *     str_contains(Markup::shown('<iframe class="embed" src="https://player.vimeo.com/video/76979871?dnt=1" title="V"></iframe>', $thing), 'href="https://vimeo.com/76979871"')  →  true
 *     str_contains(Markup::shown('<style>@keyframes in{from{opacity:0}}p{animation:in 1s}</style><p>x</p>', $thing), "<style>@keyframes t$thing->id-in{from{opacity:0}}#t$thing->id-text p{animation:t$thing->id-in 1s}</style><p>x</p></div>")  →  true
 */
return function (string $html, ?Thing $thing = null): string {
    $html = Text::living($html);
    if (! str_contains($html, '<')) { return $html; }
    $id = $thing && $thing->id ? "t$thing->id-" : 't-';
    if ($id !== 't-' && str_contains($html, 't-')) { $html = preg_replace_callback('/<[a-zA-Z][^>]*>/', static fn ($match) => str_contains($match[0], 't-') ? preg_replace('/((?:\s(?:id|name|headers|usemap|href|aria-describedby|aria-labelledby)="|url\()#?)t-/', '$1' . $id, $match[0]) : $match[0], $html); }
    $html = Markup::filled($html, $thing);
    if (str_contains($html, '<style>')) {
        // Rules reach only this text; animations, fonts and signs that it defines get names of their own
        preg_match_all('@<style>(.*?)</style>@s', $html, $sheets);
        $rules = Markup::sheet(implode("\n", $sheets[1]), "#{$id}text");
        if ($id !== 't-') { $rules = str_replace('#t-', "#$id", $rules); }
        preg_match_all('/@(?:keyframes|counter-style)\s+([\w-]+)|@font-face\{[^}]*font-family:\s*["\']?([^;"\'}]+)/', $rules, $names);
        $html = str_replace($sheets[0], '', $html);
        foreach (array_unique(array_filter([...$names[1], ...$names[2]])) as $name) {
            $own = '/(?<![\w-])' . preg_quote(trim($name), '/') . '(?![\w-])/';
            $rename = static fn ($match) => preg_replace($own, $id . trim($name), $match[0]);
            $rules = preg_replace_callback('/(?:@(?:keyframes|counter-style)\s|\b(?:animation|animation-name|font|font-family|list-style|list-style-type):)[^;{}]*/', $rename, $rules);
            $html = preg_replace_callback('/<[^>]*\bstyle="[^"]*"/', static fn ($match) => preg_replace_callback('/\b(?:animation|animation-name|font|font-family|list-style|list-style-type):[^;"]*/', $rename, $match[0]), $html);
        }
        $html = "<div class=\"own-look\" id=\"{$id}text\"><style>$rules</style>$html</div>";
    }
    if (! str_contains($html, '<iframe')) { return $html; }
    $programs = 0;
    return preg_replace_callback('@<iframe\b[^>]*></iframe>@', static function ($match) use ($thing, &$programs) {
        [, , $has] = Markup::tag($match[0], 0);
        if (isset($has['srcdoc'])) { $programs++; return $thing && $thing->id ? (string) Markup::player("/program/$thing->id/$programs", "/program/$thing->id/$programs", $has, 'program') : ''; }
        $embed = Embed::fromUrl($has['src'] ?? '');
        return (string) Markup::player($has['src'] ?? '', $embed->page ?? $has['src'] ?? '', $has, 'embed', $embed->provider ?? '', $embed && $embed->picture ? '/embed-picture?of=' . rawurlencode($embed->page) : '');
    }, $html);
};
