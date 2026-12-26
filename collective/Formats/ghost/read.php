<?php
namespace Collective;

/**
 * Reads the articles of a website with Ghost. $about: address of the old website, for its pictures.
 *
 *     $data = ['users' => [['id' => 'u', 'name' => 'Ada', 'slug' => 'ada', 'email' => 'ada@x.example']], 'tags' => [['id' => 't', 'name' => 'Garden', 'slug' => 'garden'], ['id' => 'h', 'name' => '#hidden', 'slug' => 'hash-hidden']], 'posts_tags' => [['post_id' => 'p', 'tag_id' => 't'], ['post_id' => 'p', 'tag_id' => 'h']], 'posts_authors' => [['post_id' => 'p', 'author_id' => 'u']]];
 *     $data['posts'] = [['id' => 'p', 'title' => 'Roses', 'slug' => 'roses', 'html' => '<p>Red</p><img src="__GHOST_URL__/content/images/b.jpg">', 'feature_image' => '__GHOST_URL__/content/images/a.jpg', 'type' => 'post', 'status' => 'published', 'visibility' => 'members', 'published_at' => '2019-05-01T10:00:00.000Z', 'custom_excerpt' => 'Short'], ['id' => 'q', 'title' => 'About', 'slug' => 'about', 'type' => 'page', 'status' => 'draft']];
 *     [$one, $two] = iterator_to_array(Formats::get('ghost')->read(file_called(json_encode(['db' => [['meta' => ['exported_on' => 1], 'data' => $data]]]), 'x.json'), ['address' => 'https://old.example']), false);
 *     [$one['kind'], $one['title'], $one['summary'], $one['tags'], $one['person'], $one['published'], $one['audience'], $one['state']]  →  ['article', 'Roses', 'Short', ['Garden'], ['title' => 'Ada', 'name' => 'ada', 'email' => 'ada@x.example'], 1556704800, 'members', 'public']
 *     [$one['cover'], $one['url'], $one['text']]  →  ['https://old.example/content/images/a.jpg', 'https://old.example/roses/', '<p>Red</p><img src="https://old.example/content/images/b.jpg">']
 *     [$two['kind'], $two['name'], $two['state']]  →  ['page', 'about', 'draft']
 */
return function (Archive $files, array $about = []): \Generator {
    $path = $files->take($files->names()[0]);
    $address = rtrim((string) ($about['address'] ?? ''), '/');
    $all = static function (string $name) use ($path): array { $list = []; foreach (Json::items($path, $name) as $one) { if (is_array($one)) { $list[] = $one; } } return $list; };
    $people = array_column($all('users'), null, 'id');
    $names = array_column(array_filter($all('tags'), static fn ($tag) => ! str_starts_with((string) $tag['name'], '#')), 'name', 'id');
    $tags = $authors = [];
    foreach ($all('posts_tags') as $one) { if (isset($names[$one['tag_id'] ?? ''])) { $tags[$one['post_id']][] = $names[$one['tag_id']]; } }
    foreach ($all('posts_authors') as $one) { $authors[$one['post_id'] ?? ''] ??= $one['author_id'] ?? ''; }
    $here = static fn (?string $text): string => str_replace('__GHOST_URL__', $address, (string) $text);
    foreach (Json::items($path, 'posts') as $one) {
        if (! is_array($one) || ! isset($one['id'])) { continue; }
        $person = $people[$authors[$one['id']] ?? $one['author_id'] ?? ''] ?? [];
        $isPage = ($one['type'] ?? '') === 'page' || ! empty($one['page']);
        yield ['id' => (string) $one['id'], 'url' => $address === '' ? '' : "$address/$one[slug]/", 'kind' => $isPage ? 'page' : 'article', 'name' => $isPage ? (string) $one['slug'] : '', 'title' => (string) ($one['title'] ?? ''), 'text' => $here($one['html'] ?? Text::paragraphs((string) ($one['plaintext'] ?? ''))), 'summary' => (string) ($one['custom_excerpt'] ?? ''), 'tags' => $tags[$one['id']] ?? [],
            'published' => strtotime((string) ($one['published_at'] ?? $one['created_at'] ?? '')) ?: null, 'state' => in_array($one['status'] ?? '', ['published', 'sent'], true) ? 'public' : 'draft', 'audience' => ['members' => 'members', 'paid' => 'members', 'tiers' => 'members'][$one['visibility'] ?? ''] ?? null, 'cover' => $here($one['feature_image'] ?? '') ?: null,
            'person' => array_filter(['title' => (string) ($person['name'] ?? ''), 'name' => (string) ($person['slug'] ?? ''), 'email' => (string) ($person['email'] ?? '')])];
    }
};
