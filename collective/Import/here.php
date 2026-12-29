<?php
namespace Collective;

/**
 * Returns the idea that a record means, if the file comes from this very network: somebody has taken ideas along,
 * changed them in a table, and brings them back. A network that has been set up anew at the same address may use the number
 * for something else by now; so the kind has to be the same, and the time, the title or the text as well. Where the numbers
 * are known to have changed, more has to fit: photos of one evening have the same time, and often the same text.
 *
 *     $post = make('post', ['title' => 'Roses', 'published' => 86400], ada());
 *     $import = Idea::make('import', ['options' => []], ada());
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Red roses', 'published' => 86400])->id === $post->id  →  true
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Tulips', 'published' => 99])  →  null
 *     $import->here(['url' => 'https://old.example/posts/1', 'kind' => 'post', 'title' => 'Roses'])  →  null
 *     $post->was = [Import::was('https://network.example/posts/3')]; $post->save();
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Red roses', 'published' => 86400])  →  null
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Roses', 'published' => 86400])->id === $post->id  →  true
 *     $part = make('post', ['title' => '', 'published' => 86400, 'was' => ['json network.example 7']], ada());
 *     $import->here(['url' => $part->url(true), 'kind' => 'post', 'title' => 'Tulips', 'published' => 86400])  →  null
 */
return function (Import $import, array $record): ?Idea {
    $url = (string) ($record['url'] ?? '');
    $origin = Request::origin();
    if (! str_starts_with($url, "$origin/") || str_contains($url, '#')) { return null; }
    $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
    $idea = preg_match('~/(\d+)(?:-[^/]*)?$~D', $path, $match) ? Idea::get((int) $match[1]) : Page::find($path)?->idea;
    if (! $idea || $idea->state === 'deleted' || $idea->kind !== ($record['kind'] ?? '')) { return null; }
    $isTitle = ($record['title'] ?? '') === $idea->title;
    $isText = ($record['text'] ?? '') === $idea->text;
    $isTime = $idea->published && abs((int) ($record['published'] ?? 0) - $idea->published) < 61;
    $host = Import::was($origin) . '/';
    // What has come from a network at the same address says so: by its address there, or, for a part of a page, by its number
    $number = '~^\w+ ' . preg_quote(rtrim($host, '/'), '~') . ' ~';
    $hasMoved = (bool) array_filter((array) $idea->was, static fn ($address) => str_starts_with((string) $address, $host) || preg_match($number, (string) $address));
    $isSame = $hasMoved ? $isTitle && ($idea->title !== '' ? $isText || $isTime : $isText && $isTime && $idea->text !== '') : $isTime || $isTitle && $idea->title !== '' || $isText && $idea->text !== '';
    return $isSame ? $idea : null;
};
