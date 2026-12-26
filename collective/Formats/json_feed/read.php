<?php
namespace Collective;

/**
 * Reads the entries of a JSON feed.
 *
 *     $feed = '{"version": "https://jsonfeed.org/version/1.1", "items": [{"id": "1", "url": "https://x.example/a", "title": "A", "content_html": "<p>B</p>", "date_published": "2019-05-01T10:00:00Z", "tags": ["Roses"], "authors": [{"name": "Ada"}], "attachments": [{"url": "https://x.example/a.pdf", "mime_type": "application/pdf"}]}]}';
 *     $one = iterator_to_array(Formats::get('json_feed')->read(file_called($feed, 'feed.json')), false)[0];
 *     [$one['title'], $one['text'], $one['tags'], $one['person'], $one['published'], $one['files'][0]['source']]  →  ['A', '<p>B</p>', ['Roses'], ['title' => 'Ada'], 1556704800, 'https://x.example/a.pdf']
 */
return function (Archive $files): \Generator {
    foreach (Json::items($files->take($files->names()[0]), 'items') as $one) {
        if (! is_array($one)) { continue; }
        $author = $one['authors'][0] ?? $one['author'] ?? [];
        yield ['id' => (string) ($one['id'] ?? $one['url'] ?? ''), 'url' => (string) ($one['url'] ?? ''), 'kind' => ($one['title'] ?? '') === '' ? 'post' : 'article', 'title' => (string) ($one['title'] ?? ''), 'text' => (string) ($one['content_html'] ?? Text::paragraphs((string) ($one['content_text'] ?? $one['summary'] ?? ''))), 'summary' => isset($one['content_html']) ? (string) ($one['summary'] ?? '') : '',
            'tags' => array_map('strval', (array) ($one['tags'] ?? [])), 'published' => strtotime((string) ($one['date_published'] ?? '')) ?: null, 'person' => array_filter(['title' => (string) ($author['name'] ?? ''), 'url' => (string) ($author['url'] ?? '')]), 'cover' => $one['image'] ?? $one['banner_image'] ?? null, 'language' => (string) ($one['language'] ?? ''),
            'files' => array_map(static fn ($file) => ['source' => (string) ($file['url'] ?? ''), 'type' => (string) ($file['mime_type'] ?? ''), 'alt' => (string) ($file['title'] ?? '')], (array) ($one['attachments'] ?? []))];
    }
};
