<?php
namespace Collective;

/** An overview of the network for AI assistants (llmstxt.org): what it is about, where things are, and the best of each kind, as Markdown. */
return ['title' => 'Overview for AI assistants', 'at' => 'llms.txt', 'isData' => true, 'open' => true, 'starts' => false, 'keep' => 3600, 'type' => 'text/markdown; charset=utf-8', 'show' => static function (Page $page): string {
    if (Setting::get('privacy') === 'members' || Setting::get('crawlers') === 'none') { throw new Problem(t('This page does not exist.'), '', 404); }
    Person::current(Person::guest());
    return Cache::of('llms', 3600, static function (): string {
        $origin = Request::origin();
        $line = static fn (string $text) => trim((string) preg_replace('/[\s\[\]]+/u', ' ', $text));
        $text = '# ' . $line((string) Setting::get('name')) . "\n\n> " . ($line((string) Setting::get('description')) ?: t('A network where people meet and share what they do.')) . "\n\n"
            . t('Every page of a thing can be read as Markdown: add “.md” to its address, or “.json” for all facts. Every list has a feed: add “/feed.json”. Search: {address}', ['address' => "$origin/search/feed.json?words=…"]) . "\n";
        foreach (Network::findable() as $kind) {
            if ($kind === 'tag') { continue; }
            $things = Find::kind($kind, ['sort' => $kind === 'page' ? 'title' : 'best'])->things(20);
            $rows = '';
            foreach ($things as $thing) { if (Thing::isFindable($thing)) { $about = $line($thing->summary ?: Text::excerpt($thing->text, 160)); $rows .= '- [' . $line($thing->headline(120)) . '](' . $thing->url(true) . '.md)' . ($about === '' ? '' : ": $about") . "\n"; } }
            if ($rows !== '') { $text .= "\n## " . t((string) Kinds::get($kind)->plural) . "\n\n$rows"; }
        }
        return $text;
    });
}];
