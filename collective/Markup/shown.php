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
 */
return function (string $html, ?Thing $thing = null): string {
    $html = Text::living($html);
    if (! str_contains($html, '<')) { return $html; }
    $id = $thing && $thing->id ? "t$thing->id-" : 't-';
    if ($id !== 't-' && str_contains($html, 't-')) { $html = preg_replace_callback('/<[a-zA-Z][^>]*>/', static fn ($match) => str_contains($match[0], 't-') ? preg_replace('/((?:\s(?:id|name|headers|usemap|href|aria-describedby|aria-labelledby)="|url\()#?)t-/', '$1' . $id, $match[0]) : $match[0], $html); }
    if (! str_contains($html, '<iframe')) { return $html; }
    $programs = 0;
    return preg_replace_callback('@<iframe\b[^>]*></iframe>@', static function ($match) use ($thing, &$programs) {
        [, , $has] = Markup::tag($match[0], 0);
        if (isset($has['srcdoc'])) { $programs++; return $thing && $thing->id ? (string) Markup::player("/program/$thing->id/$programs", "/program/$thing->id/$programs", $has, 'program') : ''; }
        $embed = Embed::fromUrl($has['src'] ?? '');
        return (string) Markup::player($has['src'] ?? '', $embed->page ?? $has['src'] ?? '', $has, 'embed', $embed->provider ?? '', $embed && $embed->picture ? '/embed-picture?of=' . rawurlencode($embed->page) : '');
    }, $html);
};
