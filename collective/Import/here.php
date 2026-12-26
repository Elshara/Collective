<?php
namespace Collective;

/**
 * Returns the thing that a record means, if the file comes from this very network: somebody has taken things along,
 * changed them in a table, and brings them back. A network that has been set up anew at the same address may use the number
 * for something else by now; so the kind has to be the same, and the time, the title or the text as well. Where the numbers
 * are known to have changed, more has to fit: photos of one evening have the same time, and often the same text.
 *
 *     $post = make('post', ['title' => 'Roses', 'published' => 86400], ada());
 *     $import = Thing::make('import', ['options' => []], ada());
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Red roses', 'published' => 86400])->id === $post->id  →  true
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Tulips', 'published' => 99])  →  null
 *     $import->here(['url' => 'https://old.example/posts/1', 'kind' => 'post', 'title' => 'Roses'])  →  null
 *     $post->was = [Import::was('https://network.example/posts/3')]; $post->save();
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Red roses', 'published' => 86400])  →  null
 *     $import->here(['url' => $post->url(true), 'kind' => 'post', 'title' => 'Roses', 'published' => 86400])->id === $post->id  →  true
 */
return function (Import $import, array $record): ?Thing {
    $url = (string) ($record['url'] ?? '');
    $origin = Request::origin();
    if (! str_starts_with($url, "$origin/") || str_contains($url, '#')) { return null; }
    $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
    $thing = preg_match('~/(\d+)(?:-[^/]*)?$~D', $path, $match) ? Thing::get((int) $match[1]) : Page::find($path)?->thing;
    if (! $thing || $thing->state === 'deleted' || $thing->kind !== ($record['kind'] ?? '')) { return null; }
    $isTitle = ($record['title'] ?? '') === $thing->title;
    $isText = ($record['text'] ?? '') === $thing->text;
    $isTime = $thing->published && abs((int) ($record['published'] ?? 0) - $thing->published) < 61;
    $host = Import::was($origin) . '/';
    $hasMoved = (bool) array_filter((array) $thing->was, static fn ($address) => str_starts_with((string) $address, $host));
    $isSame = $hasMoved ? $isTitle && ($thing->title !== '' ? $isText || $isTime : $isText && $isTime && $thing->text !== '') : $isTime || $isTitle && $thing->title !== '' || $isText && $thing->text !== '';
    return $isSame ? $thing : null;
};
